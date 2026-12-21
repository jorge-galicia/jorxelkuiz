{{--
    "Conoce nuestros otros productos": dos tarjetas con el logo de Invitaciones y de Q•Smart, en pestaña nueva.
    $fondo: 'oscuro' (sobre el fondo del juego, por defecto) o 'claro' (guías).
    $marca: carpeta de los logos terminada en '/'. Por defecto asset('marca/'); los HTML estáticos de las guías pasan una ruta relativa.
    Una columna en celulares chicos y dos desde 400 px. Cada tarjeta mide al menos 5.5 rem de alto para tocarla
    bien con el pulgar. Los logos están en public/marca/productos. En las pantallas del juego esta sección está
    oculta hasta el final de la partida, y loading="lazy" evita que el celular baje los logos antes de verla.
--}}
@php($claro = ($fondo ?? 'oscuro') === 'claro')
@php($marca = $marca ?? asset('marca').'/')
<section class="productos {{ $claro ? 'productos-claro' : '' }} mx-auto w-full max-w-md text-center {{ $claro ? '' : 'mt-6' }}" aria-labelledby="otros-productos">
    <h2 id="otros-productos" class="{{ $claro ? 'productos-titulo' : 'mb-3 text-base font-bold tracking-wide text-white/90' }}">Conoce nuestros otros productos</h2>
    <div class="productos-lista {{ $claro ? '' : 'grid grid-cols-1 gap-3 min-[400px]:grid-cols-2' }}">
        @foreach ([
            ['https://jorxel.com/invitaciones', 'productos/invitaciones.png', 290, 82, 'Invitaciones', 'Invitaciones digitales para bodas y XV años'],
            ['https://jorxel.com/qsmart', 'productos/qsmart.svg', 565, 180, 'Q•Smart', 'Tu tarjeta de presentación digital'],
        ] as [$url, $logo, $ancho, $alto, $nombre, $detalle])
            <a href="{{ $url }}" target="_blank" rel="noopener noreferrer"
               class="{{ $claro ? 'producto-claro' : 'flex min-h-22 flex-col items-center justify-center gap-1.5 rounded-2xl bg-white px-3 py-3 text-kuiz-tinta shadow-lg ring-2 ring-transparent hover:ring-kuiz-naranja focus-visible:ring-kuiz-naranja' }}">
                <img src="{{ $marca.$logo }}" alt="{{ $nombre }}" width="{{ $ancho }}" height="{{ $alto }}" loading="lazy" decoding="async"
                     class="{{ $claro ? 'producto-logo' : 'h-10 w-auto max-w-full object-contain' }}">
                <span class="{{ $claro ? 'producto-detalle' : 'block text-sm leading-snug text-slate-600' }}">{{ $detalle }}</span>
            </a>
        @endforeach
    </div>
</section>
