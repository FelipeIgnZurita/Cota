<?php

namespace App\Http\Requests;

use App\Enums\TipoItem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePresupuestoRequest extends FormRequest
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
            'porc_beneficio' => ['required', 'numeric', 'min:0', 'max:1000'],
            'porc_anticipo' => ['required', 'numeric', 'min:0', 'max:100'],
            'con_iva' => ['boolean'],
            'validez_dias' => ['required', 'integer', 'min:1'],
            'notas' => ['nullable', 'string'],

            'rubros' => ['required', 'array', 'min:1'],
            'rubros.*.nombre' => ['required', 'string', 'max:255'],
            'rubros.*.descripcion' => ['nullable', 'string'],
            'rubros.*.items' => ['required', 'array', 'min:1'],
            'rubros.*.items.*.tipo' => ['required', Rule::enum(TipoItem::class)],
            'rubros.*.items.*.descripcion' => ['required', 'string'],
            'rubros.*.items.*.unidad' => ['required', 'string', 'max:50'],
            'rubros.*.items.*.cantidad' => ['required', 'numeric', 'gt:0'],
            'rubros.*.items.*.precio_unitario' => ['required', 'numeric', 'min:0'],
            'rubros.*.items.*.contratista_nombre' => ['nullable', 'string', 'max:255'],
            'rubros.*.items.*.bonificado' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'rubros.required' => 'Agregá al menos un rubro.',
            'rubros.min' => 'Agregá al menos un rubro.',
            'rubros.*.nombre.required' => 'Cada rubro necesita un nombre.',
            'rubros.*.items.required' => 'Cada rubro necesita al menos una línea.',
            'rubros.*.items.min' => 'Cada rubro necesita al menos una línea.',
        ];
    }
}
