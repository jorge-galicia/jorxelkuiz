<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Opcion extends Model
{
    protected $table = 'opciones';

    protected $fillable = ['pregunta_id', 'texto', 'es_correcta', 'color'];

    // Nunca debe salir en respuestas públicas antes de cerrar la pregunta.
    protected $hidden = ['es_correcta'];

    protected function casts(): array
    {
        return ['es_correcta' => 'boolean'];
    }

    public function pregunta(): BelongsTo
    {
        return $this->belongsTo(Pregunta::class);
    }
}
