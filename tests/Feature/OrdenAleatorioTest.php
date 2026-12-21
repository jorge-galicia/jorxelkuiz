<?php

namespace Tests\Feature;

use App\Models\Partida;
use App\Models\Pregunta;
use App\Models\Quiz;
use App\Models\Respuesta;
use App\Models\User;
use App\Services\PartidaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/** Orden alterno: cada partida nueva baraja las preguntas del quiz (si el anfitrión lo activó). */
class OrdenAleatorioTest extends TestCase
{
    use RefreshDatabase;

    private User $anfitrion;

    protected function setUp(): void
    {
        parent::setUp();
        config(['kuiz.ruta_estado' => storage_path('framework/testing/kuiz-orden')]);
        File::deleteDirectory(config('kuiz.ruta_estado'));
        $this->freezeTime();
        $this->anfitrion = User::factory()->create();
    }

    protected function tearDown(): void
    {
        File::deleteDirectory(config('kuiz.ruta_estado'));
        parent::tearDown();
    }

    private function quiz(int $preguntas, bool $aleatorio): Quiz
    {
        $quiz = $this->anfitrion->quizzes()->create(['titulo' => 'Orden', 'tema' => 'normal', 'orden_aleatorio' => $aleatorio]);
        for ($i = 1; $i <= $preguntas; $i++) {
            $p = $quiz->preguntas()->create(['orden' => $i, 'texto' => "Pregunta $i", 'tipo' => 'opcion_multiple', 'tiempo_seg' => 20]);
            $p->opciones()->create(['texto' => 'Sí', 'color' => 'azul', 'es_correcta' => true]);
            $p->opciones()->create(['texto' => 'No', 'color' => 'rojo', 'es_correcta' => false]);
        }

        return $quiz;
    }

    private function iniciar(Quiz $quiz): Partida
    {
        $this->actingAs($this->anfitrion)->post("/quizzes/{$quiz->id}/partidas", ['modo' => 'individual'])->assertRedirect();

        return Partida::latest('id')->firstOrFail();
    }

    /** Textos de las preguntas tal como salen en la TV, de la 1 a la última. */
    private function textosEnJuego(Partida $p): array
    {
        $juego = app(PartidaService::class);
        $this->postJson("/j/{$p->pin}/unirse", ['apodo' => 'Ana', 'avatar' => 'reno'])->assertCreated();
        $textos = [];
        $desde = 'espera';
        for ($n = 1; $n <= $p->quiz->preguntas()->count(); $n++) {
            $this->actingAs($this->anfitrion)->postJson("/partidas/{$p->id}/avanzar", ['desde' => $desde, 'saltar_ranking' => true])->assertOk();
            $textos[] = $juego->estado($p->fresh())['pregunta']['texto'];
            $this->actingAs($this->anfitrion)->postJson("/partidas/{$p->id}/avanzar", ['desde' => 'pregunta'])->assertOk();
            $desde = 'resultado';
        }

        return $textos;
    }

    public function test_con_orden_aleatorio_la_partida_baraja_todas_las_preguntas(): void
    {
        $quiz = $this->quiz(12, true);
        $normal = $quiz->preguntas->pluck('id')->all();

        $p = $this->iniciar($quiz);

        $this->assertCount(12, $p->orden_preguntas);
        $this->assertEqualsCanonicalizing($normal, $p->orden_preguntas, 'Debe traer cada pregunta exactamente una vez');
        $this->assertNotSame($normal, $p->orden_preguntas, 'Con 12 preguntas, quedar igual por azar es 1 entre 479 millones');
    }

    public function test_la_tv_juega_las_preguntas_en_el_orden_de_la_partida(): void
    {
        $quiz = $this->quiz(5, true);
        $p = $this->iniciar($quiz);

        $esperado = array_map(fn ($id) => Pregunta::find($id)->texto, $p->orden_preguntas);

        $this->assertSame($esperado, $this->textosEnJuego($p));
    }

    public function test_la_respuesta_se_guarda_en_la_pregunta_que_se_mostro(): void
    {
        $quiz = $this->quiz(6, true);
        $p = $this->iniciar($quiz);
        $token = $this->postJson("/j/{$p->pin}/unirse", ['apodo' => 'Ana', 'avatar' => 'reno'])->json('token');
        $this->actingAs($this->anfitrion)->postJson("/partidas/{$p->id}/avanzar", ['desde' => 'espera'])->assertOk();

        $this->postJson("/j/{$p->pin}/responder", ['n' => 1, 'color' => 'azul'], ['X-Kuiz-Token' => $token])->assertSuccessful();

        $respuesta = Respuesta::sole();
        $this->assertSame($p->orden_preguntas[0], $respuesta->pregunta_id, 'La pregunta 1 de la partida es la primera del orden barajado');
        $this->assertGreaterThan(0, $respuesta->puntos);
    }

