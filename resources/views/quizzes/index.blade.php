@extends('layouts.app', ['titulo' => 'Mis quizzes'])

@section('contenido')
    <div class="mb-4 flex items-center justify-between">
        <h1 class="text-2xl font-bold">Mis quizzes</h1>
        <a href="{{ route('quizzes.create') }}" class="rounded-lg bg-kuiz-naranja px-4 py-2 font-semibold text-kuiz-tinta hover:bg-kuiz-naranja-oscuro">+ Nuevo</a>
    </div>

    @forelse ($quizzes as $quiz)
        <a href="{{ route('quizzes.edit', $quiz) }}" class="mb-3 block rounded-xl bg-white p-4 shadow hover:ring-2 hover:ring-kuiz-naranja">
            <div class="font-semibold">{{ $quiz->titulo }}</div>
            <div class="text-sm text-slate-600">
                {{ $quiz->preguntas_count }} {{ $quiz->preguntas_count === 1 ? 'pregunta' : 'preguntas' }}
                · Tema {{ \App\Http\Controllers\QuizController::TEMAS[$quiz->tema] ?? $quiz->tema }}
            </div>
        </a>
    @empty
        <div class="rounded-xl bg-white p-8 text-center text-slate-600 shadow">
            Todavía no tienes quizzes. Crea el primero.
        </div>
    @endforelse
@endsection
