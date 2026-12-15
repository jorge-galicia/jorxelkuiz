<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pregunta extends Model
{
    protected $table = 'preguntas';

    protected $fillable = ['quiz_id', 'orden', 'texto', 'tipo', 'tiempo_seg', 'imagen_url'];

    protected function casts(): array
    {
        return ['orden' => 'integer', 'tiempo_seg' => 'integer'];
    }

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    public function opciones(): HasMany
    {
        return $this->hasMany(Opcion::class);
    }
}
