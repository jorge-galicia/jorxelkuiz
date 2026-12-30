<?php

/**
 * Simula una partida real de JorxelKuiz contra el servidor local.
 *
 * - Crea una partida del quiz indicado (lado anfitrión, directo con el servicio).
 * - N jugadores entran por HTTP como lo haría un celular: abren la página, toman el token CSRF,
 *   se unen, consultan el JSON público cada 500 ms y responden con un retraso al azar.
 * - Recorre las preguntas pedidas, termina y borra todo lo que creó.
 *
 * Uso:
 *   php scripts/simular-partida.php --url=http://localhost/jorxelkuiz/public --jugadores=60 --preguntas=3
 *
 * Solo localhost. Termina con código 1 si hay errores o el p95 de las respuestas supera --max-p95 (ms).
 */

use App\Models\Partida;
use App\Models\Quiz;
use App\Services\PartidaService;

$op = getopt('', ['url:', 'jugadores::', 'preguntas::', 'quiz::', 'max-p95::', 'dificil']);
$base = rtrim($op['url'] ?? 'http://localhost/jorxelkuiz/public', '/');
$n = (int) ($op['jugadores'] ?? 60);
$maxPreguntas = (int) ($op['preguntas'] ?? 3);
$maxP95 = (int) ($op['max-p95'] ?? 1500);

if (! in_array(parse_url($base, PHP_URL_HOST), ['localhost', '127.0.0.1'], true)) {
    fwrite(STDERR, "Solo se permite localhost.\n");
    exit(2);
}
if ($n < 1 || $n > 100) {
    fwrite(STDERR, "--jugadores debe estar entre 1 y 100.\n");
    exit(2);
}

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$juego = app(PartidaService::class);
$quiz = isset($op['quiz']) ? Quiz::findOrFail($op['quiz']) : Quiz::has('preguntas')->orderBy('id')->firstOrFail();
// --dificil: la partida se crea en modo difícil (el servidor publica el interruptor y puntúa igual).
$partida = $juego->crear($quiz, 'individual', isset($op['dificil']));
$total = min($maxPreguntas, $quiz->preguntas()->count());

echo "Partida {$partida->pin} del quiz \"{$quiz->titulo}\": $n jugadores, $total preguntas\n";

$errores = [];
$lat = ['unirse' => [], 'responder' => [], 'sondeo' => []];

/** Ejecuta en paralelo una lista de [clave => opciones curl] y devuelve [clave => [código, cuerpo, ms]]. */
function paralelo(array $peticiones): array
{
    $multi = curl_multi_init();
    $handles = [];
    foreach ($peticiones as $k => $opciones) {
        $h = curl_init();
        curl_setopt_array($h, $opciones + [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15]);
        curl_multi_add_handle($multi, $h);
        $handles[$k] = $h;
    }
    do {
        curl_multi_exec($multi, $activos);
        if ($activos) {
            curl_multi_select($multi, 0.05);
        }
    } while ($activos);

    $out = [];
    foreach ($handles as $k => $h) {
        $out[$k] = [curl_getinfo($h, CURLINFO_RESPONSE_CODE), curl_multi_getcontent($h), curl_getinfo($h, CURLINFO_TOTAL_TIME) * 1000];
        curl_multi_remove_handle($multi, $h);
        curl_close($h);
    }
    curl_multi_close($multi);

    return $out;
}

function leerEstado(string $url, array &$lat): ?array
{
    $t = microtime(true);
    $cuerpo = @file_get_contents($url.'?t='.microtime(true));
    $lat['sondeo'][] = (microtime(true) - $t) * 1000;

    return $cuerpo === false ? null : json_decode($cuerpo, true);
}

function esperarFase(string $url, string $fase, int $segundos, array &$lat): ?array
{
    $fin = microtime(true) + $segundos;
    while (microtime(true) < $fin) {
        $e = leerEstado($url, $lat);
        if (($e['fase'] ?? null) === $fase) {
            return $e;
        }
        usleep(500_000);
    }

    return null;
}

