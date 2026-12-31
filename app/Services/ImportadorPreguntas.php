<?php

namespace App\Services;

use App\Http\Requests\PreguntaRequest;
use App\Models\Quiz;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Reader\XLSX\Options as LectorOpciones;
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Writer\XLSX\Options as EscritorOpciones;
use OpenSpout\Writer\XLSX\Writer;

/**
 * Lee un .xlsx con preguntas, lo valida completo y lo guarda con las mismas reglas del editor.
 * Todo o nada: si una sola fila tiene error, no se guarda nada.
 */
class ImportadorPreguntas
{
    public const HOJA = 'Preguntas';

    public const MAX_PREGUNTAS = 200;

    /** Tope de filas que se leen del archivo, vacías incluidas. */
    public const MAX_FILAS = 1000;

    public const MAX_COLUMNAS = 10;

    private const ENCABEZADOS = [
        'pregunta' => 'texto',
        'tipo' => 'tipo',
        'opcion1' => 'o0', 'opcion2' => 'o1', 'opcion3' => 'o2', 'opcion4' => 'o3',
        'correcta' => 'correcta', 'respuestacorrecta' => 'correcta', 'respuesta' => 'correcta',
        'tiempo' => 'tiempo', 'tiempos' => 'tiempo', 'tiemposeg' => 'tiempo', 'tiempoenseg' => 'tiempo',
        'tiempoensegundos' => 'tiempo', 'segundos' => 'tiempo',
    ];

    /**
     * @return array{preguntas: list<array{texto: string, tipo: string, tiempo_seg: int, opciones: list<array{texto: string, es_correcta: bool, color: string}>}>, errores: list<string>}
     */
    public function leer(string $ruta): array
    {
        $filas = $this->filas($ruta);
        if (isset($filas['error'])) {
            return ['preguntas' => [], 'errores' => [$filas['error']]];
        }

        // Encabezado: la primera fila (de las 10 primeras) que tenga la columna "Pregunta".
        $mapa = null;
        $filaEncabezado = 0;
        foreach (array_slice($filas, 0, 10, true) as $n => $celdas) {
            $candidato = [];
            foreach ($celdas as $i => $valor) {
                $clave = self::ENCABEZADOS[$this->normalizar($valor)] ?? null;
                if ($clave !== null && ! isset($candidato[$clave])) {
                    $candidato[$clave] = $i;
                }
            }
            if (isset($candidato['texto'])) {
                $mapa = $candidato;
                $filaEncabezado = $n;
                break;
            }
        }
        if ($mapa === null || ! isset($mapa['correcta'])) {
            return ['preguntas' => [], 'errores' => ['No encuentro las columnas "Pregunta" y "Correcta". Usa la plantilla y llena la hoja "'.self::HOJA.'".']];
        }

        $preguntas = [];
        $errores = [];
        foreach ($filas as $n => $celdas) {
            if ($n <= $filaEncabezado) {
                continue;
            }
            $dato = fn (string $clave) => isset($mapa[$clave]) ? ($celdas[$mapa[$clave]] ?? '') : '';
            $opciones = array_map(fn ($k) => $dato($k), ['o0', 'o1', 'o2', 'o3']);
            if ($dato('texto') === '' && $dato('correcta') === '' && implode('', $opciones) === '') {
                continue; // fila vacía
            }
            $resultado = $this->fila($dato('texto'), $dato('tipo'), $opciones, $dato('correcta'), $dato('tiempo'));
            if (is_string($resultado)) {
                $errores[] = "Fila $n: $resultado";
            } else {
                $preguntas[] = $resultado;
            }
        }

        if ($errores === [] && $preguntas === []) {
            $errores[] = 'El archivo no tiene preguntas. Llénalo a partir de la fila 2 de la hoja "'.self::HOJA.'".';
        }
        if ($errores === [] && count($preguntas) > self::MAX_PREGUNTAS) {
            $errores[] = 'Máximo '.self::MAX_PREGUNTAS.' preguntas por archivo. Este trae '.count($preguntas).'.';
        }

        return ['preguntas' => $errores === [] ? $preguntas : [], 'errores' => $errores];
    }

