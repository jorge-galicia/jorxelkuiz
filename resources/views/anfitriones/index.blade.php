@extends('layouts.app', ['titulo' => 'Anfitriones'])

@section('contenido')
    <div class="mb-4 flex items-center justify-between">
        <h1 class="text-2xl font-bold">Anfitriones</h1>
        <a href="{{ route('anfitriones.create') }}" class="rounded-lg bg-kuiz-naranja px-4 py-2 font-semibold text-kuiz-tinta hover:bg-kuiz-naranja-oscuro">+ Nuevo</a>
    </div>

    @foreach ($anfitriones as $anfitrion)
        <div class="mb-3 rounded-xl bg-white p-4 shadow">
            <div class="font-semibold">
                {{ $anfitrion->name }}
                @if ($anfitrion->esSuperAdmin())
                    <span class="ml-1 rounded bg-kuiz-morado px-2 py-0.5 text-xs font-semibold text-white">Super admin</span>
                @endif
            </div>
            <div class="text-sm text-slate-600">
                {{ $anfitrion->username }} · {{ $anfitrion->email }}
                · {{ $anfitrion->quizzes_count }} {{ $anfitrion->quizzes_count === 1 ? 'quiz' : 'quizzes' }}
            </div>
        </div>
    @endforeach
@endsection