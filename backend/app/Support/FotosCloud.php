<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class FotosCloud
{

    public static function subir(UploadedFile $archivo): string
    {
        $cloud = config('services.cloudinary.cloud');
        $preset = config('services.cloudinary.preset');

        $respuesta = Http::attach(
            'file',
            file_get_contents($archivo->getRealPath()),
            $archivo->getClientOriginalName(),
            ['Content-Type' => $archivo->getMimeType()]
        )->post("https://api.cloudinary.com/v1_1/{$cloud}/image/upload", [
                    'upload_preset' => $preset,
                ]);

        if ($respuesta->failed() || !$respuesta->json('secure_url')) {
            Log::error('Falló la subida a Cloudinary', [
                'status' => $respuesta->status(),
                'error' => $respuesta->json('error.message'),
            ]);
            throw new RuntimeException('No se pudo subir la foto.');
        }

        return $respuesta->json('secure_url');
    }

    public static function borrar(?string $referencia): void
    {
        if (!is_string($referencia) || !str_starts_with($referencia, 'http')) {
            return;
        }

        $cloud = config('services.cloudinary.cloud');
        $key = config('services.cloudinary.key');
        $secret = config('services.cloudinary.secret');

        if (!$key || !$secret) {
            return;
        }

        $publicId = self::publicId($referencia);
        if (!$publicId) {
            return;
        }

        $timestamp = time();
        $firma = sha1("public_id={$publicId}&timestamp={$timestamp}{$secret}");

        Http::asForm()->post("https://api.cloudinary.com/v1_1/{$cloud}/image/destroy", [
            'public_id' => $publicId,
            'timestamp' => $timestamp,
            'api_key' => $key,
            'signature' => $firma,
        ]);
    }

    private static function publicId(string $url): ?string
    {
        if (!preg_match('#/upload/(?:v\d+/)?(.+)$#', $url, $m)) {
            return null;
        }
        return preg_replace('/\.[a-z0-9]+$/i', '', $m[1]);
    }
}