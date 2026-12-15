<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('partidas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quiz_id')->constrained()->cascadeOnDelete();
            $table->char('pin', 6);
            $table->enum('estado', ['espera', 'jugando', 'terminada'])->default('espera');
            $table->enum('modo', ['individual', 'equipos'])->default('individual');
            $table->timestamp('iniciada_at')->nullable();
            $table->timestamp('terminada_at')->nullable();
            $table->timestamps();

            // El PIN solo debe ser único entre partidas activas; se valida en la app.
            $table->index(['pin', 'estado']);
        });

        Schema::create('jugadores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('partida_id')->constrained()->cascadeOnDelete();
            $table->string('apodo', 20);
            $table->string('avatar', 30);
            $table->string('equipo', 30)->nullable();
            $table->char('token_reconexion', 64)->unique();
            $table->unsignedInteger('puntos')->default(0);
            $table->timestamps();

            $table->unique(['partida_id', 'apodo']);
        });

        Schema::create('respuestas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jugador_id')->constrained('jugadores')->cascadeOnDelete();
            $table->foreignId('pregunta_id')->constrained('preguntas')->cascadeOnDelete();
            $table->foreignId('opcion_id')->nullable()->constrained('opciones')->nullOnDelete();
            $table->unsignedInteger('ms_respuesta');
            $table->unsignedSmallInteger('puntos')->default(0);
            $table->timestamps();

            // Un jugador responde una sola vez cada pregunta.
            $table->unique(['jugador_id', 'pregunta_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('respuestas');
        Schema::dropIfExists('jugadores');
        Schema::dropIfExists('partidas');
    }
};
