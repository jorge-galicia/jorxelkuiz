<?php

namespace App\Rules;

use App\Support\FiltroApodos;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Rechaza apodos y nombres de equipo con groserías. El mensaje no repite la palabra.
 */
class ApodoPermitido implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_string($value) && FiltroApodos::contieneGroseria($value)) {
            $fail('Ese :attribute no está permitido. Elige otro.');
        }
    }
}
