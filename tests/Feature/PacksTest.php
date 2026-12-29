<?php

namespace Tests\Feature;

use App\Http\Requests\PreguntaRequest;
use App\Models\Quiz;
use App\Models\User;
use App\Services\PartidaService;
use App\Support\Temas;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DinosauriosSeeder;
use Database\Seeders\DisneySeeder;
use Database\Seeders\HarryPotterSeeder;
use Database\Seeders\MarvelSeeder;
use Database\Seeders\NavidadMexicanaSeeder;
use Database\Seeders\StarWarsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PacksTest extends TestCase
{
    use RefreshDatabase;

    private const PACKS = [
        NavidadMexicanaSeeder::class => 15,
        HarryPotterSeeder::class => 20,
        DisneySeeder::class => 20,
        StarWarsSeeder::class => 20,
        MarvelSeeder::class => 24,
        DinosauriosSeeder::class => 24,
    ];

    protected function setUp(): void
    {
        parent::setUp();
        putenv('KUIZ_HOST_USERNAME=anfitrion_test');
        $_ENV['KUIZ_HOST_USERNAME'] = $_SERVER['KUIZ_HOST_USERNAME'] = 'anfitrion_test';
        User::factory()->create(['username' => 'anfitrion_test']);
    }

    public function test_cada_pack_tiene_sus_preguntas_con_una_sola_correcta(): void
    {
        foreach (self::PACKS as $pack => $total) {
            $this->seed($pack);
            $quiz = Quiz::where('titulo', $pack::TITULO)->with('preguntas.opciones')->sole();

            $this->assertSame($pack::TEMA, $quiz->tema);
            $this->assertArrayHasKey($quiz->tema, Temas::TEMAS);
            $this->assertTrue($quiz->publico);
            $this->assertCount($total, $quiz->preguntas, $pack);
            $this->assertSame(range(1, $total), $quiz->preguntas->pluck('orden')->all());
            $this->assertStringNotContainsStringIgnoringCase('demo', $quiz->titulo);

            foreach ($quiz->preguntas as $pregunta) {
                $this->assertSame(1, $pregunta->opciones->where('es_correcta', true)->count(), $pregunta->texto);
                $this->assertCount($pregunta->tipo === 'verdadero_falso' ? 2 : 4, $pregunta->opciones, $pregunta->texto);
                $this->assertLessThanOrEqual(300, mb_strlen($pregunta->texto));
                $this->assertSame($pregunta->opciones->count(), $pregunta->opciones->pluck('texto')->unique()->count(), "Opciones repetidas: {$pregunta->texto}");
            }
        }
    }

    /** Que nadie gane por adivinar el color: la correcta cae en cada color al menos 3 veces. */
    public function test_la_respuesta_correcta_cambia_de_color(): void
    {
        foreach ([HarryPotterSeeder::class, DisneySeeder::class, StarWarsSeeder::class, MarvelSeeder::class, DinosauriosSeeder::class] as $pack) {
            $correctas = collect($pack::PREGUNTAS)->filter(fn ($p) => $p[1] !== null)->countBy(fn ($p) => PreguntaRequest::COLORES[$p[2]]);
            foreach (PreguntaRequest::COLORES as $color) {
                $this->assertGreaterThanOrEqual(3, $correctas[$color] ?? 0, "$pack: pocas correctas en $color");
            }
        }
    }

    public function test_correr_dos_veces_no_duplica(): void
    {
        $this->seed(StarWarsSeeder::class);
        $this->seed(StarWarsSeeder::class);

        $this->assertSame(1, Quiz::where('titulo', StarWarsSeeder::TITULO)->count());
        $this->assertDatabaseCount('preguntas', 20);
        $this->assertDatabaseCount('opciones', 16 * 4 + 4 * 2);
    }

    public function test_el_seeder_general_carga_los_seis_packs(): void
    {
        putenv('KUIZ_HOST_EMAIL=anfitrion@example.com');
        putenv('KUIZ_HOST_PASSWORD=una-contrasena-larga');
        $_ENV['KUIZ_HOST_EMAIL'] = $_SERVER['KUIZ_HOST_EMAIL'] = 'anfitrion@example.com';
        $_ENV['KUIZ_HOST_PASSWORD'] = $_SERVER['KUIZ_HOST_PASSWORD'] = 'una-contrasena-larga';

        $this->seed(DatabaseSeeder::class);

        $this->assertSame(6, Quiz::count());
    }

    public function test_cada_tema_tiene_avatares_con_imagen(): void
    {
        foreach (Temas::TEMAS as $tema => $datos) {
            $this->assertArrayHasKey($datos['avatares'], PartidaService::AVATARES_POR_TEMA, $tema);
            $avatares = PartidaService::avatares($tema);
            $this->assertGreaterThanOrEqual(16, count($avatares), $tema);
            foreach (array_keys($avatares) as $clave) {
                $this->assertFileExists(public_path("avatares/$clave.svg"), "$tema: $clave");
            }
        }
    }
}