    /**
     * Guarda igual que el editor. Con $reemplazar borra antes las preguntas actuales del quiz.
     *
     * @param  list<array{texto: string, tipo: string, tiempo_seg: int, opciones: list<array>}>  $preguntas
     */
    public function guardar(Quiz $quiz, array $preguntas, bool $reemplazar = false): int
    {
        DB::transaction(function () use ($quiz, $preguntas, $reemplazar) {
            if ($reemplazar) {
                foreach ($quiz->preguntas()->get() as $vieja) {
                    if ($vieja->imagen_url) {
                        Storage::disk('public')->delete($vieja->imagen_url);
                    }
                    $vieja->delete();
                }
            }
            $orden = $quiz->preguntas()->max('orden') ?? 0;
            foreach ($preguntas as $datos) {
                $pregunta = $quiz->preguntas()->create([
                    'texto' => $datos['texto'],
                    'tipo' => $datos['tipo'],
                    'tiempo_seg' => $datos['tiempo_seg'],
                    'orden' => ++$orden,
                ]);
                $pregunta->opciones()->createMany($datos['opciones']);
            }
        });

        return count($preguntas);
    }

    /**
     * Crea la plantilla en un archivo temporal y devuelve su ruta.
     * Hojas: Instrucciones, Ejemplo (ya llena) y Preguntas (vacía, la que se importa).
     */
    public function plantilla(): string
    {
        $ruta = tempnam(sys_get_temp_dir(), 'kuiz');
        $opciones = new EscritorOpciones;
        $opciones->setColumnWidth(60, 1);
        $opciones->setColumnWidth(18, 2);
        $opciones->setColumnWidthForRange(28, 3, 6);
        $opciones->setColumnWidth(16, 7);
        $escritor = new Writer($opciones);
        $escritor->openToFile($ruta);
        $negritas = (new Style)->setFontBold();

        $escritor->getCurrentSheet()->setName('Instrucciones');
        $instrucciones = [
            ['Cómo llenar la plantilla'],
            ['1. Escribe tus preguntas en la hoja "'.self::HOJA.'", una por fila, desde la fila 2. No cambies los encabezados.'],
            ['2. La hoja "Ejemplo" muestra cómo se llena. Esa hoja no se importa.'],
            ['3. Pregunta: hasta 300 caracteres. Opciones: hasta 150 caracteres cada una.'],
            ['4. Tipo: "Opción múltiple" o "Verdadero/Falso". Si lo dejas vacío, se toma Verdadero/Falso cuando no hay opciones.'],
            ['5. Opción múltiple: llena de 2 a 4 opciones, sin dejar huecos entre ellas.'],
            ['6. Correcta: en opción múltiple el número de la opción (1 a 4), su letra (A a D) o el texto exacto. En Verdadero/Falso escribe Verdadero o Falso.'],
            ['7. Tiempo en segundos: 5, 10, 20, 30, 60, 90 o 120. Vacío = 20 en opción múltiple y 10 en Verdadero/Falso.'],
            ['8. Máximo '.self::MAX_PREGUNTAS.' preguntas por archivo. Si una fila tiene error no se importa nada y se te dice qué fila corregir.'],
            ['9. Las imágenes no se importan. Agrégalas después desde el editor de cada pregunta.'],
            ['10. Guarda como .xlsx y súbelo en "Importar de Excel".'],
        ];
        foreach ($instrucciones as $i => $fila) {
            $escritor->addRow(Row::fromValues($fila, $i === 0 ? $negritas : null));
        }

        $encabezado = ['Pregunta', 'Tipo', 'Opción 1', 'Opción 2', 'Opción 3', 'Opción 4', 'Correcta', 'Tiempo'];
        $escritor->addNewSheetAndMakeItCurrent()->setName('Ejemplo');
        $escritor->addRow(Row::fromValues($encabezado, $negritas));
        foreach ($this->ejemplos() as $fila) {
            $escritor->addRow(Row::fromValues($fila));
        }

        $escritor->addNewSheetAndMakeItCurrent()->setName(self::HOJA);
        $escritor->addRow(Row::fromValues($encabezado, $negritas));
        $escritor->close();

        return $ruta;
    }

