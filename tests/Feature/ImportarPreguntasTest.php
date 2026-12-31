<?php

namespace Tests\Feature;

use App\Models\Quiz;
use App\Models\User;
use App\Services\ImportadorPreguntas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Writer\XLSX\Writer;
use Tests\TestCase;

class ImportarPreguntasTest extends TestCase
{
    use RefreshDatabase;

    private const ENCABEZADO = ['Pregunta', 'Tipo', 'Opción 1', 'Opción 2', 'Opción 3', 'Opción 4', 'Correcta', 'Tiempo'];

    private User $user;

    private array $temporales = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    protected function tearDown(): void
    {
        foreach ($this->temporales as $ruta) {
            @unlink($ruta);
        }
        parent::tearDown();
    }

    private function quiz(?User $dueno = null): Quiz
    {
        return ($dueno ?? $this->user)->quizzes()->create(['titulo' => 'Posada', 'tema' => 'navidad']);
    }

    /** Crea un .xlsx con la hoja "Preguntas" y las filas dadas. */
    private function xlsx(array $filas, bool $conEncabezado = true, string $hoja = 'Preguntas'): string
    {
        $ruta = tempnam(sys_get_temp_dir(), 'kt').'.xlsx';
        $this->temporales[] = $ruta;
        $w = new Writer;
        $w->openToFile($ruta);
        $w->getCurrentSheet()->setName($hoja);
        if ($conEncabezado) {
            $w->addRow(Row::fromValues(self::ENCABEZADO));
        }
        foreach ($filas as $fila) {
            $w->addRow(Row::fromValues($fila));
        }
        $w->close();

        return $ruta;
    }

    private function subir(Quiz $quiz, string $ruta, array $extra = [], ?User $como = null)
    {
        $archivo = new UploadedFile($ruta, 'preguntas.xlsx', null, null, true);

        return $this->actingAs($como ?? $this->user)->post(
            route('quizzes.importar.store', $quiz),
            ['archivo' => $archivo, 'modo' => 'agregar', ...$extra],
        );
    }

    public function test_importa_multiple_y_verdadero_falso_como_el_editor(): void
    {
        $quiz = $this->quiz();
        $ruta = $this->xlsx([
            ['¿Qué se rompe?', 'Opción múltiple', 'La piñata', 'Un plato', 'Un vaso', '', 'B', 30],
            ['El cacao es mesoamericano', 'Verdadero/Falso', '', '', '', '', 'Verdadero', ''],
        ]);

        $this->subir($quiz, $ruta)->assertRedirect(route('quizzes.edit', $quiz))->assertSessionHas('ok', '2 preguntas importadas.');

        [$p1, $p2] = $quiz->preguntas()->with('opciones')->get()->all();
        $this->assertSame([1, 2], [$p1->orden, $p2->orden]);
        $this->assertSame('opcion_multiple', $p1->tipo);
        $this->assertSame(30, $p1->tiempo_seg);
        $this->assertSame(['La piñata', 'Un plato', 'Un vaso'], $p1->opciones->pluck('texto')->all());
        $this->assertSame(['rojo', 'azul', 'amarillo'], $p1->opciones->pluck('color')->all());
        $this->assertSame('Un plato', $p1->opciones->firstWhere('es_correcta', true)->texto);
        $this->assertSame('verdadero_falso', $p2->tipo);
        $this->assertSame(10, $p2->tiempo_seg);
        $this->assertSame(['Verdadero', 'Falso'], $p2->opciones->pluck('texto')->all());
        $this->assertSame(['azul', 'rojo'], $p2->opciones->pluck('color')->all());
        $this->assertTrue((bool) $p2->opciones[0]->es_correcta);
    }

