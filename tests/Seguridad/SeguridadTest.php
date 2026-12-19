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
    private const RUTAS_PUBLICAS = [
        'login', 'up', '/', 'storage/{path}', 'manifest.webmanifest',
        // Jugadores: sin cuenta, se identifican con su token.
        'j', 'j/{pin}', 'j/{pin}/unirse', 'j/{pin}/reconectar', 'j/{pin}/responder', 'j/{pin}/yo',
    ];

    private function partidaJugando(): array
    {
        config(['kuiz.ruta_estado' => storage_path('framework/testing/kuiz-seguridad')]);
        $dueno = User::factory()->create();
        $quiz = $dueno->quizzes()->create(['titulo' => 'Q', 'tema' => 'normal']);
        $pregunta = $quiz->preguntas()->create(['orden' => 1, 'texto' => '¿?', 'tipo' => 'verdadero_falso', 'tiempo_seg' => 20]);
        $pregunta->opciones()->create(['texto' => 'Verdadero', 'color' => 'azul', 'es_correcta' => true]);
        $pregunta->opciones()->create(['texto' => 'Falso', 'color' => 'rojo', 'es_correcta' => false]);

        $juego = app(\App\Services\PartidaService::class);
        $partida = $juego->crear($quiz, 'individual');
        $jugador = $juego->unir($partida, 'Ana', 'reno');
        $juego->avanzar($partida, 'espera');

        return [$dueno, $partida->fresh(), $jugador];
    }

    public function test_el_jugador_necesita_su_token_de_esa_partida(): void
    {
        [, $partida, $jugador] = $this->partidaJugando();
        [, $otra, $ajeno] = $this->partidaJugando();

        $datos = ['n' => 1, 'color' => 'azul'];
        $this->postJson("/j/{$partida->pin}/responder", $datos)->assertStatus(401);
        $this->postJson("/j/{$partida->pin}/responder", $datos, ['X-Kuiz-Token' => 'corto'])->assertStatus(401);
        // Un token válido de otra partida no sirve aquí.
        $this->postJson("/j/{$partida->pin}/responder", $datos, ['X-Kuiz-Token' => $ajeno->token_reconexion])->assertStatus(401);
        $this->getJson("/j/{$partida->pin}/yo")->assertStatus(401);

        $this->assertDatabaseCount('respuestas', 0);
        \Illuminate\Support\Facades\File::deleteDirectory(config('kuiz.ruta_estado'));
    }

    public function test_el_json_publico_no_trae_la_respuesta_ni_tokens(): void
    {
        [, $partida, $jugador] = $this->partidaJugando();

        $crudo = file_get_contents(app(\App\Services\PartidaService::class)->rutaEstado($partida));

        $this->assertStringNotContainsString('correcta', $crudo);
        $this->assertStringNotContainsString($jugador->token_reconexion, $crudo);
        \Illuminate\Support\Facades\File::deleteDirectory(config('kuiz.ruta_estado'));
    }

    public function test_otro_anfitrion_no_controla_la_partida(): void
    {
        [, $partida] = $this->partidaJugando();

        $this->actingAs(User::factory()->create());
        $this->get("/partidas/{$partida->id}")->assertForbidden();
        $this->postJson("/partidas/{$partida->id}/avanzar", ['desde' => 'pregunta'])->assertForbidden();
        $this->postJson("/partidas/{$partida->id}/terminar")->assertForbidden();

        $this->assertSame('pregunta', $partida->fresh()->fase);
        \Illuminate\Support\Facades\File::deleteDirectory(config('kuiz.ruta_estado'));
    }

    public function test_el_service_worker_nunca_toca_el_json_de_la_partida(): void
    {
        $sw = file_get_contents(public_path('sw.js'));

        // Solo carpetas de archivos estáticos; nada de /kuiz/ (JSON vivo), páginas ni POST.
        $this->assertStringContainsString("const ESTATICOS = ['/build/', '/avatares/', '/marca/'];", $sw);
        $this->assertDoesNotMatchRegularExpression("/ESTATICOS\s*=.*kuiz\//", $sw);
        $this->assertStringContainsString("request.method !== 'GET'", $sw);
        $this->assertStringContainsString('url.origin !== self.location.origin', $sw);
        $this->assertStringNotContainsString('cache.addAll', $sw, 'No debe precargar páginas.');
    }

    public function test_adivinar_pines_se_frena(): void
    {
        for ($i = 0; $i < 30; $i++) {
            $this->post('/j', ['pin' => str_pad((string) $i, 6, '0', STR_PAD_LEFT)]);
        }

        $this->post('/j', ['pin' => '123456'])->assertStatus(429);
    }

    public function test_adivinar_pines_por_cualquier_ruta_cuenta_igual(): void
    {
        for ($i = 0; $i < 15; $i++) {
            $this->get('/j/'.str_pad((string) $i, 6, '0', STR_PAD_LEFT));
            $this->postJson('/j/'.str_pad((string) ($i + 100), 6, '0', STR_PAD_LEFT).'/unirse', ['apodo' => 'X', 'avatar' => 'reno']);
        }

        $this->get('/j/999999')->assertStatus(429);
        $this->postJson('/j/999998/unirse', ['apodo' => 'X', 'avatar' => 'reno'])->assertStatus(429);
    }

    public function test_quien_entra_con_el_pin_correcto_nunca_se_frena(): void
    {
        [, $partida] = $this->partidaJugando();

        // Como una familia de 60 en el mismo WiFi: misma IP, todos con el PIN correcto.
        for ($i = 0; $i < 60; $i++) {
            $this->get("/j/{$partida->pin}")->assertOk();
            $this->postJson("/j/{$partida->pin}/unirse", ['apodo' => "Primo $i", 'avatar' => 'reno'])->assertCreated();
        }

        \Illuminate\Support\Facades\File::deleteDirectory(config('kuiz.ruta_estado'));
    }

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

    /**
     * Las pone Apache (public/.htaccess), así que aquí se revisa el archivo; scripts/pre-push.ps1 las revisa en el Apache local.
     * X-Frame-Options debe ser SAMEORIGIN: con DENY se rompe el pop-up "¿Cómo se juega?", que es un iframe del mismo sitio.
     */
    public function test_apache_envia_las_cabeceras_de_seguridad(): void
    {
        $htaccess = file_get_contents(public_path('.htaccess'));

        $this->assertStringContainsString('Header always set X-Content-Type-Options "nosniff"', $htaccess);
        $this->assertStringContainsString('Header always set X-Frame-Options "SAMEORIGIN"', $htaccess);
        $this->assertMatchesRegularExpression('/Header always set Strict-Transport-Security "max-age=\d{7,}" "expr=%\{HTTPS\} == \'on\'"/', $htaccess);
    }
}