    /** Filas de la hoja de ejemplo; también las usan las pruebas. */
    public function ejemplos(): array
    {
        return [
            ['¿Qué se rompe en una posada?', 'Opción múltiple', 'La piñata', 'Un plato', 'Un vaso', '', 1, 20],
            ['¿Cuántos días dura la Navidad según el calendario litúrgico?', 'Opción múltiple', '12', '40', '8', '3', 'A', 30],
            ['¿Cuál es la capital de México?', 'Opción múltiple', 'Guadalajara', 'Ciudad de México', 'Monterrey', '', 'Ciudad de México', ''],
            ['El chocolate se originó en Mesoamérica.', 'Verdadero/Falso', '', '', '', '', 'Verdadero', 10],
            ['Los tamales se envuelven en hoja de plátano en todo el país.', '', '', '', '', '', 'Falso', ''],
        ];
    }

    /**
     * Valida una fila. Devuelve la pregunta lista para guardar o el texto del error.
     *
     * @param  list<string>  $opciones
     */
    private function fila(string $texto, string $tipo, array $opciones, string $correcta, string $tiempo): array|string
    {
        if ($texto === '') {
            return 'falta la pregunta.';
        }
        if (mb_strlen($texto) > 300) {
            return 'la pregunta pasa de 300 caracteres.';
        }

        $clave = $this->normalizar($tipo);
        if ($clave === '') {
            $esVf = implode('', $opciones) === '';
        } elseif (in_array($clave, ['verdaderofalso', 'verdaderoofalso', 'vf', 'vof', 'truefalse', 'tf'], true)) {
            $esVf = true;
        } elseif (in_array($clave, ['opcionmultiple', 'multiple', 'opciones', 'om'], true)) {
            $esVf = false;
        } else {
            return 'el tipo "'.$tipo.'" no existe. Usa "Opción múltiple" o "Verdadero/Falso".';
        }

        $tiempoSeg = $esVf ? 10 : 20;
        if ($tiempo !== '') {
            if (! preg_match('/^(\d{1,3})(\s*(s|seg|segundos))?$/i', $tiempo, $m) || ! in_array((int) $m[1], PreguntaRequest::TIEMPOS, true)) {
                return 'el tiempo "'.$tiempo.'" no es válido. Usa '.implode(', ', PreguntaRequest::TIEMPOS).'.';
            }
            $tiempoSeg = (int) $m[1];
        }

        if ($esVf) {
            if (implode('', $opciones) !== '') {
                return 'una pregunta de Verdadero/Falso no lleva opciones. Déjalas vacías o cambia el tipo a Opción múltiple.';
            }
            $r = $this->normalizar($correcta);
            $indice = match (true) {
                in_array($r, ['verdadero', 'v', 'true', 'cierto'], true) => 0,
                in_array($r, ['falso', 'f', 'false'], true) => 1,
                default => null,
            };
            if ($indice === null) {
                return 'en Verdadero/Falso la respuesta correcta debe ser "Verdadero" o "Falso".';
            }

            return [
                'texto' => $texto,
                'tipo' => 'verdadero_falso',
                'tiempo_seg' => $tiempoSeg,
                'opciones' => [
                    ['texto' => 'Verdadero', 'es_correcta' => $indice === 0, 'color' => 'azul'],
                    ['texto' => 'Falso', 'es_correcta' => $indice === 1, 'color' => 'rojo'],
                ],
            ];
        }

        foreach ($opciones as $i => $opcion) {
            if (mb_strlen($opcion) > 150) {
                return 'la opción '.($i + 1).' pasa de 150 caracteres.';
            }
        }
        $llenas = array_keys(array_filter($opciones, fn ($o) => $o !== ''));
        if (count($llenas) < 2) {
            return 'escribe al menos 2 opciones.';
        }
        if ($llenas !== range(0, count($llenas) - 1)) {
            return 'hay una opción vacía entre otras. Llena las opciones en orden, sin huecos.';
        }

        $indice = $this->indiceCorrecta($correcta, $opciones);
        if ($indice === null) {
            return 'no entiendo la respuesta correcta "'.$correcta.'". Usa el número (1 a 4), la letra (A a D) o el texto exacto de una opción.';
        }
        if (($opciones[$indice] ?? '') === '') {
            return 'la respuesta correcta apunta a una opción vacía.';
        }

        $lista = [];
        foreach ($opciones as $i => $opcion) {
            if ($opcion !== '') {
                $lista[] = ['texto' => $opcion, 'es_correcta' => $i === $indice, 'color' => PreguntaRequest::COLORES[$i]];
            }
        }

        return ['texto' => $texto, 'tipo' => 'opcion_multiple', 'tiempo_seg' => $tiempoSeg, 'opciones' => $lista];
    }

