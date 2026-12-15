<?php

namespace Tests\Seguridad;

use App\Models\Opcion;
use App\Models\Quiz;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Prueba de seguridad: acceso, autorización, fuerza bruta, subida de archivos y fugas de datos.
 */
class SeguridadTest extends TestCase
{
    use RefreshDatabase;

    /** Rutas que pueden abrirse sin sesión. Cualquier ruta nueva pública debe agregarse aquí a propósito. */
    private const RUTAS_PUBLICAS = ['login', 'up', '/', 'storage/{path}'];

    public function test_toda_ruta_no_publica_exige_sesion(): void
    {
        foreach (Route::getRoutes() as $ruta) {
            if (in_array($ruta->uri(), self::RUTAS_PUBLICAS, true)) {
                continue;
            }

            $this->assertContains('auth', $ruta->gatherMiddleware(), "La ruta /{$ruta->uri()} no exige sesión.");
        }
    }

    public function test_sin_sesion_redirige_a_entrar(): void
    {
        $quiz = User::factory()->create()->quizzes()->create(['titulo' => 'Privado', 'tema' => 'normal']);

        $this->get('/quizzes')->assertRedirect(route('login'));
        $this->get("/quizzes/{$quiz->id}/edit")->assertRedirect(route('login'));
        $this->post('/quizzes', ['titulo' => 'X', 'tema' => 'normal'])->assertRedirect(route('login'));
        $this->delete("/quizzes/{$quiz->id}")->assertRedirect(route('login'));
        $this->assertDatabaseHas('quizzes', ['id' => $quiz->id]);
    }

    public function test_el_login_frena_la_fuerza_bruta(): void
    {
        User::factory()->create(['username' => 'anfitrion', 'password' => 'correcta-123']);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['login' => 'anfitrion', 'password' => "mala-$i"]);
        }

        $this->post('/login', ['login' => 'anfitrion', 'password' => 'correcta-123'])->assertStatus(429);
        $this->assertGuest();
    }

    public function test_no_se_puede_asignar_otro_dueno_al_crear_un_quiz(): void
    {
        $yo = User::factory()->create();
        $otro = User::factory()->create();

        $this->actingAs($yo)->post('/quizzes', ['titulo' => 'Mío', 'tema' => 'normal', 'user_id' => $otro->id]);

        $this->assertSame($yo->id, Quiz::sole()->user_id);
    }

    public function test_un_anfitrion_no_toca_preguntas_ajenas(): void
    {
        $dueno = User::factory()->create();
        $quiz = $dueno->quizzes()->create(['titulo' => 'Ajeno', 'tema' => 'normal']);
        $pregunta = $quiz->preguntas()->create(['orden' => 1, 'texto' => 'Original', 'tipo' => 'opcion_multiple', 'tiempo_seg' => 20]);

        $this->actingAs(User::factory()->create());

        $this->get("/preguntas/{$pregunta->id}/edit")->assertForbidden();
        $this->put("/preguntas/{$pregunta->id}", [
            'texto' => 'Cambiada', 'tipo' => 'verdadero_falso', 'tiempo_seg' => 10, 'correcta' => 0,
        ])->assertForbidden();
        $this->post("/preguntas/{$pregunta->id}/mover", ['direccion' => 'abajo'])->assertForbidden();
        $this->delete("/preguntas/{$pregunta->id}")->assertForbidden();

        $this->assertSame('Original', $pregunta->fresh()->texto);
    }

    public function test_rechaza_archivos_que_no_son_imagen(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $quiz = $user->quizzes()->create(['titulo' => 'Q', 'tema' => 'normal']);

        $this->actingAs($user)->post("/quizzes/{$quiz->id}/preguntas", [
            'texto' => '¿Pregunta?', 'tipo' => 'verdadero_falso', 'tiempo_seg' => 10, 'correcta' => 0,
            'imagen' => UploadedFile::fake()->create('shell.php', 1, 'application/x-php'),
        ])->assertSessionHasErrors('imagen');

        $this->assertDatabaseCount('preguntas', 0);
        $this->assertEmpty(Storage::disk('public')->allFiles());
    }

    public function test_los_datos_secretos_no_se_serializan(): void
    {
        $user = User::factory()->create();

        $this->assertArrayNotHasKey('password', $user->toArray());
        $this->assertArrayNotHasKey('remember_token', $user->toArray());
        $this->assertArrayNotHasKey('es_correcta', (new Opcion(['es_correcta' => true]))->toArray());
    }

    public function test_el_texto_del_usuario_se_escapa_en_pantalla(): void
    {
        $user = User::factory()->create();
        $user->quizzes()->create(['titulo' => '<script>alert(1)</script>', 'tema' => 'normal']);

        $this->actingAs($user)->get('/quizzes')
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;', false);
    }
}
