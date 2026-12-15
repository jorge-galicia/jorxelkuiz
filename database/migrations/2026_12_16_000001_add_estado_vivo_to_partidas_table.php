<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Estado vivo de la partida. En cPanel no hay Redis, así que vive en la fila de la partida
 * y se publica a un JSON estático en cada cambio.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('partidas', function (Blueprint $table) {
            // Nombre del JSON público; aleatorio para que no se pueda adivinar recorriendo PINs.
            $table->char('canal', 24)->nullable()->unique()->after('pin');
            $table->string('fase', 12)->default('espera')->after('estado');
            $table->unsignedSmallInteger('pregunta_orden')->nullable()->after('fase');
            $table->unsignedBigInteger('pregunta_inicio_ms')->nullable()->after('pregunta_orden');
            $table->unsignedInteger('version')->default(0)->after('pregunta_inicio_ms');
        });
    }

    public function down(): void
    {
        Schema::table('partidas', function (Blueprint $table) {
            $table->dropUnique(['canal']);
            $table->dropColumn(['canal', 'fase', 'pregunta_orden', 'pregunta_inicio_ms', 'version']);
        });
    }
};
