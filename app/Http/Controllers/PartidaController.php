<?php

namespace App\Http\Controllers;

use App\Models\Partida;
use App\Models\Quiz;
use App\Services\PartidaService;
use App\Support\Temas;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Pantalla grande y controles del anfitrión.
 */
class PartidaController extends Controller
{
    public function __construct(private PartidaService $juego) {}

    public function store(Request $request, Quiz $quiz): RedirectResponse
    {
        Gate::authorize('update', $quiz);

        $modo = $request->validate(['modo' => ['required', Rule::in(['individual', 'equipos'])]])['modo'];

        return redirect()->route('partidas.show', $this->juego->crear($quiz, $modo, $request->boolean('dificil')));
    }

    public function show(Partida $partida): View
    {
        Gate::authorize('update', $partida->quiz);

        $unirse = url('/j');

        return view('partidas.show', [
            'partida' => $partida,
            'tema' => $partida->quiz->tema,
            'unirseCorta' => preg_replace('#^https?://#', '', $unirse),
            'config' => [
                'pin' => $partida->pin,
                'tema' => $partida->quiz->tema,
                'botonEfecto' => Temas::datos($partida->quiz->tema)['boton'],
                'marca' => ['icono' => asset('marca/kuiz-icono.svg')],
                'estado' => $this->juego->estado($partida),
                'estadoUrl' => $this->juego->urlEstado($partida),
                'unirseUrl' => route('jugar.mostrar', $partida->pin),
                'avanzarUrl' => route('partidas.avanzar', $partida),
                'terminarUrl' => route('partidas.terminar', $partida),
                'ahora' => $this->juego->ahoraMs(),
                'avatares' => PartidaService::avatares(),
            ],
        ]);
    }

    public function avanzar(Request $request, Partida $partida): JsonResponse
    {
        Gate::authorize('update', $partida->quiz);

        $datos = $request->validate([
            'desde' => ['required', Rule::in(['espera', 'pregunta', 'resultado', 'ranking'])],
            'saltar_ranking' => ['nullable', 'boolean'],
        ]);

        return $this->responderEstado($this->juego->avanzar($partida, $datos['desde'], $request->boolean('saltar_ranking')));
    }

    public function terminar(Partida $partida): JsonResponse
    {
        Gate::authorize('update', $partida->quiz);

        return $this->responderEstado($this->juego->terminar($partida));
    }

    private function responderEstado(Partida $partida): JsonResponse
    {
        return response()->json(['estado' => $this->juego->estado($partida), 'ahora' => $this->juego->ahoraMs()]);
    }
}
