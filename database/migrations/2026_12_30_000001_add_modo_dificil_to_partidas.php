<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Modo difícil (anti copia): lo elige el anfitrión al iniciar cada partida.
 * En ese modo cada celular ve las opciones en otro orden y con otros colores (pastel, sin forma),
 * así que "es el azul" no sirve para nadie más. Lo baraja el celular; el servidor solo guarda y publica el interruptor.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('partidas', function (Blueprint $table) {
            $table->boolean('modo_dificil')->default(false)->after('modo');
        });
    }

    public function down(): void
    {
        Schema::table('partidas', function (Blueprint $table) {
            $table->dropColumn('modo_dificil');
        });
    }
};
