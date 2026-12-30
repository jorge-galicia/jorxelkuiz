@extends('layouts.juego', ['titulo' => 'PIN '.$pin, 'copos' => 30])

@section('contenido')
<div x-data="jugador(@js($config))" class="flex min-h-dvh flex-col">
    <div x-show="sinConexion" x-cloak class="bg-yellow-400 px-4 py-2 text-center font-semibold text-slate-900">Sin conexión. Reintentando…</div>

    <p x-show="paso === 'cargando'" class="m-auto text-xl">Cargando…</p>

    {{-- Unirse --}}
    <form x-show="paso === 'unirse'" x-cloak @submit.prevent="unirse" class="mx-auto flex w-full max-w-md flex-1 flex-col justify-center gap-5 p-6">
        <div class="mx-auto w-52 rounded-3xl bg-white p-3 shadow-xl"><img src="{{ asset('marca/kuiz.svg') }}" alt="JorxelKuiz" class="w-full"></div>
        <p class="text-center text-white/80">PIN {{ $pin }}</p>
        @include('jugar._guia')

        <div>
            <label for="apodo" class="mb-1 block text-lg font-semibold">{{ $modo === 'equipos' ? 'Nombre del equipo' : 'Tu apodo' }}</label>
            <input id="apodo" x-model="apodo" maxlength="20" required autocomplete="off" enterkeyhint="go"
                   class="w-full select-text rounded-xl bg-white px-4 py-4 text-xl text-slate-900">
            <p x-show="errores.apodo" x-text="errores.apodo?.[0]" class="mt-1 text-yellow-300"></p>
        </div>

        <fieldset>
            <legend class="mb-2 flex w-full items-center justify-between text-lg font-semibold">
                <span>Elige tu avatar</span>
                <span class="text-base font-normal text-white/80" x-text="avatares[avatar]?.nombre"></span>
            </legend>
            <div class="grid grid-cols-5 gap-2">
                <template x-for="(datos, clave) in avatares" :key="clave">
                    <button type="button" @click="avatar = clave" :aria-label="datos.nombre" :aria-pressed="avatar === clave"
                            class="aspect-square rounded-xl p-1.5 transition" :class="avatar === clave ? 'scale-110 bg-white ring-4 ring-yellow-300' : 'bg-white/20'">
                        <img :src="datos.url" :alt="datos.nombre" class="h-full w-full" loading="lazy" draggable="false">
                    </button>
                </template>
            </div>
            <p x-show="errores.avatar" x-text="errores.avatar?.[0]" class="mt-1 text-yellow-300"></p>
        </fieldset>

        <p x-show="error" x-text="error" class="rounded-lg bg-black/30 px-3 py-2 text-yellow-300"></p>
        <button :disabled="enviando" class="w-full rounded-xl bg-green-500 py-4 text-2xl font-bold disabled:opacity-50">¡Entrar!</button>
    </form>

    {{-- Juego --}}
    <template x-if="paso === 'juego' && e">
        <div class="flex flex-1 flex-col">
            <header class="flex items-center justify-between gap-2 bg-black/25 px-4 py-2 text-lg">
                <span class="flex min-w-0 items-center gap-2">
                    <img :src="avatares[yo?.avatar]?.url" alt="" class="h-9 w-9 shrink-0">
                    <b class="truncate" x-text="yo?.apodo"></b>
                </span>
                <span x-show="e.fase === 'pregunta'" class="font-mono font-bold" x-text="restante + ' s'"></span>
                <span class="shrink-0" x-text="(yo?.puntos ?? 0) + ' pts'"></span>
            </header>

            <div x-show="e.fase === 'espera'" class="m-auto p-6 text-center">
                <img :src="avatares[yo?.avatar]?.url" :alt="avatares[yo?.avatar]?.nombre" class="mx-auto h-40 w-40 drop-shadow-xl">
                <p class="mt-4 text-3xl font-bold">¡Ya estás dentro!</p>
                <p class="mt-2 text-lg text-white/80">Mira la pantalla grande. El juego empieza pronto.</p>
            </div>

            <div x-show="puedeResponder()" class="grid flex-1 gap-3 p-3" :class="(e.opciones?.length ?? 0) > 2 ? 'grid-cols-2' : 'grid-cols-1'">
                <template x-for="o in vistaOpciones()" :key="o.c">
                    {{-- La pregunta se lee en la pantalla grande: aquí solo van las opciones.
                         Normal: forma y texto chico (el fondo oscuro del texto asegura que se lea sobre el amarillo).
                         Difícil: sin forma, en otro orden y con pastel propio de este jugador, y el texto es lo único que
                         identifica a cada opción, así que va grande y oscuro. Se envía siempre la clave original (o.c). --}}
                    <button @click="responder(o.c)" :disabled="enviando" :aria-label="o.t"
                            class="flex min-w-0 flex-col items-center justify-center gap-2 rounded-2xl p-2 font-black shadow-lg transition active:scale-95"
                            :class="e.dificil ? o.fondo + ' text-slate-900' : o.fondo">
                        <span x-show="!e.dificil" class="text-5xl leading-none md:text-7xl" x-text="o.forma"></span>
                        <span class="max-w-full break-words px-3 py-1 text-center leading-tight"
                              :class="e.dificil ? 'text-xl font-bold md:text-3xl' : 'rounded-lg bg-black/30 font-semibold ' + (e.pregunta?.tipo === 'verdadero_falso' ? 'text-2xl md:text-4xl' : 'text-sm md:text-xl')"
                              x-text="o.t"></span>
                    </button>
                </template>
            </div>

            <div x-show="e.fase === 'pregunta' && respondida === e.pregunta?.n" class="m-auto p-6 text-center">
                <p class="text-7xl">⏳</p>
                <p class="mt-4 text-3xl font-bold">¡Respuesta enviada!</p>
                <p class="mt-2 text-lg text-white/80">Espera a que respondan todos.</p>
            </div>

            <div x-show="e.fase === 'pregunta' && respondida !== e.pregunta?.n && restante === 0" class="m-auto p-6 text-center">
                <p class="text-7xl">⌛</p>
                <p class="mt-4 text-3xl font-bold">¡Se acabó el tiempo!</p>
            </div>

            <div x-show="['resultado', 'ranking'].includes(e.fase)" class="m-auto w-full max-w-sm p-6 text-center">
                <template x-if="yo?.ultima && yo.ultima.n === e.pregunta?.n">
                    <div class="rounded-2xl px-6 py-8" :class="yo.ultima.correcta ? 'bg-green-600' : 'bg-red-600'">
                        <p class="text-6xl" x-text="yo.ultima.correcta ? '✅' : (yo.ultima.respondio ? '❌' : '😶')"></p>
                        <p class="mt-3 text-3xl font-black" x-text="yo.ultima.correcta ? '¡Correcto!' : (yo.ultima.respondio ? 'Incorrecto' : 'No respondiste')"></p>
                        <p x-show="yo.ultima.correcta" class="mt-1 text-2xl font-bold" x-text="'+' + yo.ultima.puntos"></p>
                    </div>
                </template>
                <p x-show="yo?.lugar" class="mt-6 text-xl">Vas en el lugar <b x-text="yo?.lugar"></b> de <span x-text="yo?.jugadores"></span></p>
            </div>

            <div x-show="e.fase === 'podio'" class="m-auto p-6 text-center">
                <img :src="avatares[yo?.avatar]?.url" alt="" class="mx-auto h-32 w-32 drop-shadow-xl">
                <p class="mt-2 text-6xl" x-text="yo?.lugar === 1 ? '🥇' : yo?.lugar === 2 ? '🥈' : yo?.lugar === 3 ? '🥉' : '🎉'"></p>
                <p class="mt-4 text-3xl font-black">¡Terminó la partida!</p>
                <p x-show="yo?.lugar" class="mt-3 text-xl">Quedaste en el lugar <b x-text="yo?.lugar"></b> de <span x-text="yo?.jugadores"></span></p>
                <p class="mt-1 text-xl">con <b x-text="yo?.puntos"></b> puntos</p>
                @include('partials.productos')
            </div>

            <p x-show="aviso" x-text="aviso" class="mx-4 mb-4 rounded-lg bg-black/30 px-3 py-2 text-center text-yellow-300"></p>
        </div>
    </template>
</div>
@endsection
