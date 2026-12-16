<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AnfitrionesTest extends TestCase
{
    use RefreshDatabase;

    private function superAdmin(): User
    {
        config(['kuiz.superadmin' => 'jorxel']);

        return User::factory()->create(['username' => 'jorxel']);
    }

    private function datos(array $cambios = []): array
    {
        return [
            'name' => 'María López',
            'username' => 'maria',
            'email' => 'maria@example.com',
            'password' => 'contrasena-larga',
            'password_confirmation' => 'contrasena-larga',
            ...$cambios,
        ];
    }

    public function test_el_super_admin_crea_un_anfitrion_que_puede_entrar(): void
    {
        $this->actingAs($this->superAdmin())
            ->post('/anfitriones', $this->datos())
            ->assertRedirect(route('anfitriones.index'));

        $nuevo = User::where('username', 'maria')->firstOrFail();
        $this->assertTrue(Hash::check('contrasena-larga', $nuevo->password));
        $this->assertFalse($nuevo->esSuperAdmin());

        auth()->logout();
        $this->post('/login', ['login' => 'maria', 'password' => 'contrasena-larga'])
            ->assertRedirect(route('quizzes.index'));
        $this->assertAuthenticatedAs($nuevo);
    }

    public function test_el_super_admin_ve_la_lista_y_el_enlace(): void
    {
        $admin = $this->superAdmin();
        User::factory()->create(['username' => 'otro', 'name' => 'Otro Anfitrion']);

        $this->actingAs($admin)->get('/anfitriones')->assertOk()->assertSee('Otro Anfitrion')->assertSee('Super admin');
        $this->actingAs($admin)->get('/anfitriones/nuevo')->assertOk();
        $this->actingAs($admin)->get('/quizzes')->assertSee(route('anfitriones.index'));
    }

    public function test_un_anfitrion_normal_no_entra_ni_ve_el_enlace(): void
    {
        $this->superAdmin();
        $normal = User::factory()->create(['username' => 'normal']);

        $this->actingAs($normal)->get('/anfitriones')->assertForbidden();
        $this->actingAs($normal)->get('/anfitriones/nuevo')->assertForbidden();
        $this->actingAs($normal)->post('/anfitriones', $this->datos())->assertForbidden();
        $this->actingAs($normal)->get('/quizzes')->assertDontSee(route('anfitriones.index'));
        $this->assertDatabaseMissing('users', ['username' => 'maria']);
    }

    public function test_un_visitante_va_al_login(): void
    {
        $this->get('/anfitriones')->assertRedirect(route('login'));
        $this->post('/anfitriones', $this->datos())->assertRedirect(route('login'));
    }

    public function test_sin_superadmin_configurado_nadie_es_super_admin(): void
    {
        config(['kuiz.superadmin' => null]);
        $user = User::factory()->create(['username' => 'jorxel']);

        $this->assertFalse($user->esSuperAdmin());
        $this->actingAs($user)->get('/anfitriones')->assertForbidden();
    }

    public function test_valida_usuario_repetido_contrasena_corta_y_confirmacion(): void
    {
        $admin = $this->superAdmin();

        $this->actingAs($admin)->post('/anfitriones', $this->datos(['username' => 'jorxel']))->assertSessionHasErrors('username');
        $this->actingAs($admin)->post('/anfitriones', $this->datos(['email' => $admin->email]))->assertSessionHasErrors('email');
        $this->actingAs($admin)->post('/anfitriones', $this->datos(['password' => 'corta', 'password_confirmation' => 'corta']))->assertSessionHasErrors('password');
        $this->actingAs($admin)->post('/anfitriones', $this->datos(['password_confirmation' => 'otra-distinta']))->assertSessionHasErrors('password');
        $this->actingAs($admin)->post('/anfitriones', $this->datos(['username' => 'con espacio']))->assertSessionHasErrors('username');
        $this->assertSame(1, User::count());
    }
}