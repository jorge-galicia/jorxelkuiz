@csrf
<div>
    <label for="titulo" class="mb-1 block text-sm font-medium">Título</label>
    <input id="titulo" name="titulo" value="{{ old('titulo', $quiz->titulo) }}" required maxlength="150"
           class="w-full rounded-lg border border-slate-300 px-3 py-3 text-base focus:border-kuiz-morado focus:outline-none">
    @error('titulo') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
</div>
<div>
    <label for="tema" class="mb-1 block text-sm font-medium">Tema</label>
    <select id="tema" name="tema" class="w-full rounded-lg border border-slate-300 px-3 py-3 text-base">
        @foreach ($temas as $valor => $nombre)
            <option value="{{ $valor }}" @selected(old('tema', $quiz->tema) === $valor)>{{ $nombre }}</option>
        @endforeach
    </select>
    @error('tema') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
</div>
<label class="flex items-center gap-2 text-sm">
    <input type="checkbox" name="publico" value="1" class="h-4 w-4" @checked(old('publico', $quiz->publico))>
    Público (otros anfitriones pueden usarlo)
</label>
