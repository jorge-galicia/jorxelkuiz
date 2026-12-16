@extends('layouts.app', ['titulo' => 'Entrar'])

@section('contenido')
    <div class="mx-auto mt-2 max-w-xs">
        <h1 class="mb-1"><img src="{{ asset('marca/kuiz-login.svg') }}" alt="JorxelKuiz" class="mx-auto w-56"></h1>
        <p class="mb-3 text-center text-slate-600">Entrada del anfitrión</p>

        <form method="POST" action="{{ url('/login') }}" class="space-y-3 rounded-xl bg-white p-4 shadow">
            @csrf
            <div>
                <label for="login" class="mb-1 block text-sm font-medium">Usuario o correo</label>
                <input id="login" name="login" value="{{ old('login') }}" required autofocus autocomplete="username"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-base focus:border-kuiz-morado focus:outline-none">
                @error('login') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="password" class="mb-1 block text-sm font-medium">Contraseña</label>
                <input id="password" name="password" type="password" required autocomplete="current-password"
                       class="w-full rounded-lg border border-slate-300 px-3 py-2 text-base focus:border-kuiz-morado focus:outline-none">
                @error('password') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            </div>
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="recordar" value="1" class="h-4 w-4"> Recordarme
            </label>
            <button class="w-full rounded-lg bg-kuiz-morado py-2.5 font-semibold text-white hover:bg-kuiz-morado-oscuro">Entrar</button>
        </form>
    </div>
@endsection
