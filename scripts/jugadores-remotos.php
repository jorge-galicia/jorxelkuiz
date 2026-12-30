<?php

/**
 * Jugadores de prueba para una partida que YA existe, en tu laptop o en kuiz.jorxel.com.
 *
 * A diferencia de simular-partida.php (que crea y maneja la partida por dentro y solo funciona en local), este
 * script se comporta como celulares de verdad: entra por la web con el PIN, consulta el JSON de estado cada
 * 500 ms reutilizando su conexión (como un navegador) y responde con un retraso al azar. No necesita contraseña:
 * el anfitrión eres tú, desde la pantalla grande: tú inicias la partida, tocas Empezar y avanzas entre preguntas.
 *
 *   1. En kuiz.jorxel.com crea un quiz de prueba (por ejemplo "Prueba de carga", con 3 preguntas) e inicia una partida.
 *   2. Corre:  php scripts/jugadores-remotos.php --url=https://kuiz.jorxel.com --pin=123456 --jugadores=60
 *   3. Cuando diga que entraron, toca Empezar en la pantalla grande y avanza hasta el podio.
 *   4. Borra el quiz de prueba (sus jugadores y respuestas se borran con él). No borres un quiz de verdad.
 *
 * Opciones:
 *   --jugadores=60      cuántos (1 a 80, el máximo de una partida)
 *   --entrada-seg=0     reparte la entrada a lo largo de N segundos (0 = todos a la vez, el peor caso)
 *   --solo-sala         entra, consulta 20 s la sala de espera y se va (no hace falta iniciar la partida)
 *   --max-minutos=10    cuánto espera a que termine la partida
 *   --permitir-remoto   para servidores que no estén en la lista (solo servidores propios)
 *
 * Termina con código 1 si hay más de 1 % de errores o los tiempos pasan los límites.
 */
const ANFITRIONES_PROPIOS = ['localhost', '127.0.0.1', '::1', 'kuiz.jorxel.com'];

$op = getopt('', ['url:', 'pin:', 'jugadores::', 'entrada-seg::', 'solo-sala', 'max-minutos::', 'permitir-remoto']);
$base = rtrim($op['url'] ?? '', '/');
$pin = (string) ($op['pin'] ?? '');
$n = (int) ($op['jugadores'] ?? 60);
$entradaSeg = max(0, (int) ($op['entrada-seg'] ?? 0));
$maxMinutos = max(1, (int) ($op['max-minutos'] ?? 10));
$soloSala = isset($op['solo-sala']);

function salir(string $mensaje, int $codigo = 2): never
{
    fwrite(STDERR, $mensaje.PHP_EOL);
    exit($codigo);
}

if (! filter_var($base, FILTER_VALIDATE_URL) || ! preg_match('/^\d{6}$/', $pin)) {
    salir('Uso: php scripts/jugadores-remotos.php --url=https://kuiz.jorxel.com --pin=123456 [--jugadores=60]');
}
$host = parse_url($base, PHP_URL_HOST);
if (! in_array($host, ANFITRIONES_PROPIOS, true) && ! isset($op['permitir-remoto'])) {
    salir("Solo se permiten tus servidores (".implode(', ', ANFITRIONES_PROPIOS)."). Para '$host' agrega --permitir-remoto y úsalo solo con servidores propios.");
}
if ($n < 1 || $n > 80) {
    salir('--jugadores debe estar entre 1 y 80.');
}
if (! function_exists('curl_multi_init')) {
    salir('Se necesita la extensión curl de PHP.');
}

echo "Jugadores de prueba: $n contra $host, partida $pin".($entradaSeg ? ", entrando en $entradaSeg s" : ', todos a la vez').PHP_EOL;

$multi = curl_multi_init();
// Una conexión por jugador, reutilizada: así se comporta un navegador (y evita el freno de conexiones nuevas del hosting).
curl_multi_setopt($multi, CURLMOPT_MAXCONNECTS, $n + 5);

