@extends('layouts.app', ['titulo' => 'Nuevo anfitrión'])

@section('contenido')
    <a href="{{ route('anfitriones.index') }}" class="text-sm text-slate-600 hover:underline">← Anfitriones</a>
    <h1 class="mb-4 mt-2 text-2xl font-bold">Nuevo anfitrión</h1>

    <form method="POST" action="{{ route('anfitriones.store') }}" class="space-y-4 rounded-xl bg-white p-5 shadow">
        @csrf
        @foreach ([
            ['name', 'Nombre', 'text', 'name'],
            ['username', 'Usuario', 'text', 'off'],
            ['email', 'Correo', 'email', 'off'],
        ] as [$campo, $etiqueta, $tipo, $auto])
            <div>
                <label for="{{ $campo }}" class="mb-1 block text-sm font-medium">{{ $etiqueta }}</label>
                <input id="{{ $campo }}" name="{{ $campo }}" type="{{ $tipo }}" value="{{ old($campo) }}" required autocomplete="{{ $auto }}"
                       class="w-full rounded-lg border border-slate-300 px-3 py-3 text-base focus:border-kuiz-morado focus:outline-none">
                @error($campo) <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            </div>
        @endforeach
        <div>
            <label for="password" class="mb-1 block text-sm font-medium">Contraseña (mínimo 10 caracteres)</label>
            <input id="password" name="password" type="password" required autocomplete="new-password"
                   class="w-full rounded-lg border border-slate-300 px-3 py-3 text-base focus:border-kuiz-morado focus:outline-none">
            @error('password') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="password_confirmation" class="mb-1 block text-sm font-medium">Repite la contraseña</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password"
                   class="w-full rounded-lg border border-slate-300 px-3 py-3 text-base focus:border-kuiz-morado focus:outline-none">
        </div>
        <button class="w-full rounded-lg bg-kuiz-morado py-3 font-semibold text-white hover:bg-kuiz-morado-oscuro">Crear anfitrión</button>
    </form>
@endsection