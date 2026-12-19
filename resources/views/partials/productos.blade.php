{{--
    "Conoce nuestros otros productos": dos botones a Invitaciones y Q•Smart, en pestaña nueva.
    $fondo: 'oscuro' (sobre el fondo del juego, por defecto) o 'claro' (guías).
    Se ve en una columna en celulares chicos y en dos desde 400 px. Las tarjetas miden al menos
    64 px de alto para tocarlas bien con el pulgar.
--}}
@php($claro = ($fondo ?? 'oscuro') === 'claro')
<section class="productos {{ $claro ? 'productos-claro' : '' }} mx-auto w-full max-w-md text-center {{ $claro ? '' : 'mt-6' }}" aria-labelledby="otros-productos">
    <h2 id="otros-productos" class="{{ $claro ? 'productos-titulo' : 'mb-3 text-base font-bold tracking-wide text-white/90' }}">Conoce nuestros otros productos</h2>
    <div class="productos-lista {{ $claro ? '' : 'grid grid-cols-1 gap-3 min-[400px]:grid-cols-2' }}">
        @foreach ([
            ['https://jorxel.com/invitaciones', '💌', 'Invitaciones', 'Bodas, XV años y más'],
            ['https://jorxel.com/qsmart', '📇', 'Q•Smart', 'Tarjeta de presentación digital'],
        ] as [$url, $icono, $nombre, $detalle])
            <a href="{{ $url }}" target="_blank" rel="noopener noreferrer"
               class="{{ $claro ? 'producto-claro' : 'flex min-h-16 items-center gap-3 rounded-2xl bg-white px-4 py-3 text-left text-kuiz-tinta shadow-lg ring-2 ring-transparent hover:ring-kuiz-naranja focus-visible:ring-kuiz-naranja' }}">
                <span aria-hidden="true" class="{{ $claro ? 'producto-icono' : 'text-3xl leading-none' }}">{{ $icono }}</span>
                <span class="min-w-0">
                    <span class="{{ $claro ? 'producto-nombre' : 'block text-lg font-extrabold leading-tight text-kuiz-morado' }}">{{ $nombre }}</span>
                    <span class="{{ $claro ? 'producto-detalle' : 'block text-sm leading-snug text-slate-600' }}">{{ $detalle }}</span>
                </span>
            </a>
        @endforeach
    </div>
</section>
