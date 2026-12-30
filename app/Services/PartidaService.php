<?php

namespace App\Services;

use App\Models\Jugador;
use App\Models\Partida;
use App\Models\Pregunta;
use App\Models\Quiz;
use App\Models\Respuesta;
use App\Support\Temas;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Reglas de la partida en vivo.
 *
 * El servidor es el único que decide: mide el tiempo, califica y cambia de fase.
 * Cada cambio se publica a un JSON estático que los celulares consultan cada 500 ms.
 * Ese JSON es público: nunca lleva la respuesta correcta mientras la pregunta está abierta.
 *
 * Fases: espera -> pregunta -> resultado -> ranking -> pregunta ... -> resultado -> podio.
 */
class PartidaService
{
    public const COLORES = ['rojo', 'azul', 'amarillo', 'verde'];

    /**
     * Avatares navideños: clave => nombre. La imagen está en public/avatares/<clave>.svg
     * (Noto Emoji de Google, licencia Apache 2.0; se descargan con scripts/descargar-avatares.ps1).
     */
    public const AVATARES = [
        // Logo de Jorxel Web & Design: avatar por defecto y centro del QR. Imagen propia, no de Noto.
        'jorxel' => 'Jorxel',
        // Logo de Kuiz (copia de public/marca/kuiz.svg): avatar por defecto de los temas que no son Navidad.
        'kuiz' => 'Kuiz',
        'reno' => 'Reno', 'santa' => 'Santa Claus', 'mama_noel' => 'Mamá Noel', 'arbol' => 'Árbol de Navidad',
        'muneco' => 'Muñeco de nieve', 'estrella' => 'Estrella', 'regalo' => 'Regalo', 'campana' => 'Campana',
        'galleta' => 'Galleta', 'pinguino' => 'Pingüino', 'angel' => 'Angelito', 'copo' => 'Copo de nieve',
        'vela' => 'Vela', 'pinata' => 'Piñata', 'tamal' => 'Tamal', 'chocolate' => 'Chocolate caliente',
        'oso_polar' => 'Oso polar', 'calcetin' => 'Calcetín', 'dulce' => 'Dulce', 'bufanda' => 'Bufanda',
        'fuegos' => 'Fuegos artificiales', 'confeti' => 'Confeti', 'mono' => 'Moño', 'pastel' => 'Pastel',
        'paloma' => 'Paloma',
        // Mundo mágico
        'mago' => 'Mago', 'lechuza' => 'Lechuza', 'varita' => 'Varita mágica', 'escoba' => 'Escoba voladora',
        'castillo' => 'Castillo', 'dragon' => 'Dragón', 'gato_negro' => 'Gato negro', 'bola_cristal' => 'Bola de cristal',
        'pocion' => 'Poción', 'libro' => 'Libro de hechizos', 'serpiente' => 'Serpiente', 'leon' => 'León',
        'tejon' => 'Tejón', 'aguila' => 'Águila', 'rayo' => 'Rayo',
        // Cuento de hadas
        'princesa' => 'Princesa', 'principe' => 'Príncipe', 'hada' => 'Hada', 'sirena' => 'Sirena', 'genio' => 'Genio',
        'unicornio' => 'Unicornio', 'corona' => 'Corona', 'zapatilla' => 'Zapatilla de cristal', 'manzana' => 'Manzana',
        'rosa' => 'Rosa encantada', 'raton' => 'Ratón', 'pez' => 'Pez', 'calabaza' => 'Calabaza', 'estrella_fugaz' => 'Estrella fugaz',
        // Galaxia
        'astronauta' => 'Astronauta', 'cohete' => 'Cohete', 'alien' => 'Alien', 'robot' => 'Robot', 'ovni' => 'Ovni',
        'planeta' => 'Planeta', 'luna' => 'Luna', 'cometa' => 'Cometa', 'satelite' => 'Satélite',
        'estrella_brillante' => 'Estrella brillante', 'telescopio' => 'Telescopio', 'invasor' => 'Invasor',
        'ninja' => 'Ninja', 'linterna' => 'Sable de luz', 'tierra' => 'Planeta Tierra',
        // Superhéroes (íconos genéricos; también usa 'rayo' y 'robot')
        'superheroe' => 'Superhéroe', 'escudo' => 'Escudo', 'martillo' => 'Martillo', 'arana' => 'Araña',
        'pantera' => 'Pantera', 'hormiga' => 'Hormiga', 'arco' => 'Arco y flecha', 'mapache' => 'Mapache',
        'arbol_viviente' => 'Árbol viviente', 'gema' => 'Gema', 'guantelete' => 'Guantelete', 'biceps' => 'Superfuerza',
        'fuego' => 'Fuego',
        // Dinosaurios (también usa 'cometa')
        'trex' => 'Tiranosaurio', 'saurio' => 'Saurópodo', 'huevo' => 'Huevo', 'hueso' => 'Hueso', 'volcan' => 'Volcán',
        'palmera' => 'Palmera', 'helecho' => 'Helecho', 'cocodrilo' => 'Cocodrilo', 'tortuga' => 'Tortuga', 'roca' => 'Roca',
        'diente' => 'Diente', 'pluma' => 'Pluma', 'lupa' => 'Lupa de paleontólogo', 'ave' => 'Ave',
    ];

