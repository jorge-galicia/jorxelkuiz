<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Respuesta extends Model
{
    protected $table = 'respuestas';

    protected $fillable = ['jugador_id', 'pregunta_id', 'opcion_id', 'ms_respuesta', 'puntos'];

    protected function casts(): array
    {
        return ['ms_respuesta' => 'integer', 'puntos' => 'integer'];
    }

    public function jugador(): BelongsTo
    {
        return $this->belongsTo(Jugador::class);
    }

    public function pregunta(): BelongsTo
    {
        return $this->belongsTo(Pregunta::class);
    }

    public function opcion(): BelongsTo
    {
        return $this->belongsTo(Opcion::class);
    }
}