$bots = [];
for ($i = 0; $i < $n; $i++) {
    $jar = tempnam(sys_get_temp_dir(), 'kuizbot');
    $h = curl_init();
    curl_setopt_array($h, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15, CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_ENCODING => '',
        CURLOPT_COOKIEJAR => $jar, CURLOPT_COOKIEFILE => $jar, CURLOPT_USERAGENT => 'Mozilla/5.0 (prueba de carga de Kuiz)',
    ]);
    $bots[$i] = ['h' => $h, 'jar' => $jar, 'csrf' => '', 'token' => null];
}

$lat = ['unirse' => [], 'sondeo' => [], 'responder' => []];
$codigos = [];
$errores = [];
$conexionesNuevas = ['entrada' => 0, 'partida' => 0];
$etapa = 'entrada';

/**
 * Hace una petición por jugador, todas a la vez, y devuelve [i => [código, cuerpo, ms]].
 *
 * @param  array<int, array<int, mixed>>  $peticiones  [i => opciones de curl]
 */
function ronda($multi, array &$bots, array $peticiones, array &$conexionesNuevas, string &$etapa): array
{
    foreach ($peticiones as $i => $opciones) {
        curl_setopt_array($bots[$i]['h'], $opciones);
        curl_multi_add_handle($multi, $bots[$i]['h']);
    }
    do {
        curl_multi_exec($multi, $activos);
        if ($activos) {
            curl_multi_select($multi, 0.05);
        }
    } while ($activos);

    $salida = [];
    foreach ($peticiones as $i => $_) {
        $h = $bots[$i]['h'];
        $salida[$i] = [curl_errno($h) ? 0 : curl_getinfo($h, CURLINFO_RESPONSE_CODE), (string) curl_multi_getcontent($h), curl_getinfo($h, CURLINFO_TOTAL_TIME) * 1000];
        $conexionesNuevas[$etapa] += (int) curl_getinfo($h, CURLINFO_NUM_CONNECTS);
        curl_multi_remove_handle($multi, $h);
    }

    return $salida;
}

$get = fn (string $url) => [CURLOPT_HTTPGET => true, CURLOPT_URL => $url, CURLOPT_HTTPHEADER => ['Accept: application/json, text/html']];
// Por referencia (&$bots): el token CSRF se lee de cada página DESPUÉS de definir esta función.
$post = function (int $i, string $url, array $datos, array $extra = []) use (&$bots): array {
    return [
        CURLOPT_POST => true, CURLOPT_URL => $url, CURLOPT_POSTFIELDS => json_encode($datos),
        CURLOPT_HTTPHEADER => array_merge(['Content-Type: application/json', 'Accept: application/json', 'X-CSRF-TOKEN: '.$bots[$i]['csrf']], $extra),
    ];
};
$p = function (array $v, float $pct): float {
    if (! $v) {
        return 0;
    }
    sort($v);

    return $v[(int) min(count($v) - 1, floor($pct / 100 * count($v)))];
};

