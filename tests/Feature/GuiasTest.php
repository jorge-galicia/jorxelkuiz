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
