@extends('layouts.juego', ['titulo' => 'Partida '.$partida->pin, 'copos' => 70])

@section('contenido')
<div x-data="anfitrion(@js($config))" class="flex min-h-dvh flex-col">
    <div x-show="sinConexion" x-cloak class="bg-yellow-400 px-4 py-2 text-center font-semibold text-slate-900">Sin conexión con el servidor. Reintentando…</div>

    <header class="flex items-center justify-between px-6 py-3 text-lg text-white/80">
        <span class="font-bold">JorxelKuiz · <span x-text="e.titulo"></span></span>
        <span class="flex items-center gap-2">
            {{-- Temas con efecto (Navidad, Mundo mágico, Cuento de hadas, Galaxia): música y efecto se prenden aquí --}}
            <template x-if="botonEfecto">
                <span class="flex gap-2 text-base">
                    <button @click="alternarMusica()" :aria-pressed="musica" class="rounded-full bg-white/15 px-3 py-1 hover:bg-white/25"
                            x-text="musica ? '🎵 Música: sí' : '🔇 Música: no'"></button>
                    <button @click="alternarEfecto()" :aria-pressed="efecto" class="rounded-full bg-white/15 px-3 py-1 hover:bg-white/25"
                            x-text="botonEfecto + (efecto ? ': sí' : ': no')"></button>
                </span>
            </template>
        </span>
        <span x-show="e.fase !== 'espera'">PIN <b class="font-mono">{{ $partida->pin }}</b> · <span x-text="e.jugadores"></span> <span x-text="e.modo === 'equipos' ? 'equipos' : 'jugadores'"></span></span>
    </header>

    {{-- Avisos de quien entra a media partida --}}
    <div class="pointer-events-none fixed right-6 top-16 z-50 flex flex-col items-end gap-2" aria-live="polite">
        <template x-for="j in avisos" :key="j.id">
            <div class="flex items-center gap-3 rounded-full bg-white py-1 pl-1 pr-5 text-2xl font-bold text-slate-900 shadow-xl">
                <img :src="avatar(j.v)" alt="" class="h-11 w-11">
                <span><span x-text="j.a"></span> se unió</span>
            </div>
        </template>
    </div>

    <p x-show="error" x-cloak x-text="error" class="mx-6 rounded-lg bg-black/40 px-4 py-2 text-lg text-yellow-300"></p>

    {{-- Sala de espera --}}
    <section x-show="e.fase === 'espera'" class="flex flex-1 flex-col items-center gap-8 p-6 lg:flex-row lg:items-start lg:justify-center">
        <div class="w-72 shrink-0 rounded-3xl bg-white p-5 text-center text-slate-900 shadow-2xl">
            <p class="text-sm font-semibold uppercase tracking-wide text-slate-500">PIN</p>
            <p class="whitespace-nowrap font-mono text-5xl font-black tracking-wider">{{ substr($partida->pin, 0, 3) }} {{ substr($partida->pin, 3) }}</p>
            <canvas x-ref="qr" class="mx-auto my-3"></canvas>
            <p class="text-sm text-slate-600">Escanea o entra a</p>
            <p class="break-all text-sm font-bold">{{ $unirseCorta }}</p>
        </div>

        <div class="w-full max-w-2xl">
            <div class="mb-4 flex items-center justify-between gap-4">
                <h2 class="text-3xl font-bold"><span x-text="e.jugadores"></span> <span x-text="e.modo === 'equipos' ? 'equipos' : 'jugadores'"></span></h2>
                <button @click="avanzar('espera')" :disabled="enviando || e.jugadores === 0"
                        class="rounded-2xl bg-green-500 px-10 py-4 text-3xl font-black shadow-lg hover:bg-green-400 disabled:opacity-40">Empezar</button>
            </div>
            <p x-show="e.jugadores === 0" class="text-xl text-white/70">Esperando jugadores…</p>
            <ul class="flex flex-wrap gap-2">
                <template x-for="j in e.lobby ?? []" :key="j.a">
                    <li class="flex items-center gap-2 rounded-full bg-white/15 py-1 pl-1 pr-4 text-2xl">
                        <img :src="avatar(j.v)" alt="" class="h-11 w-11">
                        <span x-text="j.a"></span>
                    </li>
                </template>
            </ul>
        </div>
    </section>

    {{-- Pregunta y resultado --}}
    <template x-if="['pregunta', 'resultado'].includes(e.fase) && e.pregunta">
        <section class="flex flex-1 flex-col p-6">
            <div class="mb-4 flex items-center justify-between text-2xl">
                <span>Pregunta <b x-text="e.pregunta.n"></b> de <span x-text="e.total"></span></span>
                <span x-show="e.fase === 'pregunta'" class="flex h-24 w-24 items-center justify-center rounded-full bg-white text-5xl font-black text-slate-900" x-text="restante"></span>
                <span><b x-text="e.respondidos"></b> de <span x-text="e.jugadores"></span> respondieron</span>
            </div>

            <h1 class="mb-4 rounded-2xl bg-white px-6 py-6 text-center text-3xl font-bold text-slate-900 lg:text-5xl" x-text="e.pregunta.texto"></h1>

            <img x-show="e.pregunta.imagen" :src="e.pregunta.imagen" alt="" class="mx-auto mb-4 max-h-[32vh] rounded-xl">

            <div class="grid flex-1 grid-cols-1 gap-4 md:grid-cols-2">
                <template x-for="o in e.opciones" :key="o.c">
                    <div class="relative flex items-center gap-4 overflow-hidden rounded-2xl px-6 py-5 text-2xl font-bold shadow-lg lg:text-4xl"
                         :class="[e.dificil ? pastel[o.c] + ' text-slate-900' : colores[o.c].fondo, e.fase === 'resultado' && e.resultado?.correcta !== o.c ? 'opacity-40' : '']">
                        {{-- Modo difícil: pastel y sin forma. Los celulares tienen otros colores y otro orden. --}}
                        <span x-show="!e.dificil" x-text="colores[o.c].forma"></span>
                        <span class="flex-1" x-text="o.t"></span>
                        <template x-if="e.fase === 'resultado'">
                            <span class="flex items-center gap-3">
                                <span x-show="e.resultado?.correcta === o.c">✓</span>
                                <span class="rounded-lg bg-black/25 px-3" x-text="e.resultado?.conteo?.[o.c] ?? 0"></span>
                            </span>
                        </template>
                        <span x-show="e.fase === 'resultado'" class="absolute bottom-0 left-0 h-2"
                              :class="e.dificil ? 'bg-slate-900/50' : 'bg-white/70'"
                              :style="`width: ${(e.resultado?.conteo?.[o.c] ?? 0) / maxConteo() * 100}%`"></span>
                    </div>
                </template>
            </div>

            <div class="mt-6 flex flex-wrap justify-end gap-3">
                <button x-show="e.fase === 'pregunta'" @click="avanzar('pregunta')" :disabled="enviando"
                        class="rounded-xl bg-white/20 px-6 py-3 text-xl hover:bg-white/30">Cerrar pregunta</button>

                {{-- Tras el resultado el anfitrión elige: ver el top 5 o pasar directo a la siguiente. --}}
                <template x-if="e.fase === 'resultado' && e.pregunta.n < e.total">
                    <button @click="avanzar('resultado')" :disabled="enviando"
                            class="rounded-2xl bg-white/20 px-8 py-4 text-2xl font-bold hover:bg-white/30">Ver top 5</button>
                </template>
                <button x-show="e.fase === 'resultado'" @click="avanzar('resultado', e.pregunta.n < e.total)" :disabled="enviando"
                        class="rounded-2xl bg-green-500 px-10 py-4 text-3xl font-black shadow-lg hover:bg-green-400"
                        x-text="e.pregunta.n >= e.total ? 'Ver podio' : 'Siguiente pregunta'"></button>
            </div>
        </section>
    </template>

    {{-- Top 5 --}}
    <template x-if="e.fase === 'ranking'">
        <section class="flex flex-1 flex-col items-center p-6">
            <h1 class="mb-6 text-5xl font-black">Top 5</h1>
            <ol class="w-full max-w-3xl space-y-3">
                <template x-for="(j, i) in e.top" :key="j.a">
                    <li class="flex items-center gap-4 rounded-2xl bg-white/15 px-6 py-3 text-3xl">
                        <span class="w-10 font-black" x-text="i + 1"></span>
                        <img :src="avatar(j.v)" alt="" class="h-14 w-14">
                        <span class="flex-1 font-bold" x-text="j.a"></span>
                        <span class="font-mono" x-text="j.p"></span>
                    </li>
                </template>
            </ol>
            <button @click="avanzar('ranking')" :disabled="enviando"
                    class="mt-8 rounded-2xl bg-green-500 px-10 py-4 text-3xl font-black shadow-lg hover:bg-green-400">Siguiente pregunta</button>
        </section>
    </template>

    {{-- Podio con los 3 primeros y, debajo, los lugares 4 y 5 --}}
    <template x-if="e.fase === 'podio'">
        <section class="flex flex-1 flex-col items-center justify-center p-6">
            <h1 class="mb-10 text-6xl font-black">¡Podio!</h1>
            <p x-show="!(e.top ?? []).length" class="text-2xl">Nadie jugó esta partida.</p>
            <div class="flex items-end gap-4">
                <template x-for="lugar in [1, 0, 2].filter((i) => e.top?.[i])" :key="lugar">
                    <div class="flex w-44 flex-col items-center">
                        <img :src="avatar(e.top[lugar].v)" alt="" class="h-28 w-28 drop-shadow-xl">
                        <span class="mt-2 text-center text-2xl font-bold" x-text="e.top[lugar].a"></span>
                        <span class="text-xl" x-text="e.top[lugar].p + ' pts'"></span>
                        <div class="mt-2 flex w-full justify-center rounded-t-2xl pt-3 text-5xl font-black text-slate-900"
                             :class="['h-56 bg-yellow-400', 'h-40 bg-slate-300', 'h-28 bg-amber-600'][lugar]" x-text="lugar + 1"></div>
                    </div>
                </template>
            </div>

            <ol x-show="(e.top ?? []).length > 3" class="mt-8 w-full max-w-xl space-y-2">
                <template x-for="(j, i) in (e.top ?? []).slice(3, 5)" :key="j.a">
                    <li class="flex items-center gap-4 rounded-2xl bg-white/15 px-5 py-2 text-2xl">
                        <span class="w-8 font-black" x-text="i + 4"></span>
                        <img :src="avatar(j.v)" alt="" class="h-11 w-11">
                        <span class="flex-1 font-bold" x-text="j.a"></span>
                        <span class="font-mono" x-text="j.p + ' pts'"></span>
                    </li>
                </template>
            </ol>

            <a href="{{ route('quizzes.edit', $partida->quiz) }}" class="mt-8 rounded-xl bg-white/20 px-6 py-3 text-xl hover:bg-white/30">Volver al quiz</a>
            @include('partials.productos')
        </section>
    </template>

    <footer x-show="e.fase !== 'podio'" class="px-6 py-3 text-right">
        <button @click="terminar()" class="text-sm text-white/60 hover:text-white hover:underline">Terminar partida</button>
    </footer>
</div>
@endsection
