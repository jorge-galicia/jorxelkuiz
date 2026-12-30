<?php

namespace App\Http\Controllers;

use App\Models\Jugador;
use App\Models\Partida;
use App\Rules\ApodoPermitido;
use App\Services\JuegoException;
use App\Services\PartidaService;
use App\Support\Temas;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Lado del jugador: sin cuenta, solo apodo. Se identifica con el token que guarda su navegador.
 */
class JugarController extends Controller
{
    private const PINES_EQUIVOCADOS_POR_MINUTO = 30;

    public function __construct(private PartidaService $juego) {}

    public function inicio(): View
    {
        return view('jugar.inicio');
    }

    public function buscar(Request $request): RedirectResponse
    {
        $pin = $request->validate(['pin' => ['required', 'digits:6']], [], ['pin' => 'PIN'])['pin'];

        if (! $this->partidaPorPin($request, $pin)) {
            return back()->withInput()->withErrors(['pin' => 'No hay ninguna partida abierta con ese PIN.']);
        }

        return redirect()->route('jugar.mostrar', $pin);
    }

    public function mostrar(Request $request, string $pin): View|RedirectResponse
    {
        $partida = $this->partidaPorPin($request, $pin);

        if (! $partida) {
            return redirect()->route('jugar.inicio')->withErrors(['pin' => 'Esa partida ya terminó o el PIN no existe.']);
        }

        return view('jugar.partida', [
            'pin' => $pin,
            'modo' => $partida->modo,
            'tema' => $partida->quiz->tema,
            'config' => [
                'pin' => $pin,
                'estadoUrl' => $this->juego->urlEstado($partida),
                'ahora' => $this->juego->ahoraMs(),
                // Solo los avatares del tema: son los que el jugador puede elegir.
                'avatares' => PartidaService::avatares($partida->quiz->tema),
                // Si el jugador no elige: logo de Jorxel con gorro en Navidad, logo de Kuiz en los demás temas.
                'avatarDefecto' => Temas::datos($partida->quiz->tema)['logo'],
                'urls' => [
                    'unirse' => route('jugar.unirse', $pin),
                    'reconectar' => route('jugar.reconectar', $pin),
                    'responder' => route('jugar.responder', $pin),
                    'yo' => route('jugar.yo', $pin),
                ],
            ],
        ]);
    }

    public function unirse(Request $request, string $pin): JsonResponse
    {
        $partida = $this->partidaPorPin($request, $pin) ?? throw new JuegoException('Esa partida ya terminó o el PIN no existe.', 404);

        $datos = $request->validate([
            'apodo' => ['required', 'string', 'max:20', new ApodoPermitido],
            'avatar' => ['required', Rule::in(array_keys(PartidaService::avatares($partida->quiz->tema)))],
        ], [], ['apodo' => $partida->modo === 'equipos' ? 'nombre del equipo' : 'apodo', 'avatar' => 'avatar']);

        $jugador = $this->juego->unir($partida, $datos['apodo'], $datos['avatar']);

        return response()->json([
            'token' => $jugador->token_reconexion,
            'yo' => $this->juego->yo($jugador),
            'ahora' => $this->juego->ahoraMs(),
        ], 201);
    }

    public function reconectar(Request $request, string $pin): JsonResponse
    {
        return $this->responderYo($this->jugador($request, $pin));
    }

    public function yo(Request $request, string $pin): JsonResponse
    {
        return $this->responderYo($this->jugador($request, $pin));
    }

    public function responder(Request $request, string $pin): JsonResponse
    {
        $jugador = $this->jugador($request, $pin);

        $datos = $request->validate([
            'n' => ['required', 'integer', 'min:1'],
            'color' => ['required', Rule::in(PartidaService::COLORES)],
        ]);

        $this->juego->responder($jugador, (int) $datos['n'], $datos['color']);

        return response()->json(['ok' => true, 'ahora' => $this->juego->ahoraMs()]);
    }

    /**
     * Busca la partida y frena a quien adivina PINs. Solo cuentan los PIN equivocados:
     * quien entra con el PIN correcto no toca el contador, así 60 celulares en la misma IP
     * no compiten por él (con la base de datos causaba deadlocks y con archivos, bloqueos en Windows).
     */
    private function partidaPorPin(Request $request, string $pin): ?Partida
    {
        $clave = 'pin-equivocado:'.$request->ip();

        if (RateLimiter::tooManyAttempts($clave, self::PINES_EQUIVOCADOS_POR_MINUTO)) {
            throw new ThrottleRequestsException('Demasiados PIN equivocados. Espera un minuto e intenta de nuevo.');
        }

        $partida = $this->juego->activaPorPin($pin);

        if (! $partida) {
            RateLimiter::hit($clave, 60);
        }

        return $partida;
    }

    private function responderYo(Jugador $jugador): JsonResponse
    {
        return response()->json(['yo' => $this->juego->yo($jugador), 'ahora' => $this->juego->ahoraMs()]);
    }

    private function jugador(Request $request, string $pin): Jugador
    {
        $token = (string) $request->header('X-Kuiz-Token');

        $jugador = strlen($token) === 64
            ? Jugador::where('token_reconexion', $token)->whereHas('partida', fn ($q) => $q->where('pin', $pin))->first()
            : null;

        return $jugador ?? throw new JuegoException('Tu sesión ya no es válida. Vuelve a entrar.', 401);
    }
}