    /**
     * Avatares que se ofrecen en cada grupo de temas (ver Temas::TEMAS['avatares']).
     * Antes de ellos va el logo del tema (Temas::TEMAS['logo']), que es el avatar por defecto.
     */
    public const AVATARES_POR_TEMA = [
        'navidad' => [
            'reno', 'santa', 'mama_noel', 'arbol', 'muneco', 'estrella', 'regalo', 'campana', 'galleta', 'pinguino',
            'angel', 'copo', 'vela', 'pinata', 'tamal', 'chocolate', 'oso_polar', 'calcetin', 'dulce', 'bufanda',
            'fuegos', 'confeti', 'mono', 'pastel', 'paloma',
        ],
        'magia' => [
            'mago', 'lechuza', 'varita', 'escoba', 'castillo', 'dragon', 'gato_negro', 'bola_cristal', 'pocion', 'libro',
            'serpiente', 'leon', 'tejon', 'aguila', 'rayo',
        ],
        'fantasia' => [
            'princesa', 'principe', 'hada', 'sirena', 'genio', 'unicornio', 'castillo', 'corona', 'zapatilla', 'manzana',
            'rosa', 'raton', 'pez', 'calabaza', 'estrella_fugaz',
        ],
        'galaxia' => [
            'astronauta', 'cohete', 'alien', 'robot', 'ovni', 'planeta', 'luna', 'cometa', 'satelite', 'estrella_brillante',
            'telescopio', 'invasor', 'ninja', 'linterna', 'tierra',
        ],
        'heroes' => [
            'superheroe', 'escudo', 'martillo', 'rayo', 'arana', 'pantera', 'hormiga', 'arco', 'mapache', 'arbol_viviente',
            'gema', 'guantelete', 'biceps', 'robot', 'fuego',
        ],
        'dinos' => [
            'trex', 'saurio', 'huevo', 'hueso', 'volcan', 'palmera', 'helecho', 'cocodrilo', 'tortuga', 'roca',
            'diente', 'pluma', 'cometa', 'lupa', 'ave',
        ],
    ];

    /**
     * Para las vistas: clave => [nombre, url de la imagen].
     * Con $tema, solo los de ese tema (lo que elige el jugador); sin él, todos (la TV debe poder dibujar cualquiera).
     *
     * @return array<string, array{nombre: string, url: string}>
     */
    public static function avatares(?string $tema = null): array
    {
        $claves = $tema === null
            ? array_keys(self::AVATARES)
            : [Temas::datos($tema)['logo'], ...self::AVATARES_POR_TEMA[Temas::datos($tema)['avatares']]];

        return collect($claves)
            ->mapWithKeys(fn ($clave) => [$clave => ['nombre' => self::AVATARES[$clave], 'url' => asset("avatares/$clave.svg")]])
            ->all();
    }