    public function test_dos_partidas_seguidas_nunca_repiten_el_orden(): void
    {
        // Con 3 preguntas hay solo 6 órdenes posibles: sin la regla, repetir sería cosa de todos los días.
        $quiz = $this->quiz(3, true);
        $anterior = null;

        for ($i = 0; $i < 30; $i++) {
            $orden = $this->iniciar($quiz)->orden_preguntas;
            $this->assertNotSame($anterior, $orden, "La partida $i repitió el orden de la anterior");
            $anterior = $orden;
        }
    }

    public function test_el_orden_de_una_partida_no_cambia_mientras_se_juega(): void
    {
        $quiz = $this->quiz(8, true);
        $p = $this->iniciar($quiz);
        $inicial = $p->orden_preguntas;

        $this->textosEnJuego($p);

        $this->assertSame($inicial, $p->fresh()->orden_preguntas);
    }

    public function test_sin_orden_aleatorio_se_juega_como_en_el_editor(): void
    {
        $quiz = $this->quiz(5, false);
        $p = $this->iniciar($quiz);

        $this->assertNull($p->orden_preguntas);
        $this->assertSame(['Pregunta 1', 'Pregunta 2', 'Pregunta 3', 'Pregunta 4', 'Pregunta 5'], $this->textosEnJuego($p));
    }

    public function test_un_quiz_de_una_sola_pregunta_no_se_atora(): void
    {
        $quiz = $this->quiz(1, true);

        $this->assertSame(['Pregunta 1'], $this->textosEnJuego($this->iniciar($quiz)));
    }

    public function test_si_se_borra_una_pregunta_en_plena_partida_el_juego_sigue(): void
    {
        $quiz = $this->quiz(4, true);
        $p = $this->iniciar($quiz);
        $this->postJson("/j/{$p->pin}/unirse", ['apodo' => 'Ana', 'avatar' => 'reno'])->assertCreated();
        Pregunta::find($p->orden_preguntas[3])->delete();

        $this->actingAs($this->anfitrion)->postJson("/partidas/{$p->id}/avanzar", ['desde' => 'espera'])->assertOk();

        $estado = app(PartidaService::class)->estado($p->fresh());
        $this->assertSame(3, $estado['total']);
        $this->assertSame(Pregunta::find($p->orden_preguntas[0])->texto, $estado['pregunta']['texto']);
    }

    public function test_la_casilla_del_formulario_guarda_la_opcion(): void
    {
        $this->actingAs($this->anfitrion);

        $this->get('/quizzes/create')->assertOk()->assertSee('Mezclar el orden de las preguntas')->assertSee('name="orden_aleatorio" value="1"', false);

        $this->post('/quizzes', ['titulo' => 'Con mezcla', 'tema' => 'normal', 'orden_aleatorio' => '1'])->assertRedirect();
        $this->post('/quizzes', ['titulo' => 'Sin mezcla', 'tema' => 'normal'])->assertRedirect();

        $this->assertTrue(Quiz::where('titulo', 'Con mezcla')->sole()->orden_aleatorio);
        $this->assertFalse(Quiz::where('titulo', 'Sin mezcla')->sole()->orden_aleatorio);

        $quiz = Quiz::where('titulo', 'Sin mezcla')->sole();
        $this->put("/quizzes/{$quiz->id}", ['titulo' => 'Sin mezcla', 'tema' => 'normal', 'orden_aleatorio' => '1'])->assertRedirect();
        $this->assertTrue($quiz->fresh()->orden_aleatorio);
    }

    public function test_el_formulario_nuevo_propone_la_casilla_marcada(): void
    {
        $html = $this->actingAs($this->anfitrion)->get('/quizzes/create')->getContent();

        $this->assertMatchesRegularExpression('/name="orden_aleatorio"[^>]*checked/', $html);
    }

    public function test_los_packs_precargados_se_juegan_en_orden_aleatorio(): void
    {
        putenv('KUIZ_HOST_USERNAME='.$this->anfitrion->username);
        $_ENV['KUIZ_HOST_USERNAME'] = $_SERVER['KUIZ_HOST_USERNAME'] = $this->anfitrion->username;

        $this->seed(\Database\Seeders\StarWarsSeeder::class);

        $this->assertTrue(Quiz::where('titulo', \Database\Seeders\StarWarsSeeder::TITULO)->sole()->orden_aleatorio);
    }
}
