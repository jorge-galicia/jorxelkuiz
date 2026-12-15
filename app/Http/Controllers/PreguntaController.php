<?php

namespace App\Http\Controllers;

use App\Http\Requests\PreguntaRequest;
use App\Models\Pregunta;
use App\Models\Quiz;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class PreguntaController extends Controller
{
    public function create(Quiz $quiz): View
    {
        Gate::authorize('update', $quiz);

        $pregunta = new Pregunta(['tipo' => 'opcion_multiple', 'tiempo_seg' => 20]);

        return view('preguntas.form', ['quiz' => $quiz, 'pregunta' => $pregunta, 'tiempos' => PreguntaRequest::TIEMPOS]);
    }

    public function store(PreguntaRequest $request, Quiz $quiz): RedirectResponse
    {
        Gate::authorize('update', $quiz);

        DB::transaction(function () use ($request, $quiz) {
            $pregunta = $quiz->preguntas()->create([
                ...$request->safe()->only(['texto', 'tipo', 'tiempo_seg']),
                'orden' => ($quiz->preguntas()->max('orden') ?? 0) + 1,
                'imagen_url' => $request->file('imagen')?->store('preguntas', 'public'),
            ]);
            $pregunta->opciones()->createMany($request->opciones());
        });

        $destino = $request->boolean('otra')
            ? redirect()->route('quizzes.preguntas.create', $quiz)
            : redirect()->route('quizzes.edit', $quiz);

        return $destino->with('ok', 'Pregunta agregada.');
    }

    public function edit(Pregunta $pregunta): View
    {
        Gate::authorize('update', $pregunta->quiz);

        $pregunta->load('opciones');

        return view('preguntas.form', ['quiz' => $pregunta->quiz, 'pregunta' => $pregunta, 'tiempos' => PreguntaRequest::TIEMPOS]);
    }

    public function update(PreguntaRequest $request, Pregunta $pregunta): RedirectResponse
    {
        Gate::authorize('update', $pregunta->quiz);

        DB::transaction(function () use ($request, $pregunta) {
            $datos = $request->safe()->only(['texto', 'tipo', 'tiempo_seg']);

            if ($request->hasFile('imagen') || $request->boolean('quitar_imagen')) {
                $this->borrarImagen($pregunta);
                $datos['imagen_url'] = $request->file('imagen')?->store('preguntas', 'public');
            }

            $pregunta->update($datos);

            // Se actualizan en su lugar para conservar los id que ya tengan respuestas.
            $existentes = $pregunta->opciones()->orderBy('id')->get();
            foreach ($request->opciones() as $i => $opcion) {
                isset($existentes[$i]) ? $existentes[$i]->update($opcion) : $pregunta->opciones()->create($opcion);
            }
            $existentes->slice(count($request->opciones()))->each->delete();
        });

        return redirect()->route('quizzes.edit', $pregunta->quiz_id)->with('ok', 'Pregunta guardada.');
    }

    public function destroy(Pregunta $pregunta): RedirectResponse
    {
        $quiz = $pregunta->quiz;
        Gate::authorize('update', $quiz);

        DB::transaction(function () use ($pregunta, $quiz) {
            $this->borrarImagen($pregunta);
            $pregunta->delete();
            $this->renumerar($quiz);
        });

        return redirect()->route('quizzes.edit', $quiz)->with('ok', 'Pregunta borrada.');
    }

    /**
     * Sube o baja una pregunta un lugar.
     */
    public function mover(Request $request, Pregunta $pregunta): RedirectResponse
    {
        $quiz = $pregunta->quiz;
        Gate::authorize('update', $quiz);

        $direccion = $request->validate(['direccion' => ['required', 'in:arriba,abajo']])['direccion'];

        DB::transaction(function () use ($quiz, $pregunta, $direccion) {
            $ids = $quiz->preguntas()->pluck('id')->all();
            $i = array_search($pregunta->id, $ids, true);
            $j = $direccion === 'arriba' ? $i - 1 : $i + 1;

            if ($j >= 0 && $j < count($ids)) {
                [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
                $this->renumerar($quiz, $ids);
            }
        });

        return redirect()->route('quizzes.edit', $quiz);
    }

    private function renumerar(Quiz $quiz, ?array $ids = null): void
    {
        foreach ($ids ?? $quiz->preguntas()->pluck('id')->all() as $n => $id) {
            Pregunta::whereKey($id)->update(['orden' => $n + 1]);
        }
    }

    private function borrarImagen(Pregunta $pregunta): void
    {
        if ($pregunta->imagen_url) {
            Storage::disk('public')->delete($pregunta->imagen_url);
        }
    }
}
