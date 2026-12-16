<?php

namespace Tests\Humo;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Prueba de humo: lo mínimo para saber que la app arranca y sus pantallas principales responden.
 */
class HumoTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_app_arranca_y_responde_el_chequeo_de_salud(): void
    {
        $this->get('/up')->assertOk();
    }

    public function test_la_base_de_datos_responde(): void
    {
        $this->assertSame(1, (int) DB::selectOne('select 1 as uno')->uno);
    }

    public function test_la_pantalla_de_entrar_carga(): void
    {
        $this->get('/login')->assertOk()->assertSee('Usuario o correo')->assertSee('alt="JorxelKuiz"', false);
    }

    public function test_la_entrada_de_jugadores_carga(): void
    {
        $this->get('/j')->assertOk()->assertSee('PIN');
    }

    public function test_una_partida_arranca_y_publica_su_estado(): void
    {
        config(['kuiz.ruta_estado' => storage_path('framework/testing/kuiz-humo')]);
        $user = User::factory()->create();
        $quiz = $user->quizzes()->create(['titulo' => 'Humo', 'tema' => 'navidad']);
        $pregunta = $quiz->preguntas()->create(['orden' => 1, 'texto' => '¿?', 'tipo' => 'verdadero_falso', 'tiempo_seg' => 10]);
        $pregunta->opciones()->create(['texto' => 'Verdadero', 'color' => 'azul', 'es_correcta' => true]);

        $this->actingAs($user)->post("/quizzes/{$quiz->id}/partidas", ['modo' => 'individual'])->assertRedirect();
        $partida = \App\Models\Partida::sole();

        $this->get("/partidas/{$partida->id}")->assertOk();
        $this->get("/j/{$partida->pin}")->assertOk();
        $this->assertFileExists(app(\App\Services\PartidaService::class)->rutaEstado($partida));

        \Illuminate\Support\Facades\File::deleteDirectory(config('kuiz.ruta_estado'));
    }

    public function test_la_app_es_instalable(): void
    {
        $manifiesto = $this->get('/manifest.webmanifest')->assertOk()->assertHeader('Content-Type', 'application/manifest+json')->json();

        $this->assertSame('standalone', $manifiesto['display']);
        $this->assertNotEmpty($manifiesto['start_url']);
        $tamanos = array_column($manifiesto['icons'], 'sizes');
        $this->assertContains('192x192', $tamanos);
        $this->assertContains('512x512', $tamanos);
        $this->assertContains('maskable', array_column($manifiesto['icons'], 'purpose'));

        // Cada icono declarado existe de verdad en disco.
        foreach ($manifiesto['icons'] as $icono) {
            $this->assertFileExists(public_path('marca/'.basename($icono['src'])), $icono['src']);
        }
        $this->assertFileExists(public_path('sw.js'));
        $this->assertFileExists(public_path('marca/apple-touch-icon.png'));

        $this->get('/login')->assertSee('rel="manifest"', false)->assertSee('apple-touch-icon', false)->assertSee('name="sw-url"', false);
    }

    public function test_la_raiz_lleva_al_editor(): void
    {
        $this->get('/')->assertRedirect('/quizzes');
    }

    public function test_el_anfitrion_ve_sus_pantallas_principales(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/quizzes')->assertOk()->assertSee('Mis quizzes');
        $this->get('/quizzes/create')->assertOk()->assertSee('Nuevo quiz');
    }
}
