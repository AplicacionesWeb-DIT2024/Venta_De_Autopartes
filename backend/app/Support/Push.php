<?php

namespace App\Support;

use App\Models\PushSubscription;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

class Push
{
    public static function avisar(string $titulo, string $cuerpo, string $url = '/autoparts'): void
    {
        if (!config('webpush.vapid.public_key') || !config('webpush.vapid.private_key')) {
            return;
        }

        $payload = json_encode([
            'title' => $titulo,
            'body' => $cuerpo,
            'url' => $url,
        ], JSON_UNESCAPED_UNICODE);

        $webPush = new WebPush([
            'VAPID' => [
                'subject' => config('webpush.vapid.subject'),
                'publicKey' => config('webpush.vapid.public_key'),
                'privateKey' => config('webpush.vapid.private_key'),
            ],
        ]);

        foreach (PushSubscription::with('user')->get() as $suscripcion) {
            if ($suscripcion->user && $suscripcion->user->role !== 'Cliente') {
                continue;
            }

            try {
                $webPush->queueNotification(
                    Subscription::create([
                        'endpoint' => $suscripcion->endpoint,
                        'keys' => $suscripcion->keys,
                    ]),
                    $payload
                );
            } catch (\Throwable $e) {
                report($e);
            }
        }

        foreach ($webPush->flush() as $report) {
            if ($report->isSubscriptionExpired()) {
                PushSubscription::where('endpoint', $report->getEndpoint())->delete();
            }
        }
    }
}