    /** @param list<string> $opciones */
    private function indiceCorrecta(string $correcta, array $opciones): ?int
    {
        if (preg_match('/^[1-4]$/', $correcta)) {
            return (int) $correcta - 1;
        }
        if (preg_match('/^[a-d]$/i', $correcta)) {
            return ord(strtolower($correcta)) - ord('a');
        }
        $buscada = $this->normalizar($correcta);
        $coinciden = array_keys(array_filter($opciones, fn ($o) => $o !== '' && $this->normalizar($o) === $buscada));

        return count($coinciden) === 1 ? $coinciden[0] : null;
    }

    private function normalizar(string $texto): string
    {
        return preg_replace('/[^a-z0-9]/', '', strtolower(Str::ascii($texto))) ?? '';
    }

    /**
     * Celdas de texto por fila, con el número de fila real de Excel como llave.
     *
     * @return array<int, list<string>>|array{error: string}
     */
    private function filas(string $ruta): array
    {
        $opciones = new LectorOpciones;
        $opciones->SHOULD_PRESERVE_EMPTY_ROWS = true; // así el número de fila coincide con el de Excel
        $lector = new Reader($opciones);

        try {
            $lector->open($ruta);
            $hoja = null;
            foreach ($lector->getSheetIterator() as $candidata) {
                $hoja ??= $candidata;
                if (mb_strtolower($candidata->getName()) === mb_strtolower(self::HOJA)) {
                    $hoja = $candidata;
                    break;
                }
            }
            if ($hoja === null) {
                return ['error' => 'El archivo no tiene hojas.'];
            }

            $filas = [];
            $n = 0;
            foreach ($hoja->getRowIterator() as $fila) {
                if (++$n > self::MAX_FILAS) {
                    return ['error' => 'El archivo tiene demasiadas filas (máximo '.self::MAX_FILAS.'). Divídelo en varios.'];
                }
                $filas[$n] = array_map(
                    fn ($v) => $this->celda($v),
                    array_slice($fila->toArray(), 0, self::MAX_COLUMNAS),
                );
            }
            $lector->close();

            return $filas;
        } catch (\Throwable) {
            return ['error' => 'No pude leer el archivo. Guárdalo como .xlsx (Libro de Excel) y vuelve a intentar.'];
        }
    }

    private function celda(mixed $valor): string
    {
        if ($valor instanceof DateTimeInterface) {
            $valor = $valor->format('Y-m-d H:i');
        } elseif (is_float($valor) && floor($valor) === $valor && abs($valor) < 1e15) {
            $valor = (int) $valor;
        } elseif (is_bool($valor)) {
            $valor = $valor ? 'Verdadero' : 'Falso';
        }
        $texto = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', (string) $valor) ?? '';

        return trim($texto);
    }
}