    public function test_la_correcta_acepta_numero_letra_o_texto(): void
    {
        $quiz = $this->quiz();
        $ruta = $this->xlsx([
            ['P1', '', 'a', 'b', 'c', 'd', 3, ''],
            ['P2', '', 'a', 'b', 'c', 'd', 'd', ''],
            ['P3', '', 'uno', 'dos', 'tres', '', ' DOS ', ''],
        ]);
        $this->subir($quiz, $ruta)->assertSessionHas('ok');

        $correctas = $quiz->preguntas()->with('opciones')->get()
            ->map(fn ($p) => $p->opciones->firstWhere('es_correcta', true)->texto)->all();
        $this->assertSame(['c', 'd', 'dos'], $correctas);
        $this->assertSame(20, $quiz->preguntas()->first()->tiempo_seg);
    }

    public function test_la_hoja_ejemplo_de_la_plantilla_se_importa_sin_errores(): void
    {
        $importador = new ImportadorPreguntas;
        $ruta = $this->xlsx($importador->ejemplos());

        $resultado = $importador->leer($ruta);

        $this->assertSame([], $resultado['errores']);
        $this->assertCount(count($importador->ejemplos()), $resultado['preguntas']);
    }

    public function test_la_plantilla_tiene_tres_hojas_y_la_de_preguntas_esta_vacia(): void
    {
        $ruta = (new ImportadorPreguntas)->plantilla();
        $this->temporales[] = $ruta;
        $lector = new Reader;
        $lector->open($ruta);
        $filas = [];
        foreach ($lector->getSheetIterator() as $hoja) {
            $filas[$hoja->getName()] = iterator_count($hoja->getRowIterator());
        }
        $lector->close();

        $this->assertSame(['Instrucciones', 'Ejemplo', 'Preguntas'], array_keys($filas));
        $this->assertSame(1, $filas['Preguntas']);
        $this->assertGreaterThan(1, $filas['Ejemplo']);

        // La plantilla recién descargada no trae preguntas: no debe guardar nada.
        $quiz = $this->quiz();
        $this->subir($quiz, $ruta)->assertRedirect(route('quizzes.importar.create', $quiz))->assertSessionHas('errores_importacion');
        $this->assertSame(0, $quiz->preguntas()->count());
    }

    public function test_si_una_fila_falla_no_se_guarda_nada_y_se_indica_la_fila(): void
    {
        $quiz = $this->quiz();
        $ruta = $this->xlsx([
            ['Buena', '', 'a', 'b', '', '', 1, ''],          // fila 2
            ['', '', 'a', 'b', '', '', 1, ''],                // fila 3: sin pregunta
            ['Hueco', '', 'a', '', 'c', '', 1, ''],           // fila 4: hueco
            ['Una sola', '', 'a', '', '', '', 1, ''],         // fila 5
            ['Tiempo', '', 'a', 'b', '', '', 1, 15],          // fila 6
            ['Sin correcta', '', 'a', 'b', '', '', 'zzz', ''], // fila 7
            ['Tipo', 'Abierta', 'a', 'b', '', '', 1, ''],     // fila 8
            ['VF mal', 'Verdadero/Falso', '', '', '', '', 'Quizás', ''], // fila 9
            ['Apunta a vacía', '', 'a', 'b', '', '', 4, ''],  // fila 10
            [str_repeat('x', 301), '', 'a', 'b', '', '', 1, ''], // fila 11
        ]);

        $resp = $this->subir($quiz, $ruta);
        $errores = implode("\n", session('errores_importacion'));

        $resp->assertRedirect(route('quizzes.importar.create', $quiz));
        $this->assertSame(0, $quiz->preguntas()->count());
        foreach (range(3, 11) as $fila) {
            $this->assertStringContainsString("Fila $fila:", $errores);
        }
        $this->assertStringNotContainsString('Fila 2:', $errores);
    }

