<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Quiz extends Model
{
    protected $table = 'quizzes';

    protected $fillable = ['user_id', 'titulo', 'tema', 'publico', 'orden_aleatorio'];

    protected function casts(): array
    {
        return ['publico' => 'boolean', 'orden_aleatorio' => 'boolean'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function preguntas(): HasMany
    {
        return $this->hasMany(Pregunta::class)->orderBy('orden');
    }

    public function partidas(): HasMany
    {
        return $this->hasMany(Partida::class);
    }
}
