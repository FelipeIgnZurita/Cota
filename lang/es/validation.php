<?php

/**
 * Traducciones al español de los mensajes de validación más usados.
 * Las reglas que no estén acá caen al fallback (inglés) automáticamente.
 */
return [
    'required' => 'El campo :attribute es obligatorio.',
    'boolean' => 'El campo :attribute tiene que ser verdadero o falso.',
    'string' => 'El campo :attribute tiene que ser texto.',
    'integer' => 'El campo :attribute tiene que ser un número entero.',
    'numeric' => 'El campo :attribute tiene que ser un número.',
    'array' => 'El campo :attribute tiene que ser una lista.',
    'date' => 'El campo :attribute no es una fecha válida.',
    'email' => 'El campo :attribute tiene que ser un email válido.',
    'distinct' => 'El campo :attribute está repetido.',
    'exists' => 'El :attribute seleccionado no existe.',
    'gt' => [
        'numeric' => 'El campo :attribute tiene que ser mayor que :value.',
    ],
    'before_or_equal' => 'El campo :attribute tiene que ser anterior o igual a :date.',
    'min' => [
        'numeric' => 'El campo :attribute tiene que ser como mínimo :min.',
        'string' => 'El campo :attribute tiene que tener al menos :min caracteres.',
        'array' => 'El campo :attribute tiene que tener al menos :min elementos.',
    ],
    'max' => [
        'numeric' => 'El campo :attribute no puede ser mayor que :max.',
        'string' => 'El campo :attribute no puede tener más de :max caracteres.',
        'array' => 'El campo :attribute no puede tener más de :max elementos.',
    ],

    'custom' => [],

    'attributes' => [
        'direccion' => 'dirección',
        'fecha' => 'fecha',
        'fecha_alta' => 'fecha de alta',
        'monto' => 'monto',
        'cliente_nombre' => 'nombre del cliente',
        'tiempo_estimado_dias' => 'tiempo estimado',
        'porc_beneficio' => 'porcentaje de beneficio',
        'porc_anticipo' => 'porcentaje de anticipo',
        'validez_dias' => 'validez',
        'rubros' => 'rubros',
        'rubros.*.nombre' => 'nombre del rubro',
        'rubros.*.items' => 'líneas',
        'rubros.*.items.*.descripcion' => 'descripción de la línea',
        'rubros.*.items.*.cantidad' => 'cantidad',
        'rubros.*.items.*.precio_unitario' => 'precio',
        'rubros.*.items.*.unidad' => 'unidad',
        'rubros.*.items.*.tipo' => 'tipo',
        'participantes' => 'participantes',
    ],
];
