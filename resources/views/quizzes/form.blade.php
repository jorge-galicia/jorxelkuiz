@extends('layouts.app', ['titulo' => 'Nuevo quiz'])

@section('contenido')
    <a href="{{ route('quizzes.index') }}" class="text-sm text-slate-600 hover:underline">← Mis quizzes</a>
    <h1 class="mb-4 mt-2 text-2xl font-bold">Nuevo quiz</h1>

    <form method="POST" action="{{ route('quizzes.store') }}" class="space-y-4 rounded-xl bg-white p-5 shadow">
        @include('quizzes._campos')
        <button class="w-full rounded-lg bg-kuiz-morado py-3 font-semibold text-white hover:bg-kuiz-morado-oscuro">Crear quiz</button>
    </form>
@endsection
