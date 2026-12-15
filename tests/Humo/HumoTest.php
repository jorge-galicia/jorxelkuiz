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
        $this->get('/login')->assertOk()->assertSee('Usuario o correo')->assertSee('JorxelKuiz');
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
