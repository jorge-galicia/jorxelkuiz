<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Partida extends Model
{
    protected $table = 'partidas';

    protected $fillable = ['quiz_id', 'pin', 'estado', 'modo', 'iniciada_at', 'terminada_at'];

    protected function casts(): array
    {
        return [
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
