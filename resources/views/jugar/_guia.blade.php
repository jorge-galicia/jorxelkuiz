{{-- Botón "¿Cómo se juega?" con la guía rápida en un pop-up. El HTML y el PDF son estáticos (public/guias):
     no cuestan PHP aunque 60 celulares lo abran, y el iframe solo se carga si el jugador toca el botón. --}}
<div x-data="{ abrir() { const m = this.$refs.marco; if (!m.getAttribute('src')) m.src = m.dataset.src; this.$refs.dialogo.showModal(); } }" class="text-center">
    <button type="button" @click="abrir()"
            class="inline-flex items-center gap-2 rounded-full bg-white/15 px-4 py-2 text-base font-semibold text-white ring-1 ring-white/30 hover:bg-white/25">
        <span aria-hidden="true" class="flex h-6 w-6 items-center justify-center rounded-full bg-kuiz-naranja font-black text-kuiz-tinta">?</span>
        ¿Cómo se juega?
    </button>
    <dialog x-ref="dialogo" aria-label="Guía rápida para jugar"
            class="m-auto h-[90dvh] w-[min(96vw,42rem)] max-w-none overflow-hidden rounded-2xl p-0 shadow-2xl backdrop:bg-black/70">
        <div class="flex h-full flex-col">
            <div class="flex items-center gap-2 border-b-4 border-kuiz-naranja bg-kuiz-morado px-4 py-2 text-white">
                <b class="flex-1 text-left text-lg">¿Cómo se juega?</b>
                <a href="{{ asset('guias/guia-rapida.pdf') }}" target="_blank" rel="noopener"
                   class="rounded-lg bg-kuiz-naranja px-3 py-1 text-sm font-semibold text-kuiz-tinta hover:bg-kuiz-naranja-oscuro">Ver PDF</a>
                <button type="button" @click="$refs.dialogo.close()" aria-label="Cerrar"
                        class="rounded-lg px-3 py-1 text-xl font-bold hover:bg-kuiz-morado-oscuro">✕</button>
            </div>
            <iframe x-ref="marco" data-src="{{ asset('guias/guia-rapida.html') }}" title="Guía rápida" class="w-full flex-1 bg-white"></iframe>
        </div>
    </dialog>
</div>