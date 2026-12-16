@extends('layouts.app', ['titulo' => 'Entrar'])

@section('contenido')
    <div class="mx-auto mt-10 max-w-sm">
        <h1 class="mb-1"><img src="{{ asset('marca/kuiz.svg') }}" alt="JorxelKuiz" class="mx-auto w-48"></h1>
        <p class="mb-6 text-center text-slate-600">Entrada del anfitrión</p>

        <form method="POST" action="{{ url('/login') }}" class="space-y-4 rounded-xl bg-white p-6 shadow">
            @csrf
            <div>
                <label for="login" class="mb-1 block text-sm font-medium">Usuario o correo</label>
                <input id="login" name="login" value="{{ old('login') }}" required autofocus autocomplete="username"
                       class="w-full rounded-lg border border-slate-300 px-3 py-3 text-base focus:border-red-600 focus:outline-none">
                @error('login') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="password" class="mb-1 block text-sm font-medium">Contraseña</label>
                <input id="password" name="password" type="password" required autocomplete="current-password"
                       class="w-full rounded-lg border border-slate-300 px-3 py-3 text-base focus:border-red-600 focus:outline-none">
                @error('password') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            </div>
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="recordar" value="1" class="h-4 w-4"> Recordarme
            </label>
            <button class="w-full rounded-lg bg-red-700 py-3 font-semibold text-white hover:bg-red-800">Entrar</button>
        </form>
    </div>
@endsection
