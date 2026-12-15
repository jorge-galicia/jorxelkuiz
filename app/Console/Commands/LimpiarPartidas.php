<?php

namespace App\Console\Commands;

use App\Models\Jugador;
use App\Models\Partida;
use App\Services\PartidaService;
use Illuminate\Console\Command;

/**
 * Borra jugadores y respuestas viejos, cierra partidas abandonadas y borra sus JSON.
 * Se programa a diario; en cPanel necesita el cron de `php artisan schedule:run`.
 */
class LimpiarPartidas extends Command
{
    protected $signature = 'kuiz:limpiar';

    protected $description = 'Borra jugadores y respuestas de más de 30 días y cierra partidas abandonadas';

    public function handle(PartidaService $juego): int
    {
        $limite = now()->subDays(config('kuiz.dias_retencion'));

        // Las respuestas se borran en cascada con su jugador.
        $jugadores = Jugador::where('created_at', '<', $limite)->delete();

        $abandonadas = Partida::where('estado', '!=', 'terminada')
            ->where('updated_at', '<', now()->subDay())
            ->update(['estado' => 'terminada', 'fase' => 'podio', 'terminada_at' => now()]);

        $archivos = 0;
        Partida::where('estado', 'terminada')->where('updated_at', '<', now()->subDay())->whereNotNull('canal')
            ->each(function (Partida $p) use ($juego, &$archivos) {
                if (is_file($juego->rutaEstado($p))) {
                    $juego->borrarEstado($p);
                    $archivos++;
                }
            });

        $this->info("Jugadores borrados: $jugadores · Partidas abandonadas cerradas: $abandonadas · JSON borrados: $archivos");

        return self::SUCCESS;
    }
}
