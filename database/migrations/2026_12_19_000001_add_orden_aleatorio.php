<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Orden alterno de las preguntas.
 *
 * quizzes.orden_aleatorio: si está activo, cada partida nueva baraja las preguntas.
 *   La columna nace en false (lo que hacen los quizzes creados por código); los quizzes que ya
 *   existían se pasan a true aquí, y el formulario de "Nuevo quiz" la propone activada.
 * partidas.orden_preguntas: los ids de las preguntas en el orden de ESA partida (null = orden normal).
 *   Se guarda al crear la partida para que el orden no cambie a media partida.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quizzes', function (Blueprint $table) {
            $table->boolean('orden_aleatorio')->default(false)->after('publico');
        });

        Schema::table('partidas', function (Blueprint $table) {
            $table->json('orden_preguntas')->nullable()->after('modo');
        });

        DB::table('quizzes')->update(['orden_aleatorio' => true]);
    }

    public function down(): void
    {
        Schema::table('partidas', function (Blueprint $table) {
            $table->dropColumn('orden_preguntas');
        });

        Schema::table('quizzes', function (Blueprint $table) {
            $table->dropColumn('orden_aleatorio');
        });
    }
};
