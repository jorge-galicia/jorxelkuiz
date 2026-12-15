<?php

namespace Tests\Feature;

use App\Models\Jugador;
use App\Models\Opcion;
use App\Models\Partida;
use App\Models\Pregunta;
use App\Models\Quiz;
use App\Models\Respuesta;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ModeloDatosTest extends TestCase
{
    use RefreshDatabase;

    private function crearPartida(): array
    {
        $quiz = Quiz::create(['user_id' => User::factory()->create()->id, 'titulo' => 'Navidad']);
        $pregunta = Pregunta::create(['quiz_id' => $quiz->id, 'orden' => 1, 'texto' => '¿Qué se rompe en una posada?']);
        $opcion = Opcion::create(['pregunta_id' => $pregunta->id, 'texto' => 'La piñata', 'es_correcta' => true, 'color' => 'rojo']);
        $partida = Partida::create(['quiz_id' => $quiz->id, 'pin' => '123456', 'modo' => 'equipos']);
        $jugador = Jugador::create([
            'partida_id' => $partida->id,
            'apodo' => 'Tío Beto',
            'avatar' => 'reno',
            'equipo' => 'Rojos',
            'token_reconexion' => Str::random(64),
        ]);

        return compact('quiz', 'pregunta', 'opcion', 'partida', 'jugador');
    }

    public function test_relaciones_del_quiz_a_la_respuesta(): void
    {
        ['quiz' => $quiz, 'pregunta' => $pregunta, 'opcion' => $opcion, 'partida' => $partida, 'jugador' => $jugador] = $this->crearPartida();

        Respuesta::create(['jugador_id' => $jugador->id, 'pregunta_id' => $pregunta->id, 'opcion_id' => $opcion->id, 'ms_respuesta' => 1500, 'puntos' => 963]);

        $this->assertSame(1, $quiz->preguntas()->count());
        $this->assertSame(1, $pregunta->opciones()->count());
        $this->assertSame('Rojos', $partida->jugadores()->first()->equipo);
        $this->assertSame(963, $jugador->respuestas()->first()->puntos);
    }

    public function test_un_jugador_no_puede_responder_dos_veces_la_misma_pregunta(): void
    {
        ['pregunta' => $pregunta, 'jugador' => $jugador] = $this->crearPartida();

        Respuesta::create(['jugador_id' => $jugador->id, 'pregunta_id' => $pregunta->id, 'ms_respuesta' => 1000]);

        $this->expectException(QueryException::class);
        Respuesta::create(['jugador_id' => $jugador->id, 'pregunta_id' => $pregunta->id, 'ms_respuesta' => 2000]);
    }

    public function test_campos_secretos_no_salen_al_serializar(): void
    {
        ['opcion' => $opcion, 'jugador' => $jugador] = $this->crearPartida();

        $this->assertArrayNotHasKey('es_correcta', $opcion->toArray());
        $this->assertArrayNotHasKey('token_reconexion', $jugador->toArray());
    }
}
