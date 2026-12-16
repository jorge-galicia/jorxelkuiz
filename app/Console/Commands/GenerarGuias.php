<?php

namespace App\Console\Commands;

use App\Support\Guias;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/**
 * Escribe public/guias/<guía>.html desde docs/manual. Usa rutas relativas para que funcione
 * igual en local (/jorxelkuiz/public/guias) y en el dominio (/guias). Los PDF los imprime
 * scripts/generar-guias.mjs a partir de estos HTML.
 */
class GenerarGuias extends Command
{
    protected $signature = 'kuiz:guias';

    protected $description = 'Genera los HTML estáticos de las guías en public/guias';

    public function handle(): int
    {
        File::ensureDirectoryExists(public_path('guias'));

        foreach (array_keys(Guias::DOCUMENTOS) as $doc) {
            $html = view('guias.documento', [
                'titulo' => Guias::titulo($doc),
                'contenido' => Guias::html($doc, 'img/'),
                'logo' => '../marca/kuiz-login.svg',
                'enLinea' => false,
            ])->render();

            File::put(public_path("guias/$doc.html"), $html);
            $this->line("public/guias/$doc.html");
        }

        return self::SUCCESS;
    }
}