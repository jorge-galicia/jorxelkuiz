<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Jugador extends Model
{
    protected $table = 'jugadores';

    protected $fillable = ['partida_id', 'apodo', 'avatar', 'equipo', 'token_reconexion', 'puntos'];

    protected $hidden = ['token_reconexion'];

    protected function casts(): array
    {
        return ['puntos' => 'integer'];
    }

    public function partida(): BelongsTo
    {
        return $this->belongsTo(Partida::class);
    }

    public function respuestas(): HasMany
    {
        return $this->hasMany(Respuesta::class);
    }
}