try {
    // 1. Cada jugador abre la página del PIN (cookie de sesión y token CSRF), como al escanear el QR.
    $paginas = ronda($multi, $bots, array_map(fn () => $get("$base/j/$pin"), $bots), $conexionesNuevas, $etapa);
    $config = null;
    foreach ($paginas as $i => [$codigo, $html]) {
        if ($codigo === 404 || str_contains($html, 'ya terminó o el PIN no existe')) {
            salir("La partida $pin no existe o ya terminó. Inicia una partida en la pantalla del anfitrión y usa su PIN.");
        }
        if ($codigo !== 200 || ! preg_match('/name="csrf-token" content="([^"]+)"/', $html, $m)) {
            $errores[] = "Página del jugador $i: HTTP $codigo";
            $codigos[$codigo] = ($codigos[$codigo] ?? 0) + 1;

            continue;
        }
        $bots[$i]['csrf'] = $m[1];
        // La configuración viaja en el HTML como JSON.parse('...'): se decodifica el literal y luego el JSON.
        if (! $config && preg_match("/jugador\\(JSON\\.parse\\('(.*?)'\\)\\)/s", $html, $c)) {
            $config = json_decode((string) json_decode('"'.$c[1].'"'), true);
        }
    }
    if (! $config) {
        throw new RuntimeException('No pude leer la configuración de la partida en la página (¿cambió la pantalla del jugador?)');
    }
    $urlEstado = $config['estadoUrl'];
    if (parse_url($urlEstado, PHP_URL_HOST) !== $host) {
        salir("El JSON de estado apunta a otro servidor (".parse_url($urlEstado, PHP_URL_HOST).") y no a $host: revisa APP_URL del servidor. No sigo.");
    }
    $avatares = array_keys($config['avatares']);

    // 2. Entrar a la partida con un apodo y un avatar de su tema.
    $grupos = $entradaSeg > 0 ? array_chunk(array_keys($bots), max(1, (int) ceil($n / $entradaSeg))) : [array_keys($bots)];
    foreach ($grupos as $g => $indices) {
        $peticiones = [];
        foreach ($indices as $i) {
            if ($bots[$i]['csrf']) {
                $peticiones[$i] = $post($i, "$base/j/$pin/unirse", ['apodo' => "Bot $i", 'avatar' => $avatares[$i % count($avatares)]]);
            }
        }
        foreach (ronda($multi, $bots, $peticiones, $conexionesNuevas, $etapa) as $i => [$codigo, $cuerpo, $ms]) {
            $lat['unirse'][] = $ms;
            $codigos[$codigo] = ($codigos[$codigo] ?? 0) + 1;
            $bots[$i]['token'] = json_decode($cuerpo, true)['token'] ?? null;
            if ($codigo !== 201 || ! $bots[$i]['token']) {
                $errores[] = "Unirse jugador $i: HTTP $codigo ".substr($cuerpo, 0, 100);
            }
        }
        if ($g < count($grupos) - 1) {
            sleep(1);
        }
    }
    $dentro = count(array_filter($bots, fn ($b) => $b['token']));
    printf("Entraron %d de %d jugadores.\n", $dentro, $n);
    if (! $soloSala) {
        echo "Ahora toca Empezar en la pantalla grande y avanza hasta el podio (espero hasta $maxMinutos min).\n";
    }

    // 3. Jugar: consultar el JSON cada 500 ms y responder con retraso al azar cuando haya pregunta.
    $etapa = 'partida';
    $activos = array_keys(array_filter($bots, fn ($b) => $b['token']));
    $agenda = [];
    $limite = microtime(true) + $maxMinutos * 60;
    $finSala = microtime(true) + 20;
    $versionVista = -1;
    $preguntaProgramada = 0;
    $fase = 'espera';
    while (microtime(true) < $limite && $activos) {
        $t0 = microtime(true);
        $peticiones = [];
        $esRespuesta = [];
        foreach ($activos as $i) {
            $toca = isset($agenda[$i]) && $agenda[$i]['cuando'] <= $t0 && ! $agenda[$i]['hecha'];
            if ($toca) {
                $peticiones[$i] = $post($i, "$base/j/$pin/responder", ['n' => $agenda[$i]['n'], 'color' => $agenda[$i]['color']], ['X-Kuiz-Token: '.$bots[$i]['token']]);
                $esRespuesta[$i] = true;
            } else {
                $peticiones[$i] = $get($urlEstado.'?t='.(int) ($t0 * 1000));
            }
        }
        $estado = null;
        foreach (ronda($multi, $bots, $peticiones, $conexionesNuevas, $etapa) as $i => [$codigo, $cuerpo, $ms]) {
            $codigos[$codigo] = ($codigos[$codigo] ?? 0) + 1;
            if (isset($esRespuesta[$i])) {
                $lat['responder'][] = $ms;
                $agenda[$i]['hecha'] = true;
                // 409 = la pregunta ya había cerrado (tarde o ya respondida): puede pasar y no es una falla del servidor.
                if ($codigo !== 200 && $codigo !== 409) {
                    $errores[] = "Responder jugador $i pregunta {$agenda[$i]['n']}: HTTP $codigo ".substr($cuerpo, 0, 100);
                }

                continue;
            }
            $lat['sondeo'][] = $ms;
            if ($codigo !== 200) {
                $errores[] = "Sondeo jugador $i: HTTP $codigo";

                continue;
            }
            $estado ??= json_decode($cuerpo, true);
        }

        if ($estado && ($estado['v'] ?? -1) !== $versionVista) {
            $versionVista = $estado['v'];
            $fase = $estado['fase'];
            // La versión del JSON sube con cada respuesta; solo se programan respuestas la primera vez que se ve cada pregunta.
            if ($fase === 'pregunta' && ($estado['pregunta']['n'] ?? 0) !== $preguntaProgramada) {
                $nPregunta = $estado['pregunta']['n'];
                $preguntaProgramada = $nPregunta;
                $colores = array_column($estado['opciones'], 'c');
                $maxEspera = min(12.0, ($estado['pregunta']['tiempo'] ?? 20) * 0.7);
                foreach ($activos as $i) {
                    $agenda[$i] = ['n' => $nPregunta, 'color' => $colores[array_rand($colores)], 'cuando' => microtime(true) + random_int(300, (int) ($maxEspera * 1000)) / 1000, 'hecha' => false];
                }
                printf("Pregunta %d/%d: JSON %d bytes\n", $nPregunta, $estado['total'], strlen(json_encode($estado)));
            } elseif ($fase === 'resultado') {
                printf("  respondieron %d de %d\n", $estado['respondidos'] ?? 0, $estado['jugadores'] ?? 0);
            } elseif ($fase === 'podio') {
                echo "Llegó el podio: fin de la partida.\n";
                break;
            }
        }
        if ($soloSala && microtime(true) > $finSala) {
            printf("Sala de espera: %d jugadores vistos en el JSON.\n", $estado['jugadores'] ?? 0);
            break;
        }

        $resto = 500_000 - (microtime(true) - $t0) * 1e6;
        if ($resto > 0) {
            usleep((int) $resto);
        }
    }
    if ($fase === 'espera' && ! $soloSala) {
        echo "La partida no avanzó mientras esperé (¿no tocaste Empezar?).\n";
    }
} catch (Throwable $ex) {
    $errores[] = $ex->getMessage();
} finally {
    foreach ($bots as $b) {
        @unlink($b['jar']);
    }
}

