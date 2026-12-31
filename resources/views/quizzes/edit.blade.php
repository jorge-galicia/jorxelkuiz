@extends('layouts.app', ['titulo' => $quiz->titulo])

@php
    $fondos = ['rojo' => 'bg-red-600', 'azul' => 'bg-blue-600', 'amarillo' => 'bg-yellow-500', 'verde' => 'bg-green-600'];
@endphp

@section('contenido')
    <a href="{{ route('quizzes.index') }}" class="text-sm text-slate-600 hover:underline">← Mis quizzes</a>

    <details class="mb-6 mt-2 rounded-xl bg-white shadow" @if ($errors->hasAny(['titulo', 'tema'])) open @endif>
        <summary class="cursor-pointer px-5 py-4 text-2xl font-bold">{{ $quiz->titulo }}</summary>
        <form method="POST" action="{{ route('quizzes.update', $quiz) }}" class="space-y-4 px-5 pb-5">
            @method('PUT')
            @include('quizzes._campos')
            <button class="w-full rounded-lg bg-kuiz-morado py-3 font-semibold text-white hover:bg-kuiz-morado-oscuro">Guardar datos del quiz</button>
        </form>
    </details>

    @if ($quiz->preguntas->isNotEmpty())
        <form method="POST" action="{{ route('partidas.store', $quiz) }}"
              class="mb-6 flex flex-col gap-3 rounded-xl bg-green-700 p-4 text-white shadow sm:flex-row sm:flex-wrap sm:items-center">
            @csrf
            <span class="flex-1 text-lg font-bold">¿Listos para jugar?</span>
            <label for="modo" class="sr-only">Modo</label>
            <select id="modo" name="modo" class="rounded-lg bg-white px-3 py-3 text-base text-slate-900">
                <option value="individual">Individual</option>
                <option value="equipos">Equipos (un celular por equipo)</option>
            </select>
            <button class="rounded-lg bg-white px-5 py-3 font-bold text-green-800 hover:bg-green-50">Iniciar partida</button>
            <label class="flex items-start gap-2 text-sm sm:basis-full">
                <input type="checkbox" name="dificil" value="1" class="mt-0.5 h-4 w-4 shrink-0">
                <span><b>Modo difícil</b> <span class="text-white/80">(anti copia: cada celular ve las respuestas en otro orden y con otros colores)</span></span>
            </label>
        </form>
    @endif
    @error('juego') <div class="mb-4 rounded-lg bg-red-100 px-4 py-3 text-red-800">{{ $message }}</div> @enderror

    <div class="mb-3 flex items-center justify-between">
        <h2 class="text-xl font-bold">Preguntas ({{ $quiz->preguntas->count() }})</h2>
        <div class="flex gap-2">
            <a href="{{ route('quizzes.importar.create', $quiz) }}" class="rounded-lg bg-white px-4 py-2 font-semibold text-kuiz-morado shadow hover:bg-slate-50">Importar de Excel</a>
            <a href="{{ route('quizzes.preguntas.create', $quiz) }}" class="rounded-lg bg-kuiz-naranja px-4 py-2 font-semibold text-kuiz-tinta hover:bg-kuiz-naranja-oscuro">+ Pregunta</a>
        </div>
    </div>

    @forelse ($quiz->preguntas as $pregunta)
        <div class="mb-3 rounded-xl bg-white p-4 shadow">
            <div class="flex items-start gap-3">
                <span class="mt-0.5 rounded bg-slate-200 px-2 text-sm font-bold">{{ $pregunta->orden }}</span>
                <div class="flex-1">
                    <div class="font-semibold">{{ $pregunta->texto }}</div>
                    <div class="mt-1 text-xs text-slate-500">
                        {{ $pregunta->tipo === 'verdadero_falso' ? 'Verdadero/falso' : 'Opción múltiple' }} · {{ $pregunta->tiempo_seg }} s
                        @if ($pregunta->imagen_url) · Con imagen @endif
                    </div>
                    <ul class="mt-2 grid grid-cols-2 gap-1 text-sm">
                        @foreach ($pregunta->opciones as $opcion)
                            <li class="flex items-center gap-1">
                                <span class="inline-block h-3 w-3 rounded-sm {{ $fondos[$opcion->color] ?? 'bg-slate-400' }}"></span>
                                <span class="{{ $opcion->es_correcta ? 'font-bold text-green-700' : '' }}">{{ $opcion->texto }}{{ $opcion->es_correcta ? ' ✓' : '' }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
            <div class="mt-3 flex flex-wrap gap-2 text-sm">
                <a href="{{ route('preguntas.edit', $pregunta) }}" class="rounded border border-slate-300 px-3 py-1 hover:bg-slate-50">Editar</a>
                @unless ($loop->first)
                    <form method="POST" action="{{ route('preguntas.mover', $pregunta) }}">
                        @csrf <input type="hidden" name="direccion" value="arriba">
                        <button class="rounded border border-slate-300 px-3 py-1 hover:bg-slate-50" aria-label="Subir">↑</button>
                    </form>
                @endunless
                @unless ($loop->last)
                    <form method="POST" action="{{ route('preguntas.mover', $pregunta) }}">
                        @csrf <input type="hidden" name="direccion" value="abajo">
                        <button class="rounded border border-slate-300 px-3 py-1 hover:bg-slate-50" aria-label="Bajar">↓</button>
                    </form>
                @endunless
                <form method="POST" action="{{ route('preguntas.destroy', $pregunta) }}" class="ml-auto"
                      onsubmit="return confirm('¿Borrar esta pregunta?')">
                    @csrf @method('DELETE')
                    <button class="rounded px-3 py-1 text-red-700 hover:bg-red-50">Borrar</button>
                </form>
            </div>
        </div>
    @empty
        <div class="rounded-xl bg-white p-8 text-center text-slate-600 shadow">Este quiz todavía no tiene preguntas.</div>
    @endforelse

    <form method="POST" action="{{ route('quizzes.destroy', $quiz) }}" class="mt-8 text-center"
          onsubmit="return confirm('¿Borrar el quiz completo con todas sus preguntas?')">
        @csrf @method('DELETE')
        <button class="text-sm text-red-700 hover:underline">Borrar quiz</button>
    </form>
@endsection
