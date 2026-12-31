<?php

namespace App\Http\Controllers;

use App\Models\Quiz;
use App\Services\ImportadorPreguntas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Illuminate\View\View;

class ImportarPreguntasController extends Controller
{
    /** Errores que se muestran en pantalla; el resto se resume. */
    private const ERRORES_VISIBLES = 30;

    public function create(Quiz $quiz): View
    {
        Gate::authorize('update', $quiz);

        return view('preguntas.importar', ['quiz' => $quiz, 'max' => ImportadorPreguntas::MAX_PREGUNTAS]);
    }

    public function plantilla(ImportadorPreguntas $importador): BinaryFileResponse
    {
        return response()
            ->download($importador->plantilla(), 'plantilla-preguntas-kuiz.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend();
    }

    public function store(Request $request, Quiz $quiz, ImportadorPreguntas $importador): RedirectResponse
    {
        Gate::authorize('update', $quiz);

        $datos = $request->validate([
            'archivo' => ['required', 'file', 'mimes:xlsx', 'max:2048'],
            'modo' => ['required', 'in:agregar,reemplazar'],
            'confirmar' => ['exclude_unless:modo,reemplazar', 'accepted'],
        ], [
            'archivo.required' => 'Elige el archivo .xlsx.',
            'archivo.mimes' => 'El archivo debe ser un libro de Excel (.xlsx).',
            'archivo.max' => 'El archivo pesa más de 2 MB.',
            'confirmar.required_if' => 'Marca la casilla para confirmar que se borrarán las preguntas actuales.',
            'confirmar.accepted' => 'Marca la casilla para confirmar que se borrarán las preguntas actuales.',
        ], ['archivo' => 'archivo']);

        $resultado = $importador->leer($request->file('archivo')->getRealPath());

        if ($resultado['errores'] !== []) {
            $errores = $resultado['errores'];
            $de = count($errores);
            if ($de > self::ERRORES_VISIBLES) {
                $errores = [...array_slice($errores, 0, self::ERRORES_VISIBLES), '… y '.($de - self::ERRORES_VISIBLES).' errores más.'];
            }

            return redirect()->route('quizzes.importar.create', $quiz)->with('errores_importacion', $errores);
        }

        $total = $importador->guardar($quiz, $resultado['preguntas'], $datos['modo'] === 'reemplazar');

        return redirect()->route('quizzes.edit', $quiz)
            ->with('ok', $total === 1 ? '1 pregunta importada.' : "$total preguntas importadas.");
    }
}
