<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Guias;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuiasTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_manual_exige_sesion(): void
    {
        $this->get('/guia')->assertRedirect(route('login'));
    }

    public function test_el_anfitrion_ve_el_manual_con_capturas_y_pdf(): void
    {
        $this->actingAs(User::factory()->make())
            ->get('/guia')
            ->assertOk()
            ->assertSee('Manual del anfitrión')
            ->assertSee(asset('guias/manual-anfitrion.pdf'))
            ->assertSee(asset('guias/guia-rapida.pdf'))
            ->assertSee(asset('guias/img/login.webp'))
            ->assertDontSee('../../public/guias', false);
    }

    public function test_la_barra_del_anfitrion_tiene_el_enlace_a_la_guia(): void
    {
        $this->actingAs(User::factory()->create())->get('/quizzes')->assertSee(route('guia'));
    }

    public function test_el_jugador_tiene_el_boton_de_la_guia_rapida(): void
    {
        $this->get('/j')
            ->assertOk()
            ->assertSee('¿Cómo se juega?')
            ->assertSee(asset('guias/guia-rapida.html'))
            ->assertSee(asset('guias/guia-rapida.pdf'));
    }

    /** "Conoce nuestros otros productos": los dos enlaces salen al final del juego (TV y celular) y de las guías, en pestaña nueva y sin dar acceso a window.opener. */
    public function test_los_enlaces_a_otros_productos_abren_en_pestana_nueva(): void
    {
        $anfitrion = User::factory()->create();
        $quiz = $anfitrion->quizzes()->create(['titulo' => 'Q', 'tema' => 'normal']);
        $pregunta = $quiz->preguntas()->create(['orden' => 1, 'texto' => '¿?', 'tipo' => 'verdadero_falso', 'tiempo_seg' => 10]);
        $pregunta->opciones()->create(['texto' => 'Verdadero', 'color' => 'azul', 'es_correcta' => true]);
        config(['kuiz.ruta_estado' => storage_path('framework/testing/kuiz-productos')]);
        $this->actingAs($anfitrion)->post("/quizzes/{$quiz->id}/partidas", ['modo' => 'individual']);
        $partida = \App\Models\Partida::sole();

        $paginas = [
            'TV' => $this->actingAs($anfitrion)->get("/partidas/{$partida->id}")->getContent(),
            'celular' => $this->get("/j/{$partida->pin}")->getContent(),
            'manual' => $this->actingAs($anfitrion)->get('/guia')->getContent(),
            'guía de jugadores (HTML)' => file_get_contents(public_path('guias/guia-rapida.html')),
        ];

        foreach ($paginas as $donde => $html) {
            $this->assertStringContainsString('Conoce nuestros otros productos', $html, $donde);
            foreach (['productos/invitaciones.png', 'productos/qsmart.svg'] as $logo) {
                $this->assertStringContainsString('marca/'.$logo, $html, "$donde: falta el logo $logo");
                $this->assertFileExists(public_path('marca/'.$logo));
            }
            foreach (['https://jorxel.com/invitaciones', 'https://jorxel.com/qsmart'] as $url) {
                $this->assertMatchesRegularExpression('#<a href="'.preg_quote($url, '#').'"[^>]*target="_blank"[^>]*rel="noopener noreferrer"#', $html, "$donde: $url");
            }
        }

        \Illuminate\Support\Facades\File::deleteDirectory(config('kuiz.ruta_estado'));
    }

    public function test_existen_los_pdf_y_todas_las_capturas_que_usan_las_guias(): void
    {
        foreach (Guias::DOCUMENTOS as $doc => $datos) {
            $this->assertFileExists(public_path("guias/$doc.pdf"));
            $this->assertStringStartsWith('%PDF', file_get_contents(public_path("guias/$doc.pdf"), length: 4));

            preg_match_all('#\.\./\.\./public/(guias/img/[^)\s]+)#', file_get_contents(base_path($datos['archivo'])), $m);
            $this->assertNotEmpty($m[1], "$doc no tiene capturas");
            foreach ($m[1] as $imagen) {
                $this->assertFileExists(public_path($imagen), "$doc usa $imagen");
            }
        }
    }

    /** Si falla: cambió una guía y falta correr `npm run guias` (capturas, HTML y PDF). */
    public function test_los_html_publicados_estan_al_dia_con_el_markdown(): void
    {
        foreach (array_keys(Guias::DOCUMENTOS) as $doc) {
            $esperado = view('guias.documento', [
                'titulo' => Guias::titulo($doc),
                'contenido' => Guias::html($doc, 'img/'),
                'logo' => '../marca/kuiz-login.svg',
                'enLinea' => false,
            ])->render();

            $this->assertSame($esperado, file_get_contents(public_path("guias/$doc.html")), "public/guias/$doc.html está viejo: corre npm run guias");
        }
    }
}