echo PHP_EOL;
foreach ($lat as $tipo => $v) {
    if ($v) {
        printf("%-10s %5d peticiones · p50 %5.0f ms · p95 %5.0f ms · máx %5.0f ms\n", $tipo, count($v), $p($v, 50), $p($v, 95), max($v));
    }
}
ksort($codigos);
echo 'Códigos HTTP: '.json_encode($codigos).PHP_EOL;
printf("Conexiones nuevas: %d al entrar, %d durante la partida (con una conexión por jugador deben ser casi 0)\n", $conexionesNuevas['entrada'], $conexionesNuevas['partida']);

$totalPeticiones = array_sum($codigos);
$fallas = count($errores);
if ($errores) {
    echo "ERRORES ($fallas):\n  ".implode("\n  ", array_slice(array_unique($errores), 0, 10)).PHP_EOL;
}
$veredicto = [];
if ($totalPeticiones && $fallas / $totalPeticiones > 0.01) {
    $veredicto[] = 'más de 1 % de errores';
}
if ($p($lat['sondeo'], 95) > 600) {
    $veredicto[] = 'p95 del sondeo mayor a 600 ms';
}
if ($p($lat['responder'], 95) > 1500) {
    $veredicto[] = 'p95 de responder mayor a 1500 ms';
}
if ($veredicto) {
    echo 'FALLA: '.implode(', ', $veredicto).PHP_EOL;
    exit(1);
}
echo "OK\n";
