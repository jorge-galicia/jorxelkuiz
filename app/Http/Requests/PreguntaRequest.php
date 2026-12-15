<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class PreguntaRequest extends FormRequest
{
    public const COLORES = ['rojo', 'azul', 'amarillo', 'verde'];

    public const TIEMPOS = [5, 10, 20, 30, 60, 90, 120];

    public function authorize(): bool
    {
        // La autorización contra el quiz se hace en el controlador.
        return true;
    }

    public function rules(): array
    {
        return [
            'texto' => ['required', 'string', 'max:300'],
            'tipo' => ['required', Rule::in(['opcion_multiple', 'verdadero_falso'])],
            'tiempo_seg' => ['required', 'integer', Rule::in(self::TIEMPOS)],
            'opciones' => ['array', 'max:4'],
            'opciones.*' => ['nullable', 'string', 'max:150'],
            'correcta' => ['required', 'integer', 'between:0,3'],
            'imagen' => ['nullable', 'image', 'max:2048'],
            'quitar_imagen' => ['nullable', 'boolean'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty() || $this->input('tipo') !== 'opcion_multiple') {
                    return;
                }

                $opciones = array_map(fn ($t) => trim((string) $t), $this->input('opciones', []));
                $llenas = array_filter($opciones, fn ($t) => $t !== '');

                if (count($llenas) < 2) {
                    $validator->errors()->add('opciones', 'Escribe al menos 2 opciones.');
                } elseif (($opciones[(int) $this->input('correcta')] ?? '') === '') {
                    $validator->errors()->add('correcta', 'La respuesta correcta debe ser una opción con texto.');
                }
            },
        ];
    }

    /**
     * Opciones listas para guardar: [texto, es_correcta, color], en orden de color.
     *
     * @return list<array{texto: string, es_correcta: bool, color: string}>
     */
    public function opciones(): array
    {
        $correcta = (int) $this->input('correcta');

        if ($this->input('tipo') === 'verdadero_falso') {
            return [
                ['texto' => 'Verdadero', 'es_correcta' => $correcta === 0, 'color' => 'azul'],
                ['texto' => 'Falso', 'es_correcta' => $correcta === 1, 'color' => 'rojo'],
            ];
        }

        $resultado = [];
        foreach (array_values(array_pad($this->input('opciones', []), 4, '')) as $i => $texto) {
            $texto = trim((string) $texto);
            if ($texto !== '' && $i < 4) {
                $resultado[] = ['texto' => $texto, 'es_correcta' => $i === $correcta, 'color' => self::COLORES[$i]];
            }
        }

        return $resultado;
    }

    public function attributes(): array
    {
        return [
            'texto' => 'pregunta',
            'tipo' => 'tipo',
            'tiempo_seg' => 'tiempo',
            'opciones.*' => 'opción',
            'correcta' => 'respuesta correcta',
            'imagen' => 'imagen',
        ];
    }
}