    public function test_reemplazar_borra_las_actuales_y_agregar_las_conserva(): void
    {
        $quiz = $this->quiz();
        $this->subir($quiz, $this->xlsx([['Uno', '', 'a', 'b', '', '', 1, '']]));
        $this->subir($quiz, $this->xlsx([['Dos', '', 'a', 'b', '', '', 1, '']]));
        $this->assertSame(['Uno', 'Dos'], $quiz->preguntas()->pluck('texto')->all());
        $this->assertSame([1, 2], $quiz->preguntas()->pluck('orden')->all());

        $this->subir($quiz, $this->xlsx([['Tres', '', 'a', 'b', '', '', 1, '']]), ['modo' => 'reemplazar'])
            ->assertSessionHasErrors('confirmar');
        $this->assertSame(2, $quiz->preguntas()->count());

        $this->subir($quiz, $this->xlsx([['Tres', '', 'a', 'b', '', '', 1, '']]), ['modo' => 'reemplazar', 'confirmar' => '1']);
        $this->assertSame(['Tres'], $quiz->preguntas()->pluck('texto')->all());
        $this->assertSame(1, $quiz->preguntas()->first()->orden);
    }

    public function test_un_error_al_reemplazar_no_borra_las_actuales(): void
    {
        $quiz = $this->quiz();
        $this->subir($quiz, $this->xlsx([['Uno', '', 'a', 'b', '', '', 1, '']]));

        $this->subir($quiz, $this->xlsx([['', '', 'a', 'b', '', '', 1, '']]), ['modo' => 'reemplazar', 'confirmar' => '1']);

        $this->assertSame(['Uno'], $quiz->preguntas()->pluck('texto')->all());
    }

    public function test_solo_el_dueno_puede_importar_y_el_invitado_va_al_login(): void
    {
        $quiz = $this->quiz();
        $otro = User::factory()->create();
        $ruta = $this->xlsx([['Uno', '', 'a', 'b', '', '', 1, '']]);

        $this->subir($quiz, $ruta, [], $otro)->assertForbidden();
        $this->actingAs($otro)->get(route('quizzes.importar.create', $quiz))->assertForbidden();
        $this->assertSame(0, $quiz->preguntas()->count());

        auth()->logout();
        $this->get(route('quizzes.importar.create', $quiz))->assertRedirect('/login');
        $this->post(route('quizzes.importar.store', $quiz))->assertRedirect('/login');
        $this->get(route('preguntas.plantilla'))->assertRedirect('/login');
    }

    public function test_rechaza_archivos_que_no_son_xlsx(): void
    {
        $quiz = $this->quiz();
        $ruta = tempnam(sys_get_temp_dir(), 'kt');
        $this->temporales[] = $ruta;
        file_put_contents($ruta, 'esto no es un excel');
        $falso = new UploadedFile($ruta, 'preguntas.xlsx', null, null, true);
        $csv = UploadedFile::fake()->createWithContent('preguntas.csv', "Pregunta;Correcta\nHola;1");
        $grande = UploadedFile::fake()->create('grande.xlsx', 3000);

        $this->actingAs($this->user)->post(route('quizzes.importar.store', $quiz), ['archivo' => $csv, 'modo' => 'agregar'])
            ->assertSessionHasErrors('archivo');
        $this->actingAs($this->user)->post(route('quizzes.importar.store', $quiz), ['archivo' => $grande, 'modo' => 'agregar'])
            ->assertSessionHasErrors('archivo');
        $this->actingAs($this->user)->post(route('quizzes.importar.store', $quiz), ['archivo' => $falso, 'modo' => 'agregar'])
            ->assertSessionHasErrors('archivo');
        $this->assertSame(0, $quiz->preguntas()->count());
    }

    public function test_un_zip_corrupto_con_nombre_xlsx_da_error_claro(): void
    {
        $quiz = $this->quiz();
        $ruta = tempnam(sys_get_temp_dir(), 'kt').'.xlsx';
        $this->temporales[] = $ruta;
        $zip = new \ZipArchive;
        $zip->open($ruta, \ZipArchive::CREATE);
        $zip->addFromString('hola.txt', 'no es un libro');
        $zip->close();

        $this->subir($quiz, $ruta);

        $this->assertSame(0, $quiz->preguntas()->count());
        $this->assertTrue(session()->has('errores_importacion') || session()->has('errors'));
    }

