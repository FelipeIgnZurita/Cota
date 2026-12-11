<?php

namespace App\Http\Requests;

use App\Enums\MedioPago;
use App\Enums\TipoMovimiento;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMovimientoRequest extends FormRequest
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
            'tipo' => ['required', Rule::enum(TipoMovimiento::class)],
            'fecha' => ['required', 'date', 'before_or_equal:today'],
            'monto' => ['required', 'numeric', 'gt:0'],
            'medio' => ['required', Rule::enum(MedioPago::class)],
            'concepto' => ['nullable', 'string', 'max:255'],
            'detalle' => ['nullable', 'string'],
            'es_adelanto' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'monto.gt' => 'El monto tiene que ser mayor a cero.',
            'fecha.before_or_equal' => 'La fecha no puede ser futura.',
        ];
    }
}
