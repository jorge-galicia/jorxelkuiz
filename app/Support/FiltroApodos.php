<?php

namespace App\Support;

/**
 * Filtro de apodos: detecta groserías fuertes, no modismos suaves (ver config/groserias.php, ahí está la política
 * y cómo agregar palabras). Frena lo evidente; no pretende ser infalible: alguien muy decidido siempre encontrará
 * cómo escribir algo raro, y para eso está el anfitrión con la pantalla grande a la vista.
 */
class FiltroApodos
{
    private const ACENTOS = [
        'á' => 'a', 'à' => 'a', 'â' => 'a', 'ä' => 'a',
        'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
        'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i',
        'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'ö' => 'o',
        'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
    ];

    /** Números y símbolos que se usan para disfrazar letras. */
    private const LEET = ['0' => 'o', '1' => 'i', '3' => 'e', '4' => 'a', '5' => 's', '7' => 't', '@' => 'a', '$' => 's'];

    public static function contieneGroseria(string $texto): bool
    {
        $base = strtr(mb_strtolower($texto), self::ACENTOS);

        // Dos lecturas: con números y símbolos como letras ("p3nd3j0") y como separadores ("puto123").
        foreach ([strtr($base, self::LEET), $base] as $lectura) {
            if (self::revisar($lectura)) {
                return true;
            }
        }

        return false;
    }

    private static function revisar(string $texto): bool
    {
        $palabras = preg_split('/[^a-zñ]+/u', $texto, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $permitidas = (array) config('groserias.permitidas', []);
        $patron = '/^(?:'.implode('|', (array) config('groserias.bloqueadas', [])).')$/u';

        foreach (self::conLetrasSueltas($palabras) as $palabra) {
            $palabra = self::reducir($palabra);
            if (in_array($palabra, $permitidas, true)) {
                continue;
            }
            if (preg_match($patron, $palabra) === 1) {
                return true;
            }
        }

        $pegado = self::reducir(implode('', $palabras));
        foreach ((array) config('groserias.compuestas', []) as $compuesta) {
            if (str_contains($pegado, $compuesta)) {
                return true;
            }
        }

        return false;
    }

    /** "puuuto" -> "puto": una sola letra donde hay varias iguales seguidas. */
    private static function reducir(string $palabra): string
    {
        return preg_replace('/(.)\1+/u', '$1', $palabra) ?? $palabra;
    }

    /**
     * Además de cada palabra, agrega las letras sueltas pegadas ("p u t o" y "p.u.t.o" -> "puto").
     *
     * @param  list<string>  $palabras
     * @return list<string>
     */
    private static function conLetrasSueltas(array $palabras): array
    {
        $salida = $palabras;
        $racha = '';
        foreach ([...$palabras, ''] as $palabra) {
            if (mb_strlen($palabra) === 1) {
                $racha .= $palabra;

                continue;
            }
            if (mb_strlen($racha) > 1) {
                $salida[] = $racha;
            }
            $racha = '';
        }

        return $salida;
    }
}
