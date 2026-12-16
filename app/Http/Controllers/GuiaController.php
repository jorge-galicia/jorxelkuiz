<?php

namespace App\Http\Controllers;

use App\Support\Guias;
use Illuminate\View\View;

class GuiaController extends Controller
{
    /** Manual del anfitrión dentro de la app, con botón para descargar el PDF. */
    public function show(): View
    {
        return view('guias.documento', [
            'titulo' => Guias::titulo('manual-anfitrion'),
            'contenido' => Guias::html('manual-anfitrion', asset('guias/img').'/'),
            'logo' => asset('marca/kuiz-login.svg'),
            'enLinea' => true,
            'pdf' => asset('guias/manual-anfitrion.pdf'),
            'pdfJugadores' => asset('guias/guia-rapida.pdf'),
            'volver' => route('quizzes.index'),
        ]);
    }
}