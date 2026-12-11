<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class StoreObraRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'cliente_nombre' => ['required', 'string', 'max:255'],
            'cliente_contacto' => ['nullable', 'string', 'max:255'],
            'cliente_cuit' => ['nullable', 'string', 'max:255'],
            'direccion' => ['required', 'string', 'max:255'],
            'descripcion' => ['nullable', 'string'],
            'fecha_alta' => ['required', 'date', 'before_or_equal:today'],
            'tiempo_estimado_dias' => ['nullable', 'integer', 'min:1'],
            'trabajos' => ['nullable', 'array'],
            'trabajos.*.nombre' => ['required', 'string', 'max:255'],
            'trabajos.*.superficie_m2' => ['nullable', 'numeric', 'min:0'],
            'participantes' => ['required', 'array', 'min:1'],
            'participantes.*.user_id' => ['required', 'integer', 'distinct', 'exists:users,id'],
            'participantes.*.porcentaje' => ['required', 'numeric', 'min:0.01', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'cliente_nombre' => 'nombre del cliente',
            'direccion' => 'dirección',
            'fecha_alta' => 'fecha de alta',
            'tiempo_estimado_dias' => 'tiempo estimado',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'participantes.required' => 'Tenés que agregar al menos un participante.',
            'participantes.min' => 'Tenés que agregar al menos un participante.',
            'participantes.*.user_id.distinct' => 'No repitas el mismo socio en dos participantes.',
            'participantes.*.user_id.required' => 'Elegí un socio para cada participante.',
            'participantes.*.porcentaje.required' => 'Poné el porcentaje de cada participante.',
            'fecha_alta.before_or_equal' => 'La fecha no puede ser futura.',
        ];
    }

    /**
     * Valida que los porcentajes de los participantes sumen 100.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $participantes = $this->input('participantes', []);

            if (! is_array($participantes) || $participantes === []) {
                return;
            }

            $suma = array_sum(array_map(
                fn ($p): float => is_array($p) ? (float) ($p['porcentaje'] ?? 0) : 0.0,
                $participantes,
            ));

            if (round($suma, 2) !== 100.0) {
                $validator->errors()->add(
                    'participantes',
                    'Los porcentajes tienen que sumar 100 (ahora suman '.round($suma, 2).').',
                );
            }
        });
    }
}
