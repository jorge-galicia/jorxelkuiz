<?php

return [
    // Super admin: el usuario de KUIZ_HOST_USERNAME. Es el único que crea anfitriones.
    'superadmin' => env('KUIZ_HOST_USERNAME'),

    // Carpeta pública donde se escribe el JSON de estado de cada partida (Apache lo sirve sin PHP).
    'ruta_estado' => env('KUIZ_RUTA_ESTADO', public_path('kuiz')),

    // Ruta web de esa carpeta, relativa a la raíz pública.
    'url_estado' => env('KUIZ_URL_ESTADO', 'kuiz'),

    // Tope de jugadores (o equipos) por partida.
    'max_jugadores' => (int) env('KUIZ_MAX_JUGADORES', 80),

    // Margen para respuestas que llegan tarde por la red, en milisegundos.
    'gracia_ms' => 1500,

    // Días que se guardan jugadores y respuestas antes de borrarlos.
    'dias_retencion' => 30,
];
