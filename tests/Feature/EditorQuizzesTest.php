<?php

namespace Tests\Feature;

use App\Models\Pregunta;
use App\Models\Quiz;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EditorQuizzesTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    private function quiz(?User $dueno = null): Quiz
    {
        return ($dueno ?? $this->user)->quizzes()->create(['titulo' => 'Posada 2026', 'tema' => 'navidad']);
    }

    private function preguntaMultiple(array $extra = []): array
    {
        return [
            'texto' => '¿Qué se rompe en una posada?',
            'tipo' => 'opcion_multiple',
            'tiempo_seg' => 20,
            'opciones' => ['La piñata', 'Un plato', 'Un vaso', ''],
            'correcta' => 0,
            ...$extra,
        ];
    }

    public function test_crea_edita_y_borra_un_quiz(): void
    {
        $this->actingAs($this->user)->post('/quizzes', ['titulo' => 'Nochebuena', 'tema' => 'navidad', 'publico' => '1'])
            ->assertRedirect();

        $quiz = Quiz::firstOrFail();
        $this->assertSame($this->user->id, $quiz->user_id);
        $this->assertTrue($quiz->publico);

        $this->put("/quizzes/{$quiz->id}", ['titulo' => 'Año Nuevo', 'tema' => 'normal'])->assertRedirect();
        $this->assertSame('Año Nuevo', $quiz->fresh()->titulo);
        $this->assertFalse($quiz->fresh()->publico);

        $this->get('/quizzes')->assertOk()->assertSee('Año Nuevo');

        $this->delete("/quizzes/{$quiz->id}")->assertRedirect(route('quizzes.index'));
        $this->assertDatabaseCount('quizzes', 0);
    }

    public function test_agrega_pregunta_de_opcion_multiple_sin_opciones_vacias(): void
    {
        $quiz = $this->quiz();

        $this->actingAs($this->user)->post("/quizzes/{$quiz->id}/preguntas", $this->preguntaMultiple())
            ->assertRedirect(route('quizzes.edit', $quiz));

        $pregunta = $quiz->preguntas()->with('opciones')->firstOrFail();
        $this->assertSame(1, $pregunta->orden);
        $this->assertSame(['La piñata', 'Un plato', 'Un vaso'], $pregunta->opciones->pluck('texto')->all());
        $this->assertSame(['rojo', 'azul', 'amarillo'], $pregunta->opciones->pluck('color')->all());
        $this->assertSame('La piñata', $pregunta->opciones->firstWhere('es_correcta', true)->texto);
    }

    public function test_agrega_pregunta_verdadero_falso(): void
    {
        $quiz = $this->quiz();

        $this->actingAs($this->user)->post("/quizzes/{$quiz->id}/preguntas", [
            'texto' => 'Las posadas duran nueve días',
            'tipo' => 'verdadero_falso',
            'tiempo_seg' => 10,
            'correcta' => 0,
        ])->assertRedirect();

        $opciones = $quiz->preguntas()->firstOrFail()->opciones;
        $this->assertSame(['Verdadero', 'Falso'], $opciones->pluck('texto')->all());
        $this->assertSame('Verdadero', $opciones->firstWhere('es_correcta', true)->texto);
    }

    public function test_rechaza_menos_de_dos_opciones_y_correcta_vacia(): void
    {
        $quiz = $this->quiz();
        $this->actingAs($this->user);

        $this->post("/quizzes/{$quiz->id}/preguntas", $this->preguntaMultiple(['opciones' => ['Solo una', '', '', '']]))
            ->assertSessionHasErrors('opciones');

        $this->post("/quizzes/{$quiz->id}/preguntas", $this->preguntaMultiple(['correcta' => 3]))
            ->assertSessionHasErrors('correcta');

        $this->post("/quizzes/{$quiz->id}/preguntas", $this->preguntaMultiple(['tiempo_seg' => 7]))
            ->assertSessionHasErrors('tiempo_seg');

        $this->assertDatabaseCount('preguntas', 0);
    }

    public function test_editar_pregunta_conserva_los_id_de_las_opciones(): void
    {
        $quiz = $this->quiz();
        $this->actingAs($this->user)->post("/quizzes/{$quiz->id}/preguntas", $this->preguntaMultiple());
        $pregunta = $quiz->preguntas()->firstOrFail();
        $idsAntes = $pregunta->opciones()->orderBy('id')->pluck('id')->all();

        $this->put("/preguntas/{$pregunta->id}", $this->preguntaMultiple(['opciones' => ['La piñata', 'Un plato', '', ''], 'correcta' => 1]))
            ->assertRedirect(route('quizzes.edit', $quiz));

        $opciones = $pregunta->opciones()->orderBy('id')->get();
        $this->assertSame(array_slice($idsAntes, 0, 2), $opciones->pluck('id')->all());
        $this->assertSame('Un plato', $opciones->firstWhere('es_correcta', true)->texto);
    }

    public function test_mueve_y_borra_preguntas_renumerando(): void
    {
        $quiz = $this->quiz();
        $this->actingAs($this->user);
        foreach (['Uno', 'Dos', 'Tres'] as $texto) {
            $this->post("/quizzes/{$quiz->id}/preguntas", $this->preguntaMultiple(['texto' => $texto]));
        }
        $tres = Pregunta::where('texto', 'Tres')->firstOrFail();

        $this->post("/preguntas/{$tres->id}/mover", ['direccion' => 'arriba']);
        $this->assertSame(['Uno', 'Tres', 'Dos'], $quiz->preguntas()->pluck('texto')->all());

        $this->delete('/preguntas/'.Pregunta::where('texto', 'Uno')->value('id'));
        $this->assertSame(['Tres', 'Dos'], $quiz->preguntas()->pluck('texto')->all());
        $this->assertSame([1, 2], $quiz->preguntas()->pluck('orden')->all());
    }

    public function test_sube_y_quita_imagen(): void
    {
        Storage::fake('public');
        $quiz = $this->quiz();
        $this->actingAs($this->user)->post("/quizzes/{$quiz->id}/preguntas",
            $this->preguntaMultiple(['imagen' => UploadedFile::fake()->image('pinata.jpg')]));

        $pregunta = $quiz->preguntas()->firstOrFail();
        Storage::disk('public')->assertExists($pregunta->imagen_url);
        $ruta = $pregunta->imagen_url;

        $this->put("/preguntas/{$pregunta->id}", $this->preguntaMultiple(['quitar_imagen' => '1']));

        $this->assertNull($pregunta->fresh()->imagen_url);
        Storage::disk('public')->assertMissing($ruta);
    }

    public function test_otro_anfitrion_no_puede_tocar_el_quiz(): void
    {
        $ajeno = $this->quiz(User::factory()->create());
        $this->actingAs($this->user)->post("/quizzes/{$ajeno->id}/preguntas", $this->preguntaMultiple());
        $this->assertDatabaseCount('preguntas', 0);

        $this->actingAs($this->user)->get("/quizzes/{$ajeno->id}/edit")->assertForbidden();
        $this->put("/quizzes/{$ajeno->id}", ['titulo' => 'Hackeado', 'tema' => 'normal'])->assertForbidden();
        $this->delete("/quizzes/{$ajeno->id}")->assertForbidden();
        $this->get('/quizzes')->assertDontSee('Posada 2026');
    }

    public function test_pantallas_del_editor_cargan(): void
    {
        $quiz = $this->quiz();
        $this->actingAs($this->user)->post("/quizzes/{$quiz->id}/preguntas", $this->preguntaMultiple());
        $pregunta = $quiz->preguntas()->firstOrFail();

        $this->get('/quizzes/create')->assertOk();
        $this->get("/quizzes/{$quiz->id}/edit")->assertOk()->assertSee('¿Qué se rompe en una posada?');
        $this->get("/quizzes/{$quiz->id}/preguntas/create")->assertOk();
        $this->get("/preguntas/{$pregunta->id}/edit")->assertOk()->assertSee('La piñata');
    }
}