    /** @var array<int, Collection<int, Pregunta>> */
    private array $preguntas = [];

    /**
     * Puntos de una respuesta correcta: 1000 al instante, 500 en el último segundo.
     */
    public static function puntos(int $ms, int $tiempoSeg): int
    {
        $total = max(1, $tiempoSeg * 1000);
        $t = max(0, min($ms, $total));

        return (int) round(1000 * (1 - $t / (2 * $total)));
    }

    public function ahoraMs(): int
    {
        return (int) now()->getTimestampMs();
    }

    /**
     * @param  bool  $dificil  Modo anti copia: cada celular ve las opciones en otro orden y con otros colores.
     */
    public function crear(Quiz $quiz, string $modo, bool $dificil = false): Partida
    {
        if (! $quiz->preguntas()->exists()) {
            throw new JuegoException('El quiz no tiene preguntas.');
        }

        $partida = $quiz->partidas()->create([
            'pin' => $this->pinLibre(),
            'canal' => bin2hex(random_bytes(12)),
            'modo' => $modo,
            'modo_dificil' => $dificil,
            'estado' => 'espera',
            'fase' => 'espera',
            'orden_preguntas' => $quiz->orden_aleatorio ? $this->barajar($quiz) : null,
        ]);

        $this->publicar($partida);

        return $partida->fresh();
    }

    public function activaPorPin(string $pin): ?Partida
    {
        return Partida::where('pin', $pin)->where('estado', '!=', 'terminada')->latest('id')->first();
    }

    public function unir(Partida $partida, string $apodo, string $avatar): Jugador
    {
        $apodo = trim(preg_replace('/\s+/u', ' ', $apodo));

        if ($apodo === '') {
            throw new JuegoException('Escribe un apodo.');
        }
        if (! array_key_exists($avatar, self::AVATARES)) {
            throw new JuegoException('Elige un avatar de la lista.');
        }
        if ($partida->fase === 'podio') {
            throw new JuegoException('La partida ya terminó.', 409);
        }
        if ($partida->jugadores()->count() >= config('kuiz.max_jugadores')) {
            throw new JuegoException('La partida está llena.', 409);
        }

        $ocupado = 'Ese nombre ya está en uso. Elige otro.';
        if ($partida->jugadores()->whereRaw('LOWER(apodo) = ?', [mb_strtolower($apodo)])->exists()) {
            throw new JuegoException($ocupado);
        }

        try {
            $jugador = $partida->jugadores()->create([
                'apodo' => $apodo,
                'avatar' => $avatar,
                // En modo equipos cada celular es un equipo.
                'equipo' => $partida->modo === 'equipos' ? $apodo : null,
                'token_reconexion' => bin2hex(random_bytes(32)),
            ]);
        } catch (QueryException) {
            // Otro jugador ganó el mismo apodo en el mismo instante.
            throw new JuegoException($ocupado);
        }

        $this->publicar($partida);

        return $jugador;
    }

    public function responder(Jugador $jugador, int $n, string $color): void
    {
        DB::transaction(function () use ($jugador, $n, $color) {
            $partida = Partida::lockForUpdate()->findOrFail($jugador->partida_id);

            if ($partida->fase !== 'pregunta' || $partida->pregunta_orden !== $n) {
                throw new JuegoException('La pregunta ya cerró.', 409);
            }

            $pregunta = $this->pregunta($partida, $n);
            $ms = $this->ahoraMs() - $partida->pregunta_inicio_ms;

            if ($ms > $pregunta->tiempo_seg * 1000 + config('kuiz.gracia_ms')) {
                throw new JuegoException('Se acabó el tiempo.', 409);
            }

            $opcion = $pregunta->opciones->firstWhere('color', $color)
                ?? throw new JuegoException('Esa opción no existe en esta pregunta.');

            if (Respuesta::where('jugador_id', $jugador->id)->where('pregunta_id', $pregunta->id)->exists()) {
                throw new JuegoException('Ya respondiste esta pregunta.', 409);
            }

            $puntos = $opcion->es_correcta ? self::puntos($ms, $pregunta->tiempo_seg) : 0;

            Respuesta::create([
                'jugador_id' => $jugador->id,
                'pregunta_id' => $pregunta->id,
                'opcion_id' => $opcion->id,
                'ms_respuesta' => max(0, $ms),
                'puntos' => $puntos,
            ]);

            if ($puntos > 0) {
                Jugador::whereKey($jugador->id)->increment('puntos', $puntos);
            }

            // Si ya respondieron todos, se cierra la pregunta sin esperar al reloj.
            if ($this->respondidos($partida, $pregunta) >= $partida->jugadores()->count()) {
                $partida->fase = 'resultado';
                $partida->save();
            }

            $this->publicar($partida);
        });
    }

