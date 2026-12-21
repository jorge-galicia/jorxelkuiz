<?php

namespace App\Http\Controllers;

use App\Models\Quiz;
use App\Support\Temas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class QuizController extends Controller
{
    public function index(Request $request): View
    {
        $quizzes = $request->user()->quizzes()->withCount('preguntas')->latest()->get();

        return view('quizzes.index', compact('quizzes'));
    }

    public function create(): View
    {
        return view('quizzes.form', ['quiz' => new Quiz(['tema' => 'navidad', 'orden_aleatorio' => true]), 'temas' => Temas::nombres()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $quiz = $request->user()->quizzes()->create($this->validar($request));

        return redirect()->route('quizzes.edit', $quiz)->with('ok', 'Quiz creado. Agrega tu primera pregunta.');
    }

    public function edit(Quiz $quiz): View
    {
        Gate::authorize('update', $quiz);

        $quiz->load('preguntas.opciones');

        return view('quizzes.edit', ['quiz' => $quiz, 'temas' => Temas::nombres()]);
    }

    public function update(Request $request, Quiz $quiz): RedirectResponse
    {
        Gate::authorize('update', $quiz);

        $quiz->update($this->validar($request));

        return redirect()->route('quizzes.edit', $quiz)->with('ok', 'Quiz guardado.');
    }

    public function destroy(Quiz $quiz): RedirectResponse
    {
        Gate::authorize('delete', $quiz);

        $quiz->delete();

        return redirect()->route('quizzes.index')->with('ok', 'Quiz borrado.');
    }

    private function validar(Request $request): array
    {
        $datos = $request->validate([
            'titulo' => ['required', 'string', 'max:150'],
            'tema' => ['required', Rule::in(array_keys(Temas::TEMAS))],
        ], [], ['titulo' => 'título', 'tema' => 'tema']);

        $datos['publico'] = $request->boolean('publico');
        $datos['orden_aleatorio'] = $request->boolean('orden_aleatorio');

        return $datos;
    }
}
