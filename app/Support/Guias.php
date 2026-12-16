<?php

namespace App\Support;

use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Guías de uso. La fuente es el Markdown de docs/manual; de ahí salen la página /guia,
 * los HTML estáticos de public/guias (los abre el pop-up del jugador) y los PDF.
 * Para regenerar capturas, HTML y PDF: npm run guias.
 */
class Guias
{
    public const DOCUMENTOS = [
        'guia-rapida' => ['archivo' => 'docs/manual/guia-rapida.md', 'titulo' => 'Cómo jugar Kuiz'],
        'manual-anfitrion' => ['archivo' => 'docs/manual/manual-completo.md', 'titulo' => 'Manual del anfitrión'],
    ];

    /** Así escriben las imágenes los .md, para que también se vean en GitHub. */
    private const IMAGENES_MD = '../../public/guias/img/';

    public static function titulo(string $doc): string
    {
        return self::documento($doc)['titulo'];
    }

    /**
     * HTML del documento, sin su título "# ..." (lo pone la plantilla).
     * $imagenes es la ruta donde quedan las capturas, terminada en "/".
     */
    public static function html(string $doc, string $imagenes): string
    {
        $md = file_get_contents(base_path(self::documento($doc)['archivo']));
        $md = preg_replace('/\A\s*# .*\R/u', '', $md, 1);

        $html = Str::markdown($md, ['html_input' => 'strip', 'allow_unsafe_links' => false]);

        return str_replace(self::IMAGENES_MD, $imagenes, $html);
    }

    private static function documento(string $doc): array
    {
        return self::DOCUMENTOS[$doc] ?? throw new InvalidArgumentException("Guía desconocida: $doc");
    }
}