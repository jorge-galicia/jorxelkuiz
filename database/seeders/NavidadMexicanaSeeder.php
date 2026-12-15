<?php

namespace Database\Seeders;

use App\Http\Requests\PreguntaRequest;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Pack precargado "Navidad mexicana" (15 preguntas) para el anfitrión.
 * Se puede correr varias veces: reemplaza las preguntas del pack.
 */
class NavidadMexicanaSeeder extends Seeder
{
    public const TITULO = 'Navidad mexicana';

    /**
     * [texto, opciones, índice de la correcta]. Si las opciones son null es verdadero/falso
     * y el índice es 0 = Verdadero, 1 = Falso.
     */
    private const PREGUNTAS = [
        ['¿Cuántos días duran las posadas?', ['7', '9', '12', '3'], 1],
        ['Según la tradición, ¿qué representan los siete picos de la piñata?', ['Los días de la semana', 'Los siete mares', 'Los siete pecados capitales', 'Las siete maravillas'], 2],
        ['¿Qué fruta es típica del ponche navideño?', ['Kiwi', 'Fresa', 'Mango', 'Tejocote'], 3],
        ['La flor de Nochebuena es originaria de México.', null, 0],
        ['¿Cómo se llamaba la flor de Nochebuena en náhuatl?', ['Cuetlaxóchitl', 'Cempasúchil', 'Xoconostle', 'Tlaxcalli'], 0],
        ['¿Con qué se acompañan tradicionalmente los romeritos?', ['Chorizo', 'Tortitas de camarón', 'Carne de res', 'Pollo frito'], 1],
        ['En la letanía de las posadas, ¿quiénes piden posada?', ['Los Reyes Magos', 'Los pastores', 'José y María', 'Los ángeles'], 2],
        ['¿Qué día llegan los Reyes Magos?', ['25 de diciembre', '1 de enero', '2 de febrero', '6 de enero'], 3],
        ['¿Qué se esconde dentro de la Rosca de Reyes?', ['Un muñequito del Niño Dios', 'Una moneda de oro', 'Un anillo', 'Una almendra'], 0],
        ['Quien encuentra el muñequito en la rosca invita los tamales el Día de la Candelaria.', null, 0],
        ['¿Qué es una pastorela?', ['Un postre de leche', 'Una obra de teatro sobre los pastores que van a ver al Niño Dios', 'Un villancico', 'Un adorno para el árbol'], 1],
        ['En Año Nuevo, ¿qué se come con las 12 campanadas?', ['12 tamales', '12 buñuelos', '12 uvas', '12 cacahuates'], 2],
        ['El bacalao a la vizcaína que se sirve en Nochebuena es de origen mexicano.', null, 1],
        ['¿Qué día se celebra a la Virgen de Guadalupe?', ['8 de diciembre', '24 de diciembre', '16 de diciembre', '12 de diciembre'], 3],
        ['¿En qué estado se celebra la Noche de Rábanos cada 23 de diciembre?', ['Oaxaca', 'Puebla', 'Jalisco', 'Yucatán'], 0],
    ];

    public function run(): void
    {
        $anfitrion = User::where('username', env('KUIZ_HOST_USERNAME'))->first()
            ?? throw new RuntimeException('Primero corre AnfitrionSeeder: no existe el anfitrión del .env.');

        DB::transaction(function () use ($anfitrion) {
            $quiz = $anfitrion->quizzes()->updateOrCreate(
                ['titulo' => self::TITULO],
                ['tema' => 'navidad', 'publico' => true],
            );

            $quiz->preguntas()->delete();

            foreach (self::PREGUNTAS as $n => [$texto, $opciones, $correcta]) {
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
