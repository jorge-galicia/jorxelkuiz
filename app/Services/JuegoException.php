<?php

namespace App\Services;

use Illuminate\Http\Request;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Error esperado del juego (pregunta cerrada, apodo ocupado...). El mensaje se muestra al usuario.
 */
class JuegoException extends RuntimeException
{
    public function __construct(string $mensaje, public readonly int $status = 422)
    {
        parent::__construct($mensaje);
    }

    public function render(Request $request): Response
    {
        if ($request->expectsJson()) {
            return response()->json(['mensaje' => $this->getMessage()], $this->status);
        }

        return back()->withErrors(['juego' => $this->getMessage()]);
    }
}
