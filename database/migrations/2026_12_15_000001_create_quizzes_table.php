<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quizzes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('titulo', 150);
            $table->string('tema', 30)->default('normal');
            $table->boolean('publico')->default(false);
            $table->timestamps();
        });

        Schema::create('preguntas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quiz_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('orden');
            $table->string('texto', 300);
            $table->enum('tipo', ['opcion_multiple', 'verdadero_falso'])->default('opcion_multiple');
            $table->unsignedTinyInteger('tiempo_seg')->default(20);
            $table->string('imagen_url')->nullable();
            $table->timestamps();

            $table->index(['quiz_id', 'orden']);
        });

        Schema::create('opciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pregunta_id')->constrained('preguntas')->cascadeOnDelete();
            $table->string('texto', 150);
            $table->boolean('es_correcta')->default(false);
            $table->enum('color', ['rojo', 'azul', 'amarillo', 'verde']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('opciones');
        Schema::dropIfExists('preguntas');
        Schema::dropIfExists('quizzes');
    }
};