    /**
     * Pasa a la siguiente fase solo si la partida sigue en $desde.
     * Así un doble clic o el reloj y el botón al mismo tiempo no se saltan una fase.
     */
    public function avanzar(Partida $partida, string $desde, bool $saltarRanking = false): Partida
    {
        DB::transaction(function () use ($partida, $desde, $saltarRanking) {
            $p = Partida::lockForUpdate()->findOrFail($partida->id);

            if ($p->fase !== $desde) {
                return;
            }

            $total = $this->preguntas($p)->count();

            switch ($p->fase) {
                case 'espera':
                    if (! $p->jugadores()->exists()) {
                        throw new JuegoException('Espera a que entre al menos un jugador.');
                    }
                    $p->estado = 'jugando';
                    $p->iniciada_at = now();
                    $this->iniciarPregunta($p, 1);
                    break;

                case 'pregunta':
                    $p->fase = 'resultado';
                    break;

                case 'resultado':
                    // El anfitrión elige: ver el top 5 o pasar directo a la siguiente pregunta.
                    if ($p->pregunta_orden >= $total) {
                        $this->finalizar($p);
                    } elseif ($saltarRanking) {
                        $this->iniciarPregunta($p, $p->pregunta_orden + 1);
                    } else {
                        $p->fase = 'ranking';
                    }
                    break;

                case 'ranking':
                    $this->iniciarPregunta($p, $p->pregunta_orden + 1);
                    break;
            }

            $p->save();
            $this->publicar($p);
        });

        return $partida->fresh();
    }

    public function terminar(Partida $partida): Partida
    {
        DB::transaction(function () use ($partida) {
            $p = Partida::lockForUpdate()->findOrFail($partida->id);

            if ($p->fase !== 'podio') {
                $this->finalizar($p);
                $p->save();
                $this->publicar($p);
            }
        });

        return $partida->fresh();
    }

