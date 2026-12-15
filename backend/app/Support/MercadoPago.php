<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class MercadoPago
{
    private const API = 'https://api.mercadopago.com';

    public static function crearPreferencia(array $payload): array
    {
        $response = Http::withToken(self::token())
            ->acceptJson()
            ->timeout(8)
            ->post(self::API . '/checkout/preferences', $payload);

        if ($response->failed()) {
            Log::error('MercadoPago: error creando preferencia', [
                'status' => $response->status(),
                'body' => $response->body()
            ]);

            throw new RuntimeException('No se pudo crear la preferencia de pago en MercadoPago');
        }

        return $response->json();
    }

    public static function obtenerPago(string $paymentId): array
    {
        $response = Http::withToken(self::token())
            ->acceptJson()
            ->timeout(8)
            ->get(self::API . '/v1/payments/' . $paymentId);

        if ($response->failed()) {
            Log::error('MercadoPago: error obteniendo pago', [
                'payment_id' => $paymentId,
                'status' => $response->status(),
                'body' => $response->body()
            ]);

            throw new RuntimeException('No se pudo consultar el pago en MercadoPago');
        }

        return $response->json();
    }

    public static function firmaValida(string $xSignature, ?string $xRequestId, ?string $dataId): bool
    {
        $secret = config('services.mercadopago.webhook_secret');

        if (!$secret) {
            return true;
        }

        $ts = null;
        $v1 = null;

        foreach (explode(',', $xSignature) as $parts) {
            [$clave, $valor] = array_pad(explode('=', trim($parts), 2), 2, null);

            if ($clave === 'ts') {
                $ts = $valor;
            }

            if ($clave === 'v1') {
                $v1 = $valor;
            }
        }

        if (!$ts || !$v1) {
            return false;
        }

        $manifest = '';

        if ($dataId) {
            $manifest .= 'id:' . $dataId . ';';
        }

        if ($xRequestId) {
            $manifest .= 'request-id:' . $xRequestId . ';';
        }

        $manifest .= 'ts:' . $ts . ';';

        return hash_equals($v1, hash_hmac('sha256', $manifest, $secret));
    }

    private static function token(): string
    {
        $token = config('services.mercadopago.access_token');

        if (!$token) {
            throw new RuntimeException('Falta configurar MP_ACCESS_TOKEN.');
        }
        return $token;
    }
}