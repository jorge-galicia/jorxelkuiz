@extends('layouts.app', ['titulo' => $pregunta->exists ? 'Editar pregunta' : 'Nueva pregunta'])

@php
    $colores = \App\Http\Requests\PreguntaRequest::COLORES;
    $estilos = [
        'rojo' => 'bg-red-600', 'azul' => 'bg-blue-600', 'amarillo' => 'bg-yellow-500', 'verde' => 'bg-green-600',
    ];

    // Textos y respuesta correcta guardados, acomodados por posición de color.
    $textos = ['', '', '', ''];
    $correcta = 0;
    if ($pregunta->exists) {
        if ($pregunta->tipo === 'verdadero_falso') {
            $correcta = $pregunta->opciones->firstWhere('texto', 'Falso')?->es_correcta ? 1 : 0;
        } else {
            foreach ($pregunta->opciones as $opcion) {
                $i = array_search($opcion->color, $colores, true);
                if ($i !== false) {
                    $textos[$i] = $opcion->texto;
                    if ($opcion->es_correcta) $correcta = $i;
                }
            }
        }
    }
    $textos = old('opciones', $textos);
    $correcta = (int) old('correcta', $correcta);
    $tipo = old('tipo', $pregunta->tipo);
@endphp

@section('contenido')
    <a href="{{ route('quizzes.edit', $quiz) }}" class="text-sm text-slate-600 hover:underline">← {{ $quiz->titulo }}</a>
    <h1 class="mb-4 mt-2 text-2xl font-bold">{{ $pregunta->exists ? 'Editar pregunta' : 'Nueva pregunta' }}</h1>

    <form method="POST" enctype="multipart/form-data"
          action="{{ $pregunta->exists ? route('preguntas.update', $pregunta) : route('quizzes.preguntas.store', $quiz) }}"
          x-data="{ tipo: @js($tipo), correcta: {{ $correcta }} }"
          class="space-y-5 rounded-xl bg-white p-5 shadow">
        @csrf
        @if ($pregunta->exists) @method('PUT') @endif

        <div>
            <label for="texto" class="mb-1 block text-sm font-medium">Pregunta</label>
            <textarea id="texto" name="texto" rows="2" required maxlength="300"
                      class="w-full rounded-lg border border-slate-300 px-3 py-3 text-base focus:border-kuiz-morado focus:outline-none">{{ old('texto', $pregunta->texto) }}</textarea>
            @error('texto') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
        </div>

        <div class="grid grid-cols-2 gap-3">
            <div>
                <label for="tipo" class="mb-1 block text-sm font-medium">Tipo</label>
                <select id="tipo" name="tipo" x-model="tipo" @change="correcta = 0"
                        class="w-full rounded-lg border border-slate-300 px-3 py-3 text-base">
                    <option value="opcion_multiple">Opción múltiple</option>
                    <option value="verdadero_falso">Verdadero/falso</option>
                </select>
            </div>
            <div>
                <label for="tiempo_seg" class="mb-1 block text-sm font-medium">Tiempo</label>
                <select id="tiempo_seg" name="tiempo_seg" class="w-full rounded-lg border border-slate-300 px-3 py-3 text-base">
                    @foreach ($tiempos as $t)
                        <option value="{{ $t }}" @selected((int) old('tiempo_seg', $pregunta->tiempo_seg) === $t)>{{ $t }} segundos</option>
                    @endforeach
                </select>
            </div>
        </div>

        <fieldset>
            <legend class="mb-2 text-sm font-medium">Opciones <span class="font-normal text-slate-500">(toca el círculo de la correcta)</span></legend>

            <input type="hidden" name="correcta" :value="correcta">

            {{-- Opción múltiple: hasta 4, mínimo 2 --}}
            <div x-show="tipo === 'opcion_multiple'" class="space-y-2">
                @foreach ($colores as $i => $color)
                    <div class="flex items-center gap-2 rounded-lg p-2 {{ $estilos[$color] }}">
                        <button type="button" @click="correcta = {{ $i }}"
                                class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full border-2 border-white"
                                :class="correcta === {{ $i }} ? 'bg-white text-green-700' : 'text-transparent'"
                                aria-label="Marcar opción {{ $i + 1 }} como correcta">✓</button>
                        <input name="opciones[{{ $i }}]" value="{{ $textos[$i] ?? '' }}" maxlength="150"
                               placeholder="Opción {{ $i + 1 }}{{ $i >= 2 ? ' (opcional)' : '' }}"
                               :disabled="tipo !== 'opcion_multiple'"
                               class="w-full rounded-md border-0 bg-white px-3 py-2 text-base text-slate-900">
                    </div>
                @endforeach
            </div>

            {{-- Verdadero/falso --}}
            <div x-show="tipo === 'verdadero_falso'" x-cloak class="grid grid-cols-2 gap-2">
                <button type="button" @click="correcta = 0"
                        class="rounded-lg bg-blue-600 py-4 font-bold text-white"
                        :class="correcta === 0 ? 'ring-4 ring-green-500' : 'opacity-60'">Verdadero</button>
                <button type="button" @click="correcta = 1"
                        class="rounded-lg bg-red-600 py-4 font-bold text-white"
                        :class="correcta === 1 ? 'ring-4 ring-green-500' : 'opacity-60'">Falso</button>
            </div>

            @error('opciones') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            @error('opciones.*') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            @error('correcta') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
        </fieldset>

        <div>
            <label for="imagen" class="mb-1 block text-sm font-medium">Imagen <span class="font-normal text-slate-500">(opcional, máx. 2 MB)</span></label>
            @if ($pregunta->imagen_url)
                <img src="{{ Storage::disk('public')->url($pregunta->imagen_url) }}" alt="" class="mb-2 max-h-40 rounded-lg">
                <label class="mb-2 flex items-center gap-2 text-sm">
                    <input type="checkbox" name="quitar_imagen" value="1" class="h-4 w-4"> Quitar imagen
                </label>
            @endif
            <input id="imagen" name="imagen" type="file" accept="image/*" class="w-full text-sm">
            @error('imagen') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
        </div>

        <div class="flex flex-col gap-2 sm:flex-row">
            <button class="flex-1 rounded-lg bg-kuiz-morado py-3 font-semibold text-white hover:bg-kuiz-morado-oscuro">Guardar</button>
            @unless ($pregunta->exists)
                <button name="otra" value="1" class="flex-1 rounded-lg border-2 border-kuiz-morado py-3 font-semibold text-kuiz-morado hover:bg-purple-50">Guardar y agregar otra</button>
            @endunless
        </div>
    </form>
@endsection
