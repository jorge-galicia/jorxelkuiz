<?php

/**
 * Ayudante de scripts/generar-guias.mjs: jugadores y anfitriones de muestra para las capturas.
 * Solo corre contra la base SQLite temporal de las guías; se niega con cualquier otra.
 *
 *   php scripts/guias-bots.php --accion=anfitrion
 *   php scripts/guias-bots.php --accion=unir --pin=123456
 *   php scripts/guias-bots.php --accion=correcta --pin=123456 --n=1     (imprime el texto de la correcta)
 *   php scripts/guias-bots.php --accion=responder --pin=123456 --n=1
 */

use App\Models\User;
use App\Services\PartidaService;
use Illuminate\Support\Str;

$op = getopt('', ['accion:', 'pin::', 'n::']);

if (getenv('DB_CONNECTION') !== 'sqlite' || ! str_contains((string) getenv('DB_DATABASE'), 'kuiz-guias')) {
    fwrite(STDERR, "Solo con la base temporal de las guías (npm run guias).\n");
    exit(2);
}

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$juego = app(PartidaService::class);

// Apodo y avatar de los jugadores de muestra. Los primeros 5 aciertan.
const BOTS = [
    ['Abuela Lupe', 'santa'], ['Tío Beto', 'reno'], ['Sofi', 'pinguino'], ['Los Primos', 'pinata'],
    ['Memo', 'tamal'], ['Valeria', 'estrella'], ['Don Chuy', 'chocolate'],
];

$partida = fn () => $juego->activaPorPin((string) ($op['pin'] ?? '')) ?? throw new RuntimeException('No hay partida con ese PIN');
// La pregunta n de la partida: si el quiz mezcla el orden, la n-ésima del orden barajado (no la n-ésima del editor).
$pregunta = function ($p) use ($op) {
    $n = (int) $op['n'];
    $id = $p->orden_preguntas[$n - 1] ?? null;

    return $id
        ? $p->quiz->preguntas()->with('opciones')->findOrFail($id)
        : $p->quiz->preguntas()->where('orden', $n)->with('opciones')->firstOrFail();
};

switch ($op['accion'] ?? '') {
    case 'anfitrion':
        User::firstOrCreate(['username' => 'maria'], ['name' => 'María López', 'email' => 'maria@example.com', 'password' => Str::random(32)]);
        User::firstOrCreate(['username' => 'profe_luis'], ['name' => 'Luis Hernández', 'email' => 'luis@example.com', 'password' => Str::random(32)]);
        break;

    case 'unir':
        $p = $partida();
        // En Navidad usan los avatares de BOTS; en los otros temas, los de su tema (sin el de Jorxel).
        $delTema = array_slice(array_keys(PartidaService::avatares($p->quiz->tema)), 1);
        foreach (BOTS as $i => [$apodo, $avatar]) {
            $juego->unir($p, $apodo, $p->quiz->tema === 'navidad' ? $avatar : $delTema[($i * 2) % count($delTema)]);
        }
        break;

    case 'correcta':
        echo $pregunta($partida())->opciones->firstWhere('es_correcta', true)->texto;
        break;

    case 'responder':
        $p = $partida();
        $opciones = $pregunta($p)->opciones;
        $correcta = $opciones->firstWhere('es_correcta', true)->color;
        $otras = $opciones->where('es_correcta', false)->pluck('color')->values();
        foreach (BOTS as $i => [$apodo]) {
            $jugador = $p->jugadores()->where('apodo', $apodo)->firstOrFail();
            $juego->responder($jugador, (int) $op['n'], $i < 5 ? $correcta : $otras[$i % $otras->count()]);
            usleep(random_int(150, 450) * 1000); // tiempos distintos: puntajes distintos en el top 5
        }
        break;

    default:
        fwrite(STDERR, "Acción desconocida.\n");
        exit(2);
}