    /**
     * Estado público de la partida, el mismo que va en el JSON.
     */
    public function estado(Partida $p): array
    {
        $preguntas = $this->preguntas($p);

        $estado = [
            'v' => $p->version,
            'fase' => $p->fase,
            'modo' => $p->modo,
            // Modo difícil: la TV muestra las opciones neutras y cada celular las baraja por su cuenta.
            'dificil' => (bool) $p->modo_dificil,
            'titulo' => $p->quiz->titulo,
            'tema' => $p->quiz->tema,
            'total' => $preguntas->count(),
            'jugadores' => $p->jugadores()->count(),
            // Los últimos en entrar, para que la pantalla grande avise de quien llega tarde.
            'ultimos' => $p->jugadores()->latest('id')->limit(3)->get(['id', 'apodo', 'avatar'])
                ->map(fn ($j) => ['id' => $j->id, 'a' => $j->apodo, 'v' => $j->avatar])->values()->all(),
        ];

        if ($p->fase === 'espera') {
            $estado['lobby'] = $p->jugadores()->latest('id')->limit(60)->get(['apodo', 'avatar'])
                ->map(fn ($j) => ['a' => $j->apodo, 'v' => $j->avatar])->values()->all();
        }

        if (in_array($p->fase, ['pregunta', 'resultado'], true)) {
            $q = $this->pregunta($p, $p->pregunta_orden);

            $estado['pregunta'] = [
                'n' => $p->pregunta_orden,
                'texto' => $q->texto,
                'tipo' => $q->tipo,
                'imagen' => $q->imagen_url ? Storage::disk('public')->url($q->imagen_url) : null,
                'tiempo' => $q->tiempo_seg,
                'inicio' => $p->pregunta_inicio_ms,
                'fin' => $p->pregunta_inicio_ms + $q->tiempo_seg * 1000,
            ];
            $estado['opciones'] = $q->opciones->map(fn ($o) => ['c' => $o->color, 't' => $o->texto])->values()->all();
            $estado['respondidos'] = $this->respondidos($p, $q);

            // La respuesta correcta solo sale cuando la pregunta ya cerró.
            if ($p->fase === 'resultado') {
                $conteo = DB::table('respuestas')
                    ->join('opciones', 'opciones.id', '=', 'respuestas.opcion_id')
                    ->join('jugadores', 'jugadores.id', '=', 'respuestas.jugador_id')
                    ->where('jugadores.partida_id', $p->id)
                    ->where('respuestas.pregunta_id', $q->id)
                    ->groupBy('opciones.color')
                    ->select('opciones.color', DB::raw('count(*) as n'))
                    ->pluck('n', 'color');

                $estado['resultado'] = [
                    'correcta' => $q->opciones->firstWhere('es_correcta', true)?->color,
                    'conteo' => $q->opciones->mapWithKeys(fn ($o) => [$o->color => (int) ($conteo[$o->color] ?? 0)])->all(),
                ];
            }
        }

        if (in_array($p->fase, ['ranking', 'podio'], true)) {
            $estado['pregunta'] = ['n' => $p->pregunta_orden];
            $estado['top'] = $p->jugadores()->orderByDesc('puntos')->orderBy('id')->limit(5)->get(['apodo', 'avatar', 'puntos'])
                ->map(fn ($j) => ['a' => $j->apodo, 'v' => $j->avatar, 'p' => $j->puntos])->values()->all();
        }

        return $estado;
    }

    /**
     * Lo que ve cada jugador de sí mismo. Mientras la pregunta está abierta no revela
     * los puntos de esa pregunta, para que nadie sepa si acertó y se lo diga a otros.
     */
    public function yo(Jugador $jugador): array
    {
        $jugador->refresh();
        $p = $jugador->partida;
        $puntos = $jugador->puntos;
        $ultima = null;

        if ($p->pregunta_orden) {
            $q = $this->pregunta($p, $p->pregunta_orden);
            $r = Respuesta::where('jugador_id', $jugador->id)->where('pregunta_id', $q->id)->first();

            if ($p->fase === 'pregunta') {
                $puntos -= $r?->puntos ?? 0;
                $ultima = ['n' => $p->pregunta_orden, 'respondio' => (bool) $r];
            } else {
                $ultima = [
                    'n' => $p->pregunta_orden,
                    'respondio' => (bool) $r,
                    'correcta' => $r !== null && $r->puntos > 0,
                    'puntos' => $r?->puntos ?? 0,
                ];
            }
        }

        return [
            'apodo' => $jugador->apodo,
            'avatar' => $jugador->avatar,
            'puntos' => $puntos,
            'lugar' => $p->fase === 'pregunta' ? null : $p->jugadores()->where('puntos', '>', $puntos)->count() + 1,
            'jugadores' => $p->jugadores()->count(),
            'ultima' => $ultima,
        ];
    }

    public function urlEstado(Partida $p): string
    {
        return asset(config('kuiz.url_estado').'/'.$p->canal.'.json');
    }

    public function rutaEstado(Partida $p): string
    {
        return config('kuiz.ruta_estado').DIRECTORY_SEPARATOR.$p->canal.'.json';
    }

    public function borrarEstado(Partida $p): void
    {
        File::delete($this->rutaEstado($p));
    }

