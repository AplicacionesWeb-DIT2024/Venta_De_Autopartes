<?php

namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\Autopart;
use App\Models\Carrito;
use App\Models\DetallePedido;
use App\Models\Pedido;
use App\Support\MercadoPago;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PagoController extends Controller
{
    public function crearPreferencia(Request $request)
    {
        $carrito = Carrito::where('user_id', Auth::id())
            ->with('autopart')
            ->get();

        if ($carrito->isEmpty()) {
            return response()->json(['message' => 'El carrito está vacío'], 400);
        }

        foreach ($carrito as $item) {
            if (!$item->autopart) {
                return response()->json([
                    'message' => 'Una autoparte del carrito ya no está disponible',
                ], 400);
            }

            if ($item->autopart->stock < $item->stock) {
                return response()->json([
                    'message' => 'El stock de una autoparte del carrito es insuficiente' . $item->autopart->autoparte,
                ], 400);
            }
        }

        $total = $carrito->sum(function ($item) {
            return $item->autopart->precio * $item->stock;
        });

        $pedido = null;

        try {
            $pedido = DB::transaction(function () use ($carrito, $total) {
                $pedido = Pedido::create([
                    'user_id' => Auth::id(),
                    'fecha_cierre' => now(),
                    'costo_total' => $total,
                    'tipo_pago' => 'MercadoPago',
                    'estado' => 'pendiente',
                ]);

                foreach ($carrito as $item) {
                    DetallePedido::create([
                        'pedido_id' => $pedido->id,
                        'autoparte' => $item->autopart->autoparte,
                        'marca' => $item->autopart->marca,
                        'modelo' => $item->autopart->modelo,
                        'codigo' => $item->autopart->codigo,
                        'precio' => $item->autopart->precio,
                        'cantidad' => $item->stock,
                    ]);
                }

                return $pedido;
            });

            $frontend = rtrim(config('services.mercadopago.frontend_url'), '/');
            $backend = rtrim(config('services.mercadopago.backend_url'), '/');

            $payload = [
                'items' => $carrito->map(function ($item) {
                    return [
                        'id' => $item->autopart->codigo,
                        'title' => $item->autopart->autoparte,
                        'description' => trim($item->autopart->marca . ' ' . $item->autopart->modelo),
                        'quantity' => $item->stock,
                        'currency_id' => 'ARS',
                        'unit_price' => (float) $item->autopart->precio,
                    ];
                })->values()->all(),
                'external_reference' => (string) $pedido->id,
                'notification_url' => $backend . '/api/mp/webhook',
                'back_urls' => [
                    'success' => $frontend . '/pago/resultado/' . $pedido->id,
                    'pending' => $frontend . '/pago/resultado/' . $pedido->id,
                    'failure' => $frontend . '/pago/resultado/' . $pedido->id
                ],
                'statement_descriptor' => 'AUTOPARTES',
            ];

            if (str_starts_with($frontend, 'https://')) {
                $payload['auto_return'] = 'approved';
            }

            $preferencia = MercadoPago::crearPreferencia($payload);

            $pedido->update(['mp_preference_id' => $preferencia['id'] ?? null]);

            return response()->json([
                'pedido_id' => $pedido->id,
                'preference_id' => $preferencia['id'] ?? null,
                'init_point' => $preferencia['init_point'] ?? null,
                'sandbox_init_point' => $preferencia['sandbox_init_point'] ?? null,
            ], 201);
        } catch (\Throwable $e) {
            if ($pedido && !$pedido->mp_preference_id) {
                $pedido->delete();
            }

            Log::error('MercadoPago: no se pudo iniciar el pago.', [
                'user_id' => Auth::id(),
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'No se pudo iniciar el pago. Intente nuevamente más tarde.',
            ], 500);
        }
    }

    public function webhook(Request $request)
    {
        $tipo = $request->input('type', $request->query('topic'));
        $paymentId = $request->input('data.id', $request->query('data.id', $request->query('id')));

        if ($tipo !== 'payment' || !$paymentId) {
            return response()->json(['ok' => true]);
        }

        $firma = (string) $request->header('x-signature', '');

        if (
            $firma !== '' && !MercadoPago::firmaValida(
                $firma,
                $request->header('x-request-id'),
                (string) $paymentId
            )
        ) {
            return response()->json(['message' => 'Firma inválida'], 401);
        }

        try {
            $pago = MercadoPago::obtenerPago((string) $paymentId);
        } catch (\Throwable $e) {
            Log::error('MercadoPago: error al obtener el pago.', [
                'payment_id' => $paymentId,
                'error' => $e->getMessage(),
            ]);

            return response()->json(['ok' => false], 500);
        }

        $pedido = Pedido::find($pago['external_reference'] ?? null);

        if (!$pedido) {
            return response()->json(['ok' => true]);
        }

        $this->aplicarPago($pedido, $pago);

        return response()->json(['ok' => true]);
    }

    public function verificar(Request $request, $id)
    {

        $pedido = Pedido::where('user_id', Auth::id())->findOrFail($id);

        if ($pedido->estado === 'pendiente') {
            $paymentId = $request->query('payment_id')
                ?? $request->query('collection_id')
                ?? $pedido->mp_payment_id;

            if ($paymentId) {
                try {
                    $pago = MercadoPago::obtenerPago((string) $paymentId);
                    $this->aplicarPago($pedido, $pago);
                    $pedido->refresh();
                } catch (\Throwable $e) {
                    Log::error('MercadoPago: error verificando el pago', [
                        'pedido_id' => $pedido->id,
                        'payment_id' => $paymentId,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }

        return response()->json([
            'pedido_id' => $pedido->id,
            'estado' => $pedido->estado,
            'mp_status' => $pedido->mp_status,
        ]);
    }

    private function aplicarPago(Pedido $pedido, array $pago): void
    {

        if ((string) ($pago['external_reference'] ?? '') !== (string) $pedido->id) {
            return;
        }
        $status = $pago['status'] ?? 'unknown';

        if ($status === 'approved') {
            $this->confirmarPedido($pedido, $pago);
            return;
        }

        if (in_array($status, ['rejected', 'cancelled', 'refunded', 'charged_back'], true)) {
            $pedido->update([
                'estado' => 'cancelado',
                'mp_payment_id' => (string) ($pago['id'] ?? ''),
                'mp_status' => $status,
            ]);

            return;
        }

        $pedido->update([
            'mp_payment_id' => (string) ($pago['id'] ?? ''),
            'mp_status' => $status,
        ]);
    }

    private function confirmarPedido(Pedido $pedido, array $pago): void
    {
        DB::transaction(function () use ($pedido, $pago) {
            $pedido = Pedido::whereKey($pedido->id)->lockForUpdate()->first();

            if (!$pedido || $pedido->estado === 'pagado') {
                return;
            }

            if ((string) ($pago['external_reference'] ?? '') !== (string) $pedido->id) {
                throw new \RuntimeException('El pago no corresponde al pedido.');
            }

            if (abs((float) ($pago['transaction_amount'] ?? 0) - (float) $pedido->costo_total) > 0.01) {
                throw new \RuntimeException('El monto del pago no coincide con el pedido.');
            }

            $autoparts = [];
            $autopartIds = [];

            foreach ($pedido->detalles as $detalle) {
                $autopart = Autopart::where('codigo', $detalle->codigo)
                    ->lockForUpdate()
                    ->first();

                if (!$autopart || $autopart->stock < $detalle->cantidad) {
                    throw new \RuntimeException('Stock insuficiente para ' . $detalle->autoparte);
                }

                $autoparts[$detalle->codigo] = $autopart;
                $autopartIds[] = $autopart->id;
            }

            Carrito::where('user_id', $pedido->user_id)
                ->whereIn('autopart_id', $autopartIds)
                ->delete();

            foreach ($pedido->detalles as $detalle) {
                $autopart = $autoparts[$detalle->codigo];
                $autopart->decrement('stock', $detalle->cantidad);
                $autopart->refresh();

                if ($autopart->stock <= 0) {
                    $autopart->delete();
                }
            }

            $pedido->update([
                'estado' => 'pagado',
                'mp_payment_id' => (string) ($pago['id'] ?? ''),
                'mp_status' => $pago['status'] ?? 'approved',
                'pagado_at' => now(),
            ]);

        });
    }
}
