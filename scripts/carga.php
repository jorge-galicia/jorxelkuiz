<?php

/**
 * Prueba de fuerza controlada para JorxelKuiz.
 *
 * Simula N jugadores que consultan una URL cada cierto intervalo (como el polling del juego)
 * durante un tiempo limitado, y reporta latencias y errores.
 *
 * Uso:
 *   php scripts/carga.php --url=http://localhost/jorxelQuiz/public/up --usuarios=60 --segundos=20 --intervalo=500
 *
 * Límites de seguridad:
 *   - Solo apunta a localhost o 127.0.0.1, salvo que se pase --permitir-remoto (y solo contra servidores propios).
 *   - Máximo 200 usuarios y 120 segundos por corrida.
 *
 * Termina con código 1 si los errores superan --max-errores (%) o el p95 supera --max-p95 (ms).
 */

$opciones = getopt('', ['url:', 'usuarios::', 'segundos::', 'intervalo::', 'max-p95::', 'max-errores::', 'permitir-remoto']);

$url = $opciones['url'] ?? null;
$usuarios = (int) ($opciones['usuarios'] ?? 60);
$segundos = (int) ($opciones['segundos'] ?? 20);
$intervaloMs = (int) ($opciones['intervalo'] ?? 500);
$maxP95 = (int) ($opciones['max-p95'] ?? 1000);
$maxErrores = (float) ($opciones['max-errores'] ?? 1.0);

function salir(string $mensaje, int $codigo = 2): never
{
    fwrite(STDERR, $mensaje.PHP_EOL);
    exit($codigo);
}

if (! $url || ! filter_var($url, FILTER_VALIDATE_URL)) {
    salir('Falta --url válida.');
}

$host = parse_url($url, PHP_URL_HOST);
if (! in_array($host, ['localhost', '127.0.0.1', '::1'], true) && ! isset($opciones['permitir-remoto'])) {
    salir("Solo se permite localhost. Para '$host' agrega --permitir-remoto y úsalo solo contra servidores propios.");
}

if ($usuarios < 1 || $usuarios > 200) {
    salir('--usuarios debe estar entre 1 y 200.');
}
if ($segundos < 1 || $segundos > 120) {
    salir('--segundos debe estar entre 1 y 120.');
}
if ($intervaloMs < 100) {
    salir('--intervalo mínimo es 100 ms.');
}

if (! function_exists('curl_multi_init')) {
    salir('Se necesita la extensión curl de PHP.');
}

echo "Carga: $usuarios jugadores, cada {$intervaloMs} ms, durante {$segundos} s contra $url".PHP_EOL;

$latencias = [];
$errores = 0;
$codigos = [];
$fin = microtime(true) + $segundos;

while (microtime(true) < $fin) {
    $inicioRonda = microtime(true);
    $multi = curl_multi_init();
    $handles = [];

    for ($i = 0; $i < $usuarios; $i++) {
        $h = curl_init($url);
        curl_setopt_array($h, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_HTTPHEADER => ['Cache-Control: no-cache'],
            CURLOPT_USERAGENT => 'JorxelKuiz-carga/1.0',
        ]);
        curl_multi_add_handle($multi, $h);
        $handles[] = $h;
    }

    do {
        $estado = curl_multi_exec($multi, $activos);
        if ($activos) {
            curl_multi_select($multi, 0.05);
        }
    } while ($activos && $estado === CURLM_OK);

    foreach ($handles as $h) {
        $codigo = curl_getinfo($h, CURLINFO_RESPONSE_CODE);
        $codigos[$codigo] = ($codigos[$codigo] ?? 0) + 1;
        if (curl_errno($h) || $codigo < 200 || $codigo >= 400) {
            $errores++;
        } else {
            $latencias[] = curl_getinfo($h, CURLINFO_TOTAL_TIME) * 1000;
        }
        curl_multi_remove_handle($multi, $h);
        curl_close($h);
    }
    curl_multi_close($multi);

    $espera = $intervaloMs - (microtime(true) - $inicioRonda) * 1000;
    if ($espera > 0) {
        usleep((int) ($espera * 1000));
    }
}

$total = count($latencias) + $errores;
sort($latencias);
$percentil = function (float $p) use ($latencias): float {
    if (! $latencias) {
        return 0;
    }
    return $latencias[(int) min(count($latencias) - 1, floor($p / 100 * count($latencias)))];
};

$porcentajeErrores = $total ? $errores / $total * 100 : 100;
$p95 = $percentil(95);

printf("Peticiones: %d (%.1f por segundo)\n", $total, $total / $segundos);
printf("Errores: %d (%.2f%%)\n", $errores, $porcentajeErrores);
printf("Latencia ms: p50 %.0f · p95 %.0f · p99 %.0f · máx %.0f\n", $percentil(50), $p95, $percentil(99), $latencias ? end($latencias) : 0);
echo 'Códigos HTTP: '.json_encode($codigos).PHP_EOL;

if ($porcentajeErrores > $maxErrores || $p95 > $maxP95) {
    echo "FALLA: se esperaba errores <= {$maxErrores}% y p95 <= {$maxP95} ms.".PHP_EOL;
    exit(1);
}

echo 'OK'.PHP_EOL;
exit(0);