    public function test_pone_limite_de_200_preguntas_y_de_filas(): void
    {
        $quiz = $this->quiz();
        $fila = fn ($i) => ["Pregunta $i", '', 'a', 'b', '', '', 1, ''];

        $this->subir($quiz, $this->xlsx(array_map($fila, range(1, 200))))->assertSessionHas('ok');
        $this->assertSame(200, $quiz->preguntas()->count());

        $otro = $this->quiz();
        $this->subir($otro, $this->xlsx(array_map($fila, range(1, 201))));
        $this->assertSame(0, $otro->preguntas()->count());
        $this->assertStringContainsString('Máximo 200', implode(' ', session('errores_importacion')));

        $tercero = $this->quiz();
        $this->subir($tercero, $this->xlsx(array_map($fila, range(1, 1100))));
        $this->assertSame(0, $tercero->preguntas()->count());
        $this->assertStringContainsString('demasiadas filas', implode(' ', session('errores_importacion')));
    }

    public function test_acepta_encabezados_en_otro_orden_filas_vacias_y_otra_hoja(): void
    {
        $quiz = $this->quiz();
        $ruta = tempnam(sys_get_temp_dir(), 'kt').'.xlsx';
        $this->temporales[] = $ruta;
        $w = new Writer;
        $w->openToFile($ruta);
        $w->getCurrentSheet()->setName('Mis datos'); // sin hoja "Preguntas": se usa la primera
        $w->addRow(Row::fromValues(['respuesta correcta', 'PREGUNTA', 'opcion 2', 'opción 1']));
        $w->addRow(Row::fromValues(['', '', '', '']));
        $w->addRow(Row::fromValues([2, '¿Cuál?', 'Sí', 'No']));
        $w->close();

        $this->subir($quiz, $ruta)->assertSessionHas('ok', '1 pregunta importada.');

        $p = $quiz->preguntas()->with('opciones')->first();
        $this->assertSame(['No', 'Sí'], $p->opciones->pluck('texto')->all());
        $this->assertSame('Sí', $p->opciones->firstWhere('es_correcta', true)->texto);
    }

    public function test_sin_columnas_de_pregunta_y_correcta_avisa(): void
    {
        $quiz = $this->quiz();
        $ruta = tempnam(sys_get_temp_dir(), 'kt').'.xlsx';
        $this->temporales[] = $ruta;
        $w = new Writer;
        $w->openToFile($ruta);
        $w->addRow(Row::fromValues(['Nombre', 'Edad']));
        $w->close();

        $this->subir($quiz, $ruta);

        $this->assertStringContainsString('No encuentro las columnas', implode(' ', session('errores_importacion')));
    }

    public function test_textos_con_html_se_guardan_tal_cual_y_se_escapan_al_mostrar(): void
    {
        $quiz = $this->quiz();
        $this->subir($quiz, $this->xlsx([['<script>alert(1)</script>', '', 'a', 'b', '', '', 1, '']]));

        $this->actingAs($this->user)->get(route('quizzes.edit', $quiz))
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;', false);
    }

    public function test_la_descarga_de_plantilla_es_un_xlsx(): void
    {
        $r = $this->actingAs($this->user)->get(route('preguntas.plantilla'));

        $r->assertOk()->assertDownload('plantilla-preguntas-kuiz.xlsx');
    }

    public function test_la_pantalla_de_importar_y_el_boton_del_editor(): void
    {
        $quiz = $this->quiz();

        $this->actingAs($this->user)->get(route('quizzes.importar.create', $quiz))
            ->assertOk()->assertSee('plantilla-preguntas-kuiz.xlsx');
        $this->actingAs($this->user)->get(route('quizzes.edit', $quiz))
            ->assertSee('Importar de Excel');
    }
}
