{{--
    Plantilla única de las guías: la usan /guia, los HTML de public/guias y los PDF.
    Estilos dentro del archivo para que el HTML estático no dependa de public/build.
--}}
<!DOCTYPE html>
<html lang="es-MX">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#6b23a8">
    <title>{{ $titulo }} · Kuiz</title>
    <style>
        :root { --morado: #6b23a8; --morado-oscuro: #531a82; --naranja: #f47a20; --tinta: #2a0a45; --azul: #25509f; --verde: #0d9a39; }
        * { box-sizing: border-box; }
        html { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        body { margin: 0; background: #f4f1f8; color: #1f1830; font: 16px/1.55 system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif; }
        .barra { position: sticky; top: 0; z-index: 5; display: flex; flex-wrap: wrap; gap: .5rem; align-items: center; padding: .6rem 1rem;
                 background: var(--morado); border-bottom: 4px solid var(--naranja); }
        .barra a { color: #fff; text-decoration: none; font-weight: 600; padding: .35rem .8rem; border-radius: .5rem; }
        .barra a:hover { background: var(--morado-oscuro); }
        .barra .pdf { margin-left: auto; background: var(--naranja); color: var(--tinta); }
        .barra .pdf:hover { background: #dc6a12; }
        .hoja { max-width: 820px; margin: 0 auto; padding: 1.5rem 1.25rem 3rem; }
        .portada { text-align: center; padding: 1.5rem 1rem 1.25rem; margin-bottom: 1.5rem; background: #fff; border-radius: 1.25rem;
                   box-shadow: 0 2px 10px rgb(42 10 69 / .08); border-top: 8px solid var(--morado); }
        .portada img { width: min(320px, 80%); }
        .portada h1 { margin: .5rem 0 0; font-size: 2rem; color: var(--morado); }
        .portada .franja { display: flex; justify-content: center; gap: .35rem; margin-top: .75rem; }
        .portada .franja span { width: 2.5rem; height: .35rem; border-radius: 1rem; }
        h2 { margin: 2.2rem 0 .8rem; padding: .45rem .8rem; color: #fff; background: var(--morado); border-left: 8px solid var(--naranja);
             border-radius: .5rem; font-size: 1.35rem; break-after: avoid; }
        h3 { margin: 1.5rem 0 .5rem; color: var(--morado); font-size: 1.12rem; break-after: avoid; }
        h3::before { content: ''; display: inline-block; width: .55rem; height: .55rem; margin-right: .5rem; border-radius: 50%; background: var(--naranja); vertical-align: middle; }
        p, li { margin: .4rem 0; }
        ol, ul { padding-left: 1.4rem; }
        li::marker { color: var(--morado); font-weight: 700; }
        strong { color: var(--tinta); }
        code { background: #ede4f7; color: var(--morado-oscuro); padding: .05rem .35rem; border-radius: .3rem; font-size: .9em; }
        hr { border: 0; border-top: 2px dashed #d9c8ee; margin: 1.5rem 0; }
        table { width: 100%; border-collapse: collapse; margin: .8rem 0; background: #fff; border-radius: .6rem; overflow: hidden; font-size: .93rem; break-inside: avoid; }
        th { background: var(--tinta); color: #fff; text-align: left; padding: .5rem .65rem; }
        td { padding: .5rem .65rem; border-top: 1px solid #eee5f6; vertical-align: top; }
        tr:nth-child(even) td { background: #faf7fd; }
        /* Capturas: centradas, con marco; las de celular salen angostas y altas. */
        p:has(> img) { text-align: center; break-inside: avoid; }
        img { max-width: 100%; max-height: 520px; border-radius: .9rem; box-shadow: 0 6px 22px rgb(42 10 69 / .18); border: 3px solid #fff; }
        .portada img { box-shadow: none; border: 0; border-radius: 0; max-height: none; }
        /* "Conoce nuestros otros productos" (partials/productos.blade.php, variante clara). Una columna en celular, dos desde 480 px. */
        .productos-claro { margin-top: 2.2rem; padding: 1.1rem 1rem 1.25rem; background: #fff; border-radius: 1.1rem; border-top: 6px solid var(--naranja);
                           box-shadow: 0 2px 10px rgb(42 10 69 / .08); break-inside: avoid; text-align: center; }
        .productos-titulo { margin: 0 0 .8rem; padding: 0; background: none; border: 0; color: var(--morado); font-size: 1.2rem; }
        .productos-lista { display: grid; grid-template-columns: 1fr; gap: .7rem; }
        @media (min-width: 480px) { .productos-lista { grid-template-columns: 1fr 1fr; } }
        .producto-claro { display: flex; flex-direction: column; align-items: center; justify-content: center; gap: .45rem; min-height: 5.5rem; padding: .8rem 1rem;
                          text-decoration: none; color: var(--tinta); background: #f4f1f8; border: 2px solid #e3d6f2; border-radius: .9rem; }
        .producto-claro:hover, .producto-claro:focus-visible { border-color: var(--naranja); outline: none; }
        .producto-logo { height: 2.5rem; width: auto; max-width: 100%; object-fit: contain; border: 0; border-radius: 0; box-shadow: none; max-height: 2.5rem; }
        .producto-detalle { display: block; font-size: .85rem; color: #5b4f6e; line-height: 1.3; text-align: center; }        .pie { margin-top: 2.5rem; text-align: center; color: #7a6c8c; font-size: .85rem; }
        @page { size: Letter; margin: 14mm 14mm 16mm; }
        @media print {
            body { background: #fff; font-size: 12pt; }
            .barra { display: none; }
            .hoja { max-width: none; padding: 0; }
            .portada { box-shadow: none; border: 2px solid #eadff5; border-top: 8px solid var(--morado); }
            img { max-height: 11cm; box-shadow: none; border: 1px solid #ddd; }
            h2 { break-before: auto; }
        }
    </style>
</head>
<body>
    @if ($enLinea)
        <nav class="barra">
            <a href="{{ $volver }}">← Mis quizzes</a>
            <a href="{{ $pdfJugadores }}" target="_blank" rel="noopener">Guía para jugadores (PDF)</a>
            <a href="{{ $pdf }}" target="_blank" rel="noopener" class="pdf">Descargar PDF</a>
        </nav>
    @endif
    <main class="hoja">
        <header class="portada">
            <img src="{{ $logo }}" alt="Kuiz">
            <h1>{{ $titulo }}</h1>
            <div class="franja" aria-hidden="true">
                <span style="background:#25509f"></span><span style="background:#f47a20"></span><span style="background:#0d9a39"></span><span style="background:#6b23a8"></span>
            </div>
        </header>
        {!! $contenido !!}
        @include('partials.productos', ['fondo' => 'claro', 'marca' => $enLinea ? asset('marca').'/' : '../marca/'])
        <p class="pie">Kuiz · Jorxel Web &amp; Design</p>
    </main>
</body>
</html>