<?php

namespace Tests\Feature;

use App\Models\Quiz;
use App\Models\User;
use Database\Seeders\NavidadMexicanaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NavidadMexicanaSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        putenv('KUIZ_HOST_USERNAME=anfitrion_test');
        $_ENV['KUIZ_HOST_USERNAME'] = $_SERVER['KUIZ_HOST_USERNAME'] = 'anfitrion_test';
        User::factory()->create(['username' => 'anfitrion_test']);
    }

    public function test_crea_15_preguntas_con_una_sola_correcta(): void
    {
        $this->seed(NavidadMexicanaSeeder::class);

        $quiz = Quiz::where('titulo', NavidadMexicanaSeeder::TITULO)->with('preguntas.opciones')->sole();
        $this->assertSame('navidad', $quiz->tema);
        $this->assertCount(15, $quiz->preguntas);
        $this->assertSame(range(1, 15), $quiz->preguntas->pluck('orden')->all());

        foreach ($quiz->preguntas as $pregunta) {
            $this->assertSame(1, $pregunta->opciones->where('es_correcta', true)->count(), $pregunta->texto);
            $esperadas = $pregunta->tipo === 'verdadero_falso' ? 2 : 4;
            $this->assertCount($esperadas, $pregunta->opciones, $pregunta->texto);
        }
    }

    public function test_se_puede_correr_dos_veces_sin_duplicar(): void
    {
        $this->seed(NavidadMexicanaSeeder::class);
        $this->seed(NavidadMexicanaSeeder::class);

        $this->assertSame(1, Quiz::where('titulo', NavidadMexicanaSeeder::TITULO)->count());
        $this->assertDatabaseCount('preguntas', 15);
        $this->assertDatabaseCount('opciones', 12 * 4 + 3 * 2);
    }
}
