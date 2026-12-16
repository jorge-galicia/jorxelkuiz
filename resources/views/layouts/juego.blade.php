<!DOCTYPE html>
<html lang="es-MX">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    @php($datosTema = \App\Support\Temas::datos($tema ?? 'normal'))
    <meta name="theme-color" content="{{ $datosTema['color'] }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($titulo) ? $titulo.' · ' : '' }}JorxelKuiz</title>
    <link rel="manifest" href="{{ route('manifest') }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('marca/kuiz-icono.svg') }}">
    <link rel="apple-touch-icon" href="{{ asset('marca/apple-touch-icon.png') }}">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="Kuiz">
    <meta name="sw-url" content="{{ asset('sw.js') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh select-none antialiased text-white {{ $datosTema['fondo'] }}">
    @if ($datosTema['efecto'])
        {{-- Efecto del tema (nieve, velas, estrellas...), detrás del contenido y sin bloquear los toques --}}
        <canvas id="efectos" data-efecto="{{ $datosTema['efecto'] }}" data-cantidad="{{ $copos ?? 50 }}"
                class="pointer-events-none fixed inset-0 z-0" aria-hidden="true"></canvas>
    @endif
    <div class="relative z-10">
        @yield('contenido')
    </div>
</body>
</html>
