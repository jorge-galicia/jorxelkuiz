@extends('layouts.app', ['titulo' => 'Importar preguntas'])
@section('contenido')
    <a href="{{ route('quizzes.edit', $quiz) }}" class="text-sm text-slate-600 hover:underline">← {{ $quiz->titulo }}</a>
    <h1 class="mb-4 mt-2 text-2xl font-bold">Importar preguntas de Excel</h1>

    @if (session('errores_importacion'))
        <div class="mb-4 rounded-lg bg-red-100 px-4 py-3 text-red-800" role="alert">
            <p class="font-semibold">No se importó nada. Corrige estas filas y vuelve a subir el archivo:</p>
            <ul class="mt-2 list-disc space-y-1 pl-5 text-sm">
                @foreach (session('errores_importacion') as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <ol class="mb-5 list-decimal space-y-1 rounded-xl bg-white p-5 pl-9 shadow">
        <li>
            Descarga la plantilla:
            <a href="{{ route('preguntas.plantilla') }}" class="font-semibold text-kuiz-morado underline">plantilla-preguntas-kuiz.xlsx</a>.
        </li>
        <li>Llena la hoja <b>Preguntas</b>, una pregunta por fila. La hoja <b>Ejemplo</b> te muestra cómo.</li>
        <li>Guarda el archivo y súbelo aquí. Hasta {{ $max }} preguntas y 2 MB.</li>
    </ol>

    <form method="POST" action="{{ route('quizzes.importar.store', $quiz) }}" enctype="multipart/form-data"
          class="space-y-4 rounded-xl bg-white p-5 shadow">
        @csrf
        <div>
            <label for="archivo" class="mb-1 block font-semibold">Archivo de Excel (.xlsx)</label>
            <input id="archivo" type="file" name="archivo" required
                   accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
                   class="block w-full rounded-lg border border-slate-300 p-2 text-base">
            @error('archivo') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
        </div>

        <fieldset>
            <legend class="mb-1 font-semibold">¿Qué hacer con las preguntas que ya tiene el quiz?</legend>
            <label class="flex items-center gap-2 py-1">
                <input type="radio" name="modo" value="agregar" @checked(old('modo', 'agregar') === 'agregar')>
                Agregar al final ({{ $quiz->preguntas()->count() }} actuales)
            </label>
            <label class="flex items-center gap-2 py-1">
                <input type="radio" name="modo" value="reemplazar" @checked(old('modo') === 'reemplazar')>
                Reemplazarlas por las del archivo
            </label>
            <label class="ml-6 flex items-start gap-2 py-1 text-sm text-red-800">
                <input type="checkbox" name="confirmar" value="1" class="mt-0.5">
                Confirmo que al reemplazar se borran las preguntas actuales (y sus imágenes).
            </label>
            @error('modo') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            @error('confirmar') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
        </fieldset>

        <button class="w-full rounded-lg bg-kuiz-morado py-3 font-semibold text-white hover:bg-kuiz-morado-oscuro">Importar preguntas</button>
    </form>
@endsection
