<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;

/**
 * Manifiesto de la app instalable (PWA). Es una ruta y no un archivo fijo para que las rutas
 * salgan bien tanto en local (/jorxelkuiz/public) como en producción (raíz del subdominio).
 */
class ManifestController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return response()->json([
            'name' => 'JorxelKuiz',
            'short_name' => 'Kuiz',
            'description' => 'Trivia familiar en vivo de Jorxel Web & Design',
            'lang' => 'es-MX',
            'start_url' => url('/quizzes'),
            'scope' => rtrim(url('/'), '/').'/',
            'display' => 'standalone',
            'orientation' => 'any',
            'background_color' => '#ffffff',
            'theme_color' => '#b91c1c',
            'icons' => [
                ['src' => asset('marca/icon-192.png'), 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => asset('marca/icon-512.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => asset('marca/icon-maskable-512.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
            ],
        ], 200, ['Content-Type' => 'application/manifest+json'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