try {
    // 1. Cada jugador abre la página (cookie de sesión + token CSRF) y se une.
    $cookies = [];
    $paginas = [];
    for ($i = 0; $i < $n; $i++) {
        $cookies[$i] = tempnam(sys_get_temp_dir(), 'kuiz');
        $paginas[$i] = [CURLOPT_URL => "$base/j/{$partida->pin}", CURLOPT_COOKIEJAR => $cookies[$i], CURLOPT_COOKIEFILE => $cookies[$i]];
    }
    $csrf = [];
    foreach (paralelo($paginas) as $i => [$codigo, $html]) {
        preg_match('/name="csrf-token" content="([^"]+)"/', (string) $html, $m);
        $csrf[$i] = $m[1] ?? '';
        if ($codigo !== 200 || ! $csrf[$i]) {
            $errores[] = "Página del jugador $i respondió $codigo";
        }
    }

    $json = fn (int $i, array $extra = []) => [
        CURLOPT_COOKIEJAR => $cookies[$i], CURLOPT_COOKIEFILE => $cookies[$i], CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => array_merge(['Content-Type: application/json', 'Accept: application/json', 'X-CSRF-TOKEN: '.$csrf[$i]], $extra),
    ];

    $uniones = [];
    for ($i = 0; $i < $n; $i++) {
        $uniones[$i] = [CURLOPT_URL => "$base/j/{$partida->pin}/unirse", CURLOPT_POSTFIELDS => json_encode(['apodo' => "Bot $i", 'avatar' => 'reno'])] + $json($i);
    }
    $tokens = [];
    foreach (paralelo($uniones) as $i => [$codigo, $cuerpo, $ms]) {
        $lat['unirse'][] = $ms;
        $tokens[$i] = json_decode((string) $cuerpo, true)['token'] ?? null;
        if ($codigo !== 201 || ! $tokens[$i]) {
            // Para diagnosticar un 419: qué cookies tenía guardadas ese jugador.
            $nombres = array_map(fn ($l) => explode("\t", trim($l))[5] ?? '?', array_filter(file($cookies[$i]) ?: [], fn ($l) => substr_count($l, "\t") >= 6));
            $errores[] = "Unirse jugador $i: $codigo ".substr((string) $cuerpo, 0, 120).' · cookies: '.implode(',', $nombres);
        }
    }

    $url = $juego->urlEstado($partida);
    $estado = leerEstado($url, $lat);
    printf("Unidos: %d de %d · JSON en sala de espera: %d bytes\n", $estado['jugadores'] ?? 0, $n, strlen(json_encode($estado)));

    // 2. Preguntas: todos responden con un retraso al azar, como gente real.
    $juego->avanzar($partida, 'espera');
    for ($q = 1; $q <= $total; $q++) {
        $e = esperarFase($url, 'pregunta', 5, $lat) ?? throw new RuntimeException("La pregunta $q no apareció en el JSON");
        $colores = array_column($e['opciones'], 'c');
        printf("Pregunta %d: JSON %d bytes\n", $q, strlen(json_encode($e)));

        $orden = range(0, $n - 1);
        shuffle($orden);
        foreach (array_chunk($orden, max(1, intdiv($n, 5))) as $grupo) {
            usleep(random_int(200_000, 600_000));
            $resp = [];
            foreach ($grupo as $i) {
                $resp[$i] = [CURLOPT_URL => "$base/j/{$partida->pin}/responder", CURLOPT_POSTFIELDS => json_encode(['n' => $q, 'color' => $colores[array_rand($colores)]])]
                    + $json($i, ['X-Kuiz-Token: '.$tokens[$i]]);
            }
            foreach (paralelo($resp) as $i => [$codigo, $cuerpo, $ms]) {
                $lat['responder'][] = $ms;
                if ($codigo !== 200) {
                    $errores[] = "Responder jugador $i pregunta $q: $codigo ".substr((string) $cuerpo, 0, 120);
                }
            }
        }

        $r = esperarFase($url, 'resultado', 5, $lat) ?? throw new RuntimeException("La pregunta $q no se cerró sola al responder todos");
        printf("  respondieron %d · conteo %s\n", $r['respondidos'], json_encode($r['resultado']['conteo']));

        if ($q < $total) {
            $juego->avanzar($partida->fresh(), 'resultado');
            $juego->avanzar($partida->fresh(), 'ranking');
        }
    }
    $juego->terminar($partida->fresh());
    $final = esperarFase($url, 'podio', 5, $lat);
    printf("Podio: %s\n", json_encode(array_slice($final['top'] ?? [], 0, 3), JSON_UNESCAPED_UNICODE));
} catch (Throwable $ex) {
    $errores[] = $ex->getMessage();
} finally {
    $juego->borrarEstado($partida);
    Partida::whereKey($partida->id)->delete();
    foreach ($cookies ?? [] as $c) {
        @unlink($c);
    }
}

$p = function (array $v, float $pct) {
    if (! $v) {
        return 0;
    }
    sort($v);

    return $v[(int) min(count($v) - 1, floor($pct / 100 * count($v)))];
};
foreach ($lat as $tipo => $v) {
    printf("%-10s %4d peticiones · p50 %4.0f ms · p95 %4.0f ms · máx %4.0f ms\n", $tipo, count($v), $p($v, 50), $p($v, 95), $v ? max($v) : 0);
}

if ($errores) {
    echo 'ERRORES ('.count($errores)."):\n  ".implode("\n  ", array_slice(array_unique($errores), 0, 10))."\n";
    exit(1);
}
if ($p($lat['responder'], 95) > $maxP95) {
    echo "FALLA: p95 de responder mayor a $maxP95 ms\n";
    exit(1);
}

echo "OK\n";
exit(0);
