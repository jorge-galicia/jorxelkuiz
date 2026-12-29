<?php

namespace App\Support;

/**
 * Temas de la partida: fondo, efecto animado, música y avatares.
 * Las clases de Tailwind de "fondo" se compilan porque app.css incluye app/Support con @source.
 * El efecto y la música están en resources/js/temas.js con la misma clave.
 * logo: avatar por defecto. El logo de Jorxel con gorro de Santa solo va en Navidad; los demás usan el de Kuiz.
 */
class Temas
{
    public const TEMAS = [
        'normal' => [
            'nombre' => 'Normal',
            'fondo' => 'bg-linear-to-br from-indigo-700 to-purple-900',
            'color' => '#4c1d95',
            'efecto' => null,
            'boton' => null,
            'avatares' => 'navidad',
            'logo' => 'kuiz',
        ],
        'navidad' => [
            'nombre' => 'Navidad 🎄',
            'fondo' => 'bg-linear-to-br from-red-800 via-red-900 to-emerald-900',
            'color' => '#7f1d1d',
            'efecto' => 'nieve',
            'boton' => '❄️ Nieve',
            'avatares' => 'navidad',
            'logo' => 'jorxel',
        ],
        'magia' => [
            'nombre' => 'Mundo mágico 🧙',
            'fondo' => 'bg-linear-to-b from-[#0f0a1f] via-[#24143f] to-[#4a1222]',
            'color' => '#0f0a1f',
            'efecto' => 'magia',
            'boton' => '🕯️ Velas',
            'avatares' => 'magia',
            'logo' => 'kuiz',
        ],
        'fantasia' => [
            'nombre' => 'Cuento de hadas 🏰',
            'fondo' => 'bg-linear-to-b from-[#0b1a4d] via-[#3a1d78] to-[#a8357f]',
            'color' => '#0b1a4d',
            'efecto' => 'estrellas',
            'boton' => '✨ Estrellas',
            'avatares' => 'fantasia',
            'logo' => 'kuiz',
        ],
        'galaxia' => [
            'nombre' => 'Galaxia 🚀',
            'fondo' => 'bg-linear-to-b from-black via-[#060a1c] to-[#0c1633]',
            'color' => '#000000',
            'efecto' => 'galaxia',
            'boton' => '🌌 Estrellas',
            'avatares' => 'galaxia',
            'logo' => 'kuiz',
        ],
        'heroes' => [
            'nombre' => 'Superhéroes 🦸',
            'fondo' => 'bg-linear-to-b from-[#07112e] via-[#2a0a24] to-[#6b0f1a]',
            'color' => '#07112e',
            'efecto' => 'heroes',
            'boton' => '⚡ Energía',
            'avatares' => 'heroes',
            'logo' => 'kuiz',
        ],
        'dinos' => [
            'nombre' => 'Dinosaurios 🦖',
            'fondo' => 'bg-linear-to-b from-[#0d2412] via-[#2c2a0e] to-[#6a2a0b]',
            'color' => '#0d2412',
            'efecto' => 'jungla',
            'boton' => '🌋 Jungla',
            'avatares' => 'dinos',
            'logo' => 'kuiz',
        ],
    ];

    /** Para el selector del formulario: clave => nombre. */
    public static function nombres(): array
    {
        return array_map(fn ($t) => $t['nombre'], self::TEMAS);
    }

    /** Datos del tema; un tema desconocido se ve como "normal". */
    public static function datos(?string $tema): array
    {
        return self::TEMAS[$tema] ?? self::TEMAS['normal'];
    }
}
