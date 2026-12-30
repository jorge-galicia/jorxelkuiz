<?php

namespace Tests\Feature;

use App\Models\Jugador;
use App\Models\Partida;
use App\Models\User;
use App\Support\FiltroApodos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Filtro de apodos: bloquea groserías fuertes y deja pasar modismos suaves como "chingón".
 * Política y listas: config/groserias.php.
 */
class ApodosTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{string}> */
    public static function apodosValidos(): array
    {
        $apodos = [
            'El más chingón', 'Chingona', 'Los Chingones', 'CHINGONSÍSIMO', 'Un chingo', 'A toda madre', 'Cabrón', 'Pinche Memo',
            'Ana', 'Tío Beto', 'Abuela Lupe', 'Mamá Noel', 'Los Primos', 'Sofi', 'Jesús', 'Peña', 'Bot 33', 'Jugador 1', 'Equipo 4', 'R2D2',
            // Palabras o apellidos que contienen una grosería adentro: solo cuentan las palabras completas.
            'computadora', 'Disputa', 'Reputación', 'Vergara', 'Culebra', 'Escuela', 'Cuchara', 'Putamen', 'Pedro Pendón', 'Cono',
        ];

        return array_combine($apodos, array_map(fn ($a) => [$a], $apodos));
    }

    /** @return array<string, array{string}> */
    public static function apodosBloqueados(): array
    {
        $apodos = [
            'Puto', 'PUTA', 'Pendejo', 'Verga', 'Qué verga', 'Culero', 'Mierda', 'Chinga tu madre', 'Chingadera', 'Maricón', 'Coño', 'HDP',
            'Hijo de puta', 'Tu Puta Madre', 'fuck you', 'Shitty',
            // Disfraces comunes.
            'p u t o', 'p.u.t.o', 'Pu7o', 'puuuuto', 'P3nd3j0', 'p3nd3j0s', 'Ch1ng@da', 'pendeeejo123', 'puto!!!',
            'putamadre', 'hijodeputa', 'ChingaTuMadre',
        ];

        return array_combine($apodos, array_map(fn ($a) => [$a], $apodos));
    }

    #[DataProvider('apodosValidos')]
    public function test_deja_pasar_apodos_normales_y_modismos_suaves(string $apodo): void
    {
        $this->assertFalse(FiltroApodos::contieneGroseria($apodo), "No debía bloquear: $apodo");
    }

    #[DataProvider('apodosBloqueados')]
    public function test_bloquea_groserias_fuertes_y_sus_disfraces(string $apodo): void
    {
        $this->assertTrue(FiltroApodos::contieneGroseria($apodo), "Debía bloquear: $apodo");
    }

    public function test_las_palabras_permitidas_de_la_configuracion_ganan(): void
    {
        config(['groserias.bloqueadas' => ['chingon'], 'groserias.permitidas' => ['chingon']]);

        $this->assertFalse(FiltroApodos::contieneGroseria('Chingón'));
    }

    public function test_se_puede_agregar_una_palabra_nueva_desde_la_configuracion(): void
    {
        $this->assertFalse(FiltroApodos::contieneGroseria('Zanahoria'));

        config(['groserias.bloqueadas' => [...config('groserias.bloqueadas'), 'zanahoria']]);

        $this->assertTrue(FiltroApodos::contieneGroseria('Zanahoria'));
    }

    /** @return array{0: Partida, 1: string} */
    private function partida(string $modo = 'individual'): array
    {
        config(['kuiz.ruta_estado' => storage_path('framework/testing/kuiz-apodos')]);
        File::deleteDirectory(config('kuiz.ruta_estado'));
        $dueno = User::factory()->create();
        $quiz = $dueno->quizzes()->create(['titulo' => 'Q', 'tema' => 'normal']);
        $p = $quiz->preguntas()->create(['orden' => 1, 'texto' => '¿?', 'tipo' => 'verdadero_falso', 'tiempo_seg' => 10]);
        $p->opciones()->create(['texto' => 'Verdadero', 'color' => 'azul', 'es_correcta' => true]);
        $this->actingAs($dueno)->post("/quizzes/{$quiz->id}/partidas", ['modo' => $modo])->assertRedirect();
        auth()->logout();

        return [Partida::sole(), 'kuiz'];
    }

    protected function tearDown(): void
    {
        File::deleteDirectory(storage_path('framework/testing/kuiz-apodos'));
        parent::tearDown();
    }

    public function test_al_unirse_un_apodo_con_groseria_se_rechaza_sin_repetir_la_palabra(): void
    {
        [$p, $avatar] = $this->partida();

        $r = $this->postJson("/j/{$p->pin}/unirse", ['apodo' => 'Pendejo', 'avatar' => $avatar])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('apodo');

        $this->assertSame('Ese apodo no está permitido. Elige otro.', $r->json('errors.apodo.0'));
        $this->assertSame(0, Jugador::count(), 'No debe quedar ningún jugador creado');
    }

    public function test_el_mas_chingon_si_puede_entrar(): void
    {
        [$p, $avatar] = $this->partida();

        $this->postJson("/j/{$p->pin}/unirse", ['apodo' => 'El más chingón', 'avatar' => $avatar])->assertCreated();

        $this->assertSame('El más chingón', Jugador::sole()->apodo);
    }

    public function test_en_modo_equipos_el_mensaje_habla_del_nombre_del_equipo(): void
    {
        [$p, $avatar] = $this->partida('equipos');

        $r = $this->postJson("/j/{$p->pin}/unirse", ['apodo' => 'Los Putos', 'avatar' => $avatar])->assertUnprocessable();

        $this->assertSame('Ese nombre del equipo no está permitido. Elige otro.', $r->json('errors.apodo.0'));
    }

    public function test_un_apodo_rechazado_no_cuenta_como_pin_equivocado(): void
    {
        [$p, $avatar] = $this->partida();

        for ($i = 0; $i < 40; $i++) {
            $this->postJson("/j/{$p->pin}/unirse", ['apodo' => 'Puto', 'avatar' => $avatar])->assertUnprocessable();
        }

        $this->postJson("/j/{$p->pin}/unirse", ['apodo' => 'Ana', 'avatar' => $avatar])->assertCreated();
    }
}
