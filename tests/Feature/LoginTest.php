<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    private function anfitrion(): User
    {
        return User::factory()->create(['username' => 'jorxel_WD', 'email' => 'anfitrion@example.com', 'password' => 'secreta-123']);
    }

    public function test_entra_con_usuario(): void
    {
        $user = $this->anfitrion();

        $this->post('/login', ['login' => 'jorxel_WD', 'password' => 'secreta-123'])
            ->assertRedirect(route('quizzes.index'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_entra_con_correo(): void
    {
        $user = $this->anfitrion();

        $this->post('/login', ['login' => 'anfitrion@example.com', 'password' => 'secreta-123'])
            ->assertRedirect(route('quizzes.index'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_rechaza_contrasena_incorrecta(): void
    {
        $this->anfitrion();

        $this->from('/login')->post('/login', ['login' => 'jorxel_WD', 'password' => 'otra'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('login');

        $this->assertGuest();
    }

    public function test_el_editor_pide_login(): void
    {
        $this->get('/quizzes')->assertRedirect(route('login'));
    }

    public function test_salir_cierra_la_sesion(): void
    {
        $this->actingAs($this->anfitrion())->post('/logout')->assertRedirect(route('login'));

        $this->assertGuest();
    }
}