    /**
     * Escribe el JSON con la partida bloqueada, así dos escrituras nunca se cruzan
     * y la última versión siempre es la que queda.
     */
    public function publicar(Partida $partida): void
    {
        DB::transaction(function () use ($partida) {
            $p = Partida::lockForUpdate()->findOrFail($partida->id);
            $p->increment('version');
            $this->escribir($this->rutaEstado($p), $this->estado($p));
        });
    }

    private function escribir(string $destino, array $estado): void
    {
        File::ensureDirectoryExists(dirname($destino));

        // Se escribe a un temporal y se renombra: nadie lee nunca un JSON a medias.
        $temporal = $destino.'.'.bin2hex(random_bytes(4)).'.tmp';
        file_put_contents($temporal, json_encode($estado, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));

        // En Windows el renombrado falla si Apache tiene el archivo abierto en ese instante.
        for ($intento = 0; $intento < 10; $intento++) {
            if (@rename($temporal, $destino)) {
                return;
            }
            usleep(20_000);
        }

        @unlink($temporal);
        throw new RuntimeException("No se pudo escribir el estado en $destino");
    }

    private function iniciarPregunta(Partida $p, int $n): void
    {
        $p->fase = 'pregunta';
        $p->pregunta_orden = $n;
        $p->pregunta_inicio_ms = $this->ahoraMs();
    }

    private function finalizar(Partida $p): void
    {
        $p->fase = 'podio';
        $p->estado = 'terminada';
        $p->terminada_at = now();
    }

    private function respondidos(Partida $p, Pregunta $q): int
    {
        return Respuesta::where('pregunta_id', $q->id)->whereIn('jugador_id', $p->jugadores()->select('id'))->count();
    }

    /**
     * Ids de las preguntas del quiz en orden al azar. Con 2 o más preguntas nunca repite el orden de la
     * última partida del mismo quiz, para que quien juega de nuevo vea las preguntas en otra secuencia.
     *
     * @return list<int>
     */
    private function barajar(Quiz $quiz): array
    {
        $ids = $quiz->preguntas()->pluck('id')->all();
        $anterior = $quiz->partidas()->latest('id')->value('orden_preguntas');

        for ($intento = 0; $intento < 10; $intento++) {
            shuffle($ids);
            if (count($ids) < 2 || $ids !== $anterior) {
                break;
            }
        }

        return $ids;
    }

    /**
     * Preguntas de la partida en el orden en que se juegan: el que se barajó al crearla,
     * o el del editor si el quiz no es aleatorio. Se calcula una vez por partida y petición.
     *
     * @return Collection<int, Pregunta>
     */
    private function preguntas(Partida $p): Collection
    {
        return $this->preguntas[$p->id] ??= $this->ordenar(
            Pregunta::where('quiz_id', $p->quiz_id)
                ->orderBy('orden')
                ->with(['opciones' => fn ($q) => $q->orderBy('id')])
                ->get(),
            $p->orden_preguntas,
        );
    }

    /**
     * Si se borró una pregunta durante la partida, su id sobra y se ignora; si se agregó una, va al final.
     *
     * @param  Collection<int, Pregunta>  $todas  en el orden del editor
     * @param  list<int>|null  $orden
     * @return Collection<int, Pregunta>
     */
    private function ordenar(Collection $todas, ?array $orden): Collection
    {
        if (! $orden) {
            return $todas->values();
        }

        $posicion = array_flip($orden);

        return $todas->sortBy(fn (Pregunta $q) => $posicion[$q->id] ?? PHP_INT_MAX)->values();
    }

    private function pregunta(Partida $p, int $n): Pregunta
    {
        return $this->preguntas($p)->get($n - 1) ?? throw new JuegoException('La pregunta no existe.', 404);
    }

    private function pinLibre(): string
    {
        for ($intento = 0; $intento < 50; $intento++) {
            $pin = (string) random_int(100000, 999999);
            if (! Partida::where('pin', $pin)->where('estado', '!=', 'terminada')->exists()) {
                return $pin;
            }
        }

        throw new JuegoException('No hay PIN libre. Intenta de nuevo.', 503);
    }
}
