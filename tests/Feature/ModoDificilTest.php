<?php

namespace Tests\Feature;

use App\Models\Jugador;
use App\Models\Partida;
use App\Models\Quiz;
use App\Models\User;
use App\Services\PartidaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Modo difícil (anti copia): el anfitrión lo elige al iniciar la partida. El servidor solo lo guarda y lo publica;
 * cada celular baraja sus opciones (resources/js/dificil.js, probado con `npm run test:js`).
 */
class ModoDificilTest extends TestCase
{
    use RefreshDatabase;

    private User $anfitrion;

    private Quiz $quiz;

    protected function setUp(): void
    {
        parent::setUp();
        config(['kuiz.ruta_estado' => storage_path('framework/testing/kuiz-dificil')]);
        File::deleteDirectory(config('kuiz.ruta_estado'));
        $this->freezeTime();

        $this->anfitrion = User::factory()->create();
        $this->quiz = $this->anfitrion->quizzes()->create(['titulo' => 'Difícil', 'tema' => 'normal', 'orden_aleatorio' => false]);
        $p = $this->quiz->preguntas()->create(['orden' => 1, 'texto' => '¿Cuántos días duran las posadas?', 'tipo' => 'opcion_multiple', 'tiempo_seg' => 20]);
        foreach ([['7', 'rojo', false], ['9', 'azul', true], ['12', 'amarillo', false], ['3', 'verde', false]] as [$t, $c, $ok]) {
            $p->opciones()->create(['texto' => $t, 'color' => $c, 'es_correcta' => $ok]);
        }
    }

    protected function tearDown(): void
    {
        File::deleteDirectory(config('kuiz.ruta_estado'));
        parent::tearDown();
    }

    private function iniciar(array $extra = []): Partida
    {
        $this->actingAs($this->anfitrion)->post("/quizzes/{$this->quiz->id}/partidas", ['modo' => 'individual', ...$extra])->assertRedirect();

        return Partida::latest('id')->firstOrFail();
    }

    private function publico(Partida $p): array
    {
        return json_decode(File::get(app(PartidaService::class)->rutaEstado($p->fresh())), true);
    }

    public function test_por_defecto_el_modo_dificil_esta_apagado(): void
    {
        $p = $this->iniciar();

        $this->assertFalse($p->modo_dificil);
        $this->assertFalse($this->publico($p)['dificil']);
    }

    public function test_el_anfitrion_lo_enciende_al_iniciar_y_se_publica_en_el_json(): void
    {
        $p = $this->iniciar(['dificil' => '1']);

        $this->assertTrue($p->modo_dificil);
        $this->assertTrue($this->publico($p)['dificil']);
    }

    public function test_el_formulario_de_iniciar_partida_trae_el_interruptor(): void
    {
        $this->actingAs($this->anfitrion)->get("/quizzes/{$this->quiz->id}/edit")
            ->assertOk()
            ->assertSee('name="dificil" value="1"', false)
            ->assertSee('Modo difícil');
    }

    public function test_la_tv_y_el_celular_traen_el_codigo_del_modo_dificil(): void
    {
        $p = $this->iniciar(['dificil' => '1']);

        $this->actingAs($this->anfitrion)->get("/partidas/{$p->id}")->assertOk()->assertSee('e.dificil', false)->assertSee('pastel[o.c]', false);
        $this->get("/j/{$p->pin}")->assertOk()->assertSee('vistaOpciones()', false);
    }

    /** El servidor no sabe cómo ve cada celular las opciones: recibe siempre la clave original y puntúa igual. */
    public function test_responder_funciona_igual_con_el_modo_dificil(): void
    {
        $p = $this->iniciar(['dificil' => '1']);
        $token = $this->postJson("/j/{$p->pin}/unirse", ['apodo' => 'Ana', 'avatar' => 'kuiz'])->assertCreated()->json('token');
        $this->actingAs($this->anfitrion)->postJson("/partidas/{$p->id}/avanzar", ['desde' => 'espera'])->assertOk();

        $this->postJson("/j/{$p->pin}/responder", ['n' => 1, 'color' => 'azul'], ['X-Kuiz-Token' => $token])->assertSuccessful();

        $this->assertSame(1000, Jugador::sole()->puntos, 'azul es la correcta aunque en ese celular se haya visto de otro color');
    }

    public function test_el_json_publico_no_revela_la_correcta_en_modo_dificil(): void
    {
        $p = $this->iniciar(['dificil' => '1']);
        $this->postJson("/j/{$p->pin}/unirse", ['apodo' => 'Ana', 'avatar' => 'kuiz'])->assertCreated();
        $this->actingAs($this->anfitrion)->postJson("/partidas/{$p->id}/avanzar", ['desde' => 'espera'])->assertOk();

        $json = $this->publico($p);

        $this->assertArrayNotHasKey('resultado', $json);
        $this->assertStringNotContainsString('es_correcta', json_encode($json));
    }

    public function test_un_valor_raro_no_enciende_ni_rompe_nada(): void
    {
        $this->assertFalse($this->iniciar(['dificil' => '0'])->modo_dificil);
        $this->assertFalse($this->iniciar(['dificil' => ''])->modo_dificil);
    }
}
