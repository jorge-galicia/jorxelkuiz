<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Partida extends Model
{
    protected $table = 'partidas';

    protected $fillable = [
        'quiz_id', 'pin', 'canal', 'estado', 'fase', 'modo', 'modo_dificil', 'orden_preguntas',
        'pregunta_orden', 'pregunta_inicio_ms', 'version', 'iniciada_at', 'terminada_at',
    ];

    protected function casts(): array
    {
        return [
            'modo_dificil' => 'boolean',
            'orden_preguntas' => 'array',
            'pregunta_orden' => 'integer',
            'pregunta_inicio_ms' => 'integer',
            'version' => 'integer',
            'iniciada_at' => 'datetime',
            'terminada_at' => 'datetime',
        ];
    }

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    public function jugadores(): HasMany
    {
        return $this->hasMany(Jugador::class);
    }
}
