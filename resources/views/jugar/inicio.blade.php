@extends('layouts.juego', ['titulo' => 'Jugar'])

@section('contenido')
    <form method="POST" action="{{ route('jugar.buscar') }}" class="mx-auto flex min-h-dvh max-w-sm flex-col justify-center gap-5 p-6">
        @csrf
        <div class="mx-auto w-52 rounded-3xl bg-white p-3 shadow-xl"><img src="{{ asset('marca/kuiz.svg') }}" alt="JorxelKuiz" class="w-full"></div>
        <label for="pin" class="text-center text-lg">Escribe el PIN que aparece en la pantalla</label>
        <input id="pin" name="pin" value="{{ old('pin') }}" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required autofocus
               autocomplete="off" placeholder="000000"
               class="w-full rounded-xl bg-white px-4 py-4 text-center font-mono text-4xl tracking-[0.3em] text-slate-900 placeholder:text-slate-300">
        @error('pin') <p class="rounded-lg bg-black/30 px-3 py-2 text-center text-yellow-300">{{ $message }}</p> @enderror
        <button class="w-full rounded-xl bg-green-500 py-4 text-2xl font-bold hover:bg-green-400">Entrar</button>
        @include('jugar._guia')
    </form>
@endsection
