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

class PartidaTest extends TestCase
{
    use RefreshDatabase;

    private User $anfitrion;

    private Quiz $quiz;

    protected function setUp(): void
    {
        parent::setUp();
        config(['kuiz.ruta_estado' => storage_path('framework/testing/kuiz')]);
        File::deleteDirectory(config('kuiz.ruta_estado'));
        // Reloj congelado: el puntaje depende de milisegundos y la prueba no debe depender de lo rápido que corra.
        $this->freezeTime();

        $this->anfitrion = User::factory()->create();
        $this->quiz = $this->anfitrion->quizzes()->create(['titulo' => 'Posada', 'tema' => 'navidad']);

        // Pregunta 1: correcta = azul, 20 s. Pregunta 2: verdadero/falso, correcta = Falso (rojo), 10 s.
        $p1 = $this->quiz->preguntas()->create(['orden' => 1, 'texto' => '¿Cuántos días duran las posadas?', 'tipo' => 'opcion_multiple', 'tiempo_seg' => 20]);
        foreach ([['7', 'rojo', false], ['9', 'azul', true], ['12', 'amarillo', false]] as [$t, $c, $ok]) {
            $p1->opciones()->create(['texto' => $t, 'color' => $c, 'es_correcta' => $ok]);
        }
        $p2 = $this->quiz->preguntas()->create(['orden' => 2, 'texto' => 'El bacalao es mexicano', 'tipo' => 'verdadero_falso', 'tiempo_seg' => 10]);
        $p2->opciones()->create(['texto' => 'Verdadero', 'color' => 'azul', 'es_correcta' => false]);
        $p2->opciones()->create(['texto' => 'Falso', 'color' => 'rojo', 'es_correcta' => true]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory(config('kuiz.ruta_estado'));
        parent::tearDown();
    }

    private function iniciar(string $modo = 'individual'): Partida
    {
        $this->actingAs($this->anfitrion)->post("/quizzes/{$this->quiz->id}/partidas", ['modo' => $modo])->assertRedirect();

        return Partida::latest('id')->firstOrFail();
    }

    /** @return array{token: string} */
    private function unir(Partida $p, string $apodo, string $avatar = 'reno'): array
    {
        return $this->postJson("/j/{$p->pin}/unirse", ['apodo' => $apodo, 'avatar' => $avatar])->assertCreated()->json();
    }

    private function estadoPublico(Partida $p): array
    {
        return json_decode(File::get(app(PartidaService::class)->rutaEstado($p->fresh())), true);
    }

    private function avanzar(Partida $p, string $desde)
    {
        return $this->actingAs($this->anfitrion)->postJson("/partidas/{$p->id}/avanzar", ['desde' => $desde]);
    }

    private function responder(Partida $p, string $token, int $n, string $color)
    {
        return $this->postJson("/j/{$p->pin}/responder", ['n' => $n, 'color' => $color], ['X-Kuiz-Token' => $token]);
    }

    public function test_formula_de_puntaje(): void
    {
        $this->assertSame(1000, PartidaService::puntos(0, 20));
        $this->assertSame(750, PartidaService::puntos(10_000, 20));
        $this->assertSame(500, PartidaService::puntos(20_000, 20));
        $this->assertSame(500, PartidaService::puntos(25_000, 20), 'Tarde dentro del margen cuenta como último segundo');
        $this->assertSame(1000, PartidaService::puntos(-50, 20));
    }

    public function test_crear_partida_publica_el_json_con_pin_de_6_digitos(): void
    {
        $p = $this->iniciar();

        $this->assertMatchesRegularExpression('/^\d{6}$/', $p->pin);
        $this->assertSame(24, strlen($p->canal));
        $this->assertSame('espera', $this->estadoPublico($p)['fase']);
        $this->assertSame(2, $this->estadoPublico($p)['total']);
        $this->actingAs($this->anfitrion)->get("/partidas/{$p->id}")->assertOk()->assertSee(substr($p->pin, 0, 3));
    }

    public function test_la_nieve_y_la_musica_solo_salen_con_tema_navidad(): void
    {
        $p = $this->iniciar();
        $this->actingAs($this->anfitrion)->get("/partidas/{$p->id}")->assertOk()
            ->assertSee('data-efecto="nieve"', false)
            ->assertSee('alternarMusica', false);
        $this->get("/j/{$p->pin}")->assertSee('data-efecto="nieve"', false);

        $this->quiz->update(['tema' => 'normal']);
        $this->actingAs($this->anfitrion)->get("/partidas/{$p->id}")->assertDontSee('id="efectos"', false);
        $this->get("/j/{$p->pin}")->assertDontSee('id="efectos"', false);
    }

    public function test_cada_tema_trae_su_efecto_y_sus_avatares(): void
    {
        $p = $this->iniciar();
        foreach (['magia' => ['magia', 'mago', 'reno'], 'fantasia' => ['estrellas', 'princesa', 'mago'], 'galaxia' => ['galaxia', 'cohete', 'princesa'], 'heroes' => ['heroes', 'escudo', 'trex'], 'dinos' => ['jungla', 'trex', 'escudo']] as $tema => [$efecto, $suyo, $ajeno]) {
            $this->quiz->update(['tema' => $tema]);

            $this->actingAs($this->anfitrion)->get("/partidas/{$p->id}")->assertSee("data-efecto=\"$efecto\"", false);
            $config = $this->get("/j/{$p->pin}")->assertSee("data-efecto=\"$efecto\"", false)->viewData('config');

            $this->assertArrayHasKey($suyo, $config['avatares'], "$tema debe ofrecer $suyo");
            // Fuera de Navidad el avatar por defecto es el logo de Kuiz, no el de Jorxel con gorro de Santa.
            $this->assertSame('kuiz', $config['avatarDefecto']);
            $this->assertSame('kuiz', array_key_first($config['avatares']));
            $this->assertArrayNotHasKey('jorxel', $config['avatares']);
            $this->assertArrayNotHasKey($ajeno, $config['avatares'], "$tema no debe ofrecer $ajeno");
        }
    }

    public function test_en_navidad_el_avatar_por_defecto_es_jorxel_con_gorro(): void
    {
        $p = $this->iniciar();
        $config = $this->get("/j/{$p->pin}")->viewData('config');

        $this->assertSame('jorxel', $config['avatarDefecto']);
        $this->assertSame('jorxel', array_key_first($config['avatares']));
        $this->assertArrayNotHasKey('kuiz', $config['avatares']);

        $this->quiz->update(['tema' => 'normal']);
        $this->assertSame('kuiz', $this->get("/j/{$p->pin}")->viewData('config')['avatarDefecto']);
    }

    public function test_no_se_puede_entrar_con_un_avatar_de_otro_tema(): void
    {
        $p = $this->iniciar();
        $this->quiz->update(['tema' => 'galaxia']);

        $this->postJson("/j/{$p->pin}/unirse", ['apodo' => 'Ana', 'avatar' => 'reno'])->assertUnprocessable()->assertJsonValidationErrors('avatar');
        $this->postJson("/j/{$p->pin}/unirse", ['apodo' => 'Ana', 'avatar' => 'cohete'])->assertCreated();
    }

    public function test_no_se_inicia_un_quiz_sin_preguntas(): void
    {
        $vacio = $this->anfitrion->quizzes()->create(['titulo' => 'Vacío', 'tema' => 'normal']);

        $this->actingAs($this->anfitrion)->post("/quizzes/{$vacio->id}/partidas", ['modo' => 'individual'])
            ->assertSessionHasErrors('juego');
        $this->assertDatabaseCount('partidas', 0);
    }

    public function test_partida_completa(): void
    {
        $p = $this->iniciar();
        $ana = $this->unir($p, 'Ana')['token'];
        $beto = $this->unir($p, 'Beto', 'santa')['token'];

        $this->assertSame(['Beto', 'Ana'], array_column($this->estadoPublico($p)['lobby'], 'a'));

        // Pregunta 1
        $this->avanzar($p, 'espera')->assertOk()->assertJsonPath('estado.fase', 'pregunta');
        $estado = $this->estadoPublico($p);
        $this->assertSame(1, $estado['pregunta']['n']);
        $this->assertSame(['rojo', 'azul', 'amarillo'], array_column($estado['opciones'], 'c'));

        $this->travel(5)->seconds();
        $this->responder($p, $ana, 1, 'azul')->assertOk();       // correcta a los 5 s
        $this->assertSame('pregunta', $this->estadoPublico($p)['fase']);
        $this->assertSame(1, $this->estadoPublico($p)['respondidos']);

        $this->responder($p, $beto, 1, 'rojo')->assertOk();      // incorrecta; ya respondieron todos
        $estado = $this->estadoPublico($p);
        $this->assertSame('resultado', $estado['fase'], 'Se cierra sola cuando responden todos');
        $this->assertSame('azul', $estado['resultado']['correcta']);
        $this->assertSame(['rojo' => 1, 'azul' => 1, 'amarillo' => 0], $estado['resultado']['conteo']);

        $yoAna = $this->getJson("/j/{$p->pin}/yo", ['X-Kuiz-Token' => $ana])->assertOk()->json('yo');
        $this->assertSame(875, $yoAna['puntos']);                // round(1000 * (1 - 5/40))
        $this->assertSame(1, $yoAna['lugar']);
        $this->assertTrue($yoAna['ultima']['correcta']);

        $yoBeto = $this->getJson("/j/{$p->pin}/yo", ['X-Kuiz-Token' => $beto])->json('yo');
        $this->assertFalse($yoBeto['ultima']['correcta']);
        $this->assertSame(2, $yoBeto['lugar']);

        // Top 5
        $this->avanzar($p, 'resultado')->assertJsonPath('estado.fase', 'ranking');
        $this->assertSame([['a' => 'Ana', 'v' => 'reno', 'p' => 875], ['a' => 'Beto', 'v' => 'santa', 'p' => 0]], $this->estadoPublico($p)['top']);

        // Pregunta 2: nadie responde y el anfitrión la cierra
        $this->avanzar($p, 'ranking')->assertJsonPath('estado.pregunta.n', 2);
        $this->avanzar($p, 'pregunta')->assertJsonPath('estado.fase', 'resultado');

        // Última pregunta: del resultado se va directo al podio
        $this->avanzar($p, 'resultado')->assertJsonPath('estado.fase', 'podio');
        $p->refresh();
        $this->assertSame('terminada', $p->estado);
        $this->assertNotNull($p->terminada_at);
        $this->assertSame('Ana', $this->estadoPublico($p)['top'][0]['a']);
    }

    public function test_el_json_nunca_lleva_la_correcta_con_la_pregunta_abierta(): void
    {
        $p = $this->iniciar();
        $this->unir($p, 'Ana');
        $this->avanzar($p, 'espera');

        $crudo = File::get(app(PartidaService::class)->rutaEstado($p));

        $this->assertArrayNotHasKey('resultado', $this->estadoPublico($p));
        $this->assertStringNotContainsString('correcta', $crudo);
        $this->assertStringNotContainsString('es_correcta', $crudo);
        $this->assertStringNotContainsString('token', $crudo);
    }

    public function test_yo_no_revela_los_puntos_de_la_pregunta_abierta(): void
    {
        $p = $this->iniciar();
        $ana = $this->unir($p, 'Ana')['token'];
        $this->unir($p, 'Beto');
        $this->avanzar($p, 'espera');
        $this->responder($p, $ana, 1, 'azul');

        $yo = $this->getJson("/j/{$p->pin}/yo", ['X-Kuiz-Token' => $ana])->json('yo');

        $this->assertSame(0, $yo['puntos']);
        $this->assertNull($yo['lugar']);
        $this->assertArrayNotHasKey('correcta', $yo['ultima']);
    }

    public function test_reglas_al_responder(): void
    {
        $p = $this->iniciar();
        $ana = $this->unir($p, 'Ana')['token'];
        $this->unir($p, 'Beto');

        $this->responder($p, $ana, 1, 'azul')->assertStatus(409);           // aún no empieza
        $this->avanzar($p, 'espera');

        $this->responder($p, $ana, 2, 'azul')->assertStatus(409);           // otra pregunta
        $this->responder($p, $ana, 1, 'verde')->assertStatus(422);          // color sin opción
        $this->responder($p, $ana, 1, 'azul')->assertOk();
        $this->responder($p, $ana, 1, 'rojo')->assertStatus(409)
            ->assertJsonPath('mensaje', 'Ya respondiste esta pregunta.');

        $this->assertDatabaseCount('respuestas', 1);
    }

    public function test_respuesta_fuera_de_tiempo_se_rechaza(): void
    {
        $p = $this->iniciar();
        $ana = $this->unir($p, 'Ana')['token'];
        $this->avanzar($p, 'espera');

        $this->travel(20_000 + config('kuiz.gracia_ms') + 100)->milliseconds();

        $this->responder($p, $ana, 1, 'azul')->assertStatus(409)->assertJsonPath('mensaje', 'Se acabó el tiempo.');
    }

    public function test_avanzar_es_idempotente(): void
    {
        $p = $this->iniciar();
        $this->unir($p, 'Ana');

        $this->avanzar($p, 'espera')->assertJsonPath('estado.pregunta.n', 1);
        // Doble clic, o el reloj y el botón al mismo tiempo: la fase ya no es "espera", no pasa nada.
        $this->avanzar($p, 'espera')->assertJsonPath('estado.fase', 'pregunta')->assertJsonPath('estado.pregunta.n', 1);
        $this->avanzar($p, 'pregunta');
        $this->avanzar($p, 'pregunta')->assertJsonPath('estado.fase', 'resultado');
    }

    public function test_tras_el_resultado_se_puede_pasar_directo_a_la_siguiente(): void
    {
        $p = $this->iniciar();
        $this->unir($p, 'Ana');
        $this->avanzar($p, 'espera');
        $this->avanzar($p, 'pregunta');

        $this->actingAs($this->anfitrion)->postJson("/partidas/{$p->id}/avanzar", ['desde' => 'resultado', 'saltar_ranking' => true])
            ->assertJsonPath('estado.fase', 'pregunta')
            ->assertJsonPath('estado.pregunta.n', 2);

        // En la última pregunta, saltar el ranking igual lleva al podio.
        $this->avanzar($p, 'pregunta');
        $this->actingAs($this->anfitrion)->postJson("/partidas/{$p->id}/avanzar", ['desde' => 'resultado', 'saltar_ranking' => true])
            ->assertJsonPath('estado.fase', 'podio');
    }

    public function test_el_json_avisa_quien_entra_a_media_partida(): void
    {
        $p = $this->iniciar();
        $this->unir($p, 'Ana');
        $this->avanzar($p, 'espera');
        $this->unir($p, 'Tardío', 'pinata');

        $estado = $this->estadoPublico($p);
        $this->assertSame('pregunta', $estado['fase']);
        $this->assertSame(['a' => 'Tardío', 'v' => 'pinata'], array_intersect_key($estado['ultimos'][0], ['a' => 1, 'v' => 1]));
        $this->assertSame(2, $estado['jugadores']);
        $this->assertArrayNotHasKey('token_reconexion', $estado['ultimos'][0]);
    }

    public function test_cada_avatar_tiene_su_imagen_sin_codigo(): void
    {
        $this->assertGreaterThanOrEqual(20, count(PartidaService::AVATARES));

        foreach (array_keys(PartidaService::AVATARES) as $clave) {
            $ruta = public_path("avatares/$clave.svg");
            $this->assertFileExists($ruta, "Falta la imagen del avatar $clave");
            $svg = File::get($ruta);
            $this->assertStringContainsString('<svg', $svg);
            $this->assertDoesNotMatchRegularExpression('/<script|javascript:|\son\w+=|<foreignObject/i', $svg, "El avatar $clave trae código");
        }

        $this->assertFileExists(public_path('avatares/LICENSE.txt'));
    }

    public function test_no_empieza_sin_jugadores(): void
    {
        $p = $this->iniciar();

        $this->avanzar($p, 'espera')->assertStatus(422);
        $this->assertSame('espera', $p->fresh()->fase);
    }

    public function test_terminar_antes_lleva_al_podio(): void
    {
        $p = $this->iniciar();
        $this->unir($p, 'Ana');
        $this->avanzar($p, 'espera');

        $this->actingAs($this->anfitrion)->postJson("/partidas/{$p->id}/terminar")->assertJsonPath('estado.fase', 'podio');
        $this->assertSame('terminada', $p->fresh()->estado);
    }

    public function test_reconexion_con_token_conserva_los_puntos(): void
    {
        $p = $this->iniciar();
        $ana = $this->unir($p, 'Ana')['token'];
        $this->unir($p, 'Beto');
        $this->avanzar($p, 'espera');
        $this->responder($p, $ana, 1, 'azul');
        $this->avanzar($p, 'pregunta');

        $this->postJson("/j/{$p->pin}/reconectar", [], ['X-Kuiz-Token' => $ana])
            ->assertOk()
            ->assertJsonPath('yo.apodo', 'Ana')
            ->assertJsonPath('yo.puntos', 1000)
            ->assertJsonPath('yo.ultima.respondio', true);

        $this->postJson("/j/{$p->pin}/reconectar", [], ['X-Kuiz-Token' => str_repeat('a', 64)])->assertStatus(401);
    }

    public function test_apodo_y_avatar_se_validan(): void
    {
        $p = $this->iniciar();
        $this->unir($p, 'Ana');

        $this->postJson("/j/{$p->pin}/unirse", ['apodo' => 'ana', 'avatar' => 'reno'])->assertStatus(422)
            ->assertJsonPath('mensaje', 'Ese nombre ya está en uso. Elige otro.');
        $this->postJson("/j/{$p->pin}/unirse", ['apodo' => 'Carlos', 'avatar' => 'dinosaurio'])->assertJsonValidationErrors('avatar');
        $this->postJson("/j/{$p->pin}/unirse", ['apodo' => str_repeat('x', 21), 'avatar' => 'reno'])->assertJsonValidationErrors('apodo');
        $this->postJson("/j/{$p->pin}/unirse", ['apodo' => '', 'avatar' => 'reno'])->assertJsonValidationErrors('apodo');

        $this->assertSame(1, $p->jugadores()->count());
    }

    public function test_partida_llena(): void
    {
        config(['kuiz.max_jugadores' => 2]);
        $p = $this->iniciar();
        $this->unir($p, 'Ana');
        $this->unir($p, 'Beto');

        $this->postJson("/j/{$p->pin}/unirse", ['apodo' => 'Carlos', 'avatar' => 'reno'])->assertStatus(409);
    }

    public function test_modo_equipos_guarda_el_equipo(): void
    {
        $p = $this->iniciar('equipos');
        $this->unir($p, 'Los Renos');

        $this->assertSame('Los Renos', Jugador::sole()->equipo);
        $this->get("/j/{$p->pin}")->assertOk()->assertSee('Nombre del equipo');
    }

    public function test_jugador_entra_por_pin(): void
    {
        $p = $this->iniciar();

        $this->get('/j')->assertOk();
        $this->post('/j', ['pin' => $p->pin])->assertRedirect("/j/{$p->pin}");
        $this->from('/j')->post('/j', ['pin' => '000000'])->assertSessionHasErrors('pin');
        $this->get("/j/{$p->pin}")->assertOk()->assertSee('Tu apodo');
    }

    public function test_partida_terminada_ya_no_acepta_jugadores(): void
    {
        $p = $this->iniciar();
        $this->actingAs($this->anfitrion)->postJson("/partidas/{$p->id}/terminar");

        $this->get("/j/{$p->pin}")->assertRedirect(route('jugar.inicio'));
        $this->postJson("/j/{$p->pin}/unirse", ['apodo' => 'Ana', 'avatar' => 'reno'])->assertNotFound();
    }

    public function test_limpiar_borra_jugadores_viejos_y_cierra_partidas_abandonadas(): void
    {
        $p = $this->iniciar();
        $this->unir($p, 'Ana');
        $this->avanzar($p, 'espera');

        $this->travel(31)->days();
        $this->artisan('kuiz:limpiar')->assertSuccessful();

        $this->assertDatabaseCount('jugadores', 0);
        $this->assertDatabaseCount('respuestas', 0);
        $this->assertSame('terminada', $p->fresh()->estado);
    }
}
