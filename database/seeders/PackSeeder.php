<?php

namespace Database\Seeders;

use App\Http\Requests\PreguntaRequest;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Base de los quizzes precargados. Cada pack define TITULO, TEMA y PREGUNTAS.
 * Se pueden correr varias veces: reemplazan las preguntas del pack, sin duplicarlo.
 *
 * PREGUNTAS: [texto, opciones, índice de la correcta]. Si las opciones son null es
 * verdadero/falso y el índice es 0 = Verdadero, 1 = Falso.
 * Opción múltiple dura 20 segundos y verdadero/falso 10.
 */
abstract class PackSeeder extends Seeder
{
    public const TITULO = '';

    public const TEMA = 'normal';

    public const PREGUNTAS = [];

    public function run(): void
    {
        $anfitrion = User::where('username', env('KUIZ_HOST_USERNAME'))->first()
            ?? throw new RuntimeException('Primero corre AnfitrionSeeder: no existe el anfitrión del .env.');

        DB::transaction(function () use ($anfitrion) {
            $quiz = $anfitrion->quizzes()->updateOrCreate(
                ['titulo' => static::TITULO],
                ['tema' => static::TEMA, 'publico' => true, 'orden_aleatorio' => true],
            );

            $quiz->preguntas()->delete();

            foreach (static::PREGUNTAS as $n => [$texto, $opciones, $correcta]) {
                $esVerdaderoFalso = $opciones === null;

                $pregunta = $quiz->preguntas()->create([
                    'orden' => $n + 1,
                    'texto' => $texto,
                    'tipo' => $esVerdaderoFalso ? 'verdadero_falso' : 'opcion_multiple',
                    'tiempo_seg' => $esVerdaderoFalso ? 10 : 20,
                ]);

                $filas = $esVerdaderoFalso
                    ? [['texto' => 'Verdadero', 'color' => 'azul'], ['texto' => 'Falso', 'color' => 'rojo']]
                    : array_map(fn ($t, $i) => ['texto' => $t, 'color' => PreguntaRequest::COLORES[$i]], $opciones, array_keys($opciones));

                foreach ($filas as $i => $fila) {
                    $pregunta->opciones()->create([...$fila, 'es_correcta' => $i === $correcta]);
                }
            }
        });
    }
}
