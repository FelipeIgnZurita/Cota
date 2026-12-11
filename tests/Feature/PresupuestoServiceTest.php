<?php

use App\Enums\TipoItem;
use App\Models\Item;
use App\Models\Presupuesto;
use App\Models\Rubro;
use App\Services\PresupuestoService;

test('calcula costo, precio y anticipo, ignorando los ítems bonificados', function () {
    $presupuesto = Presupuesto::factory()->create([
        'porc_beneficio' => 20,
        'porc_anticipo' => 50,
    ]);
    $rubro = Rubro::factory()->for($presupuesto)->create();

    Item::factory()->for($rubro)->create([
        'tipo' => TipoItem::Material,
        'cantidad' => 2,
        'precio_unitario' => 100000,
        'bonificado' => false,
    ]);
    Item::factory()->for($rubro)->create([
        'tipo' => TipoItem::ManoObra,
        'cantidad' => 1,
        'precio_unitario' => 50000,
        'bonificado' => false,
    ]);
    // Bonificado: no cuenta para el costo.
    Item::factory()->for($rubro)->create([
        'tipo' => TipoItem::Material,
        'cantidad' => 1,
        'precio_unitario' => 999999,
        'bonificado' => true,
    ]);

    $totales = (new PresupuestoService)->totales($presupuesto);

    expect($totales['costo_material'])->toBe('200000.00');
    expect($totales['costo_mano_obra'])->toBe('50000.00');
    expect($totales['costo'])->toBe('250000.00');
    expect($totales['precio'])->toBe('300000.00');   // 250000 × 1,20
    expect($totales['anticipo'])->toBe('150000.00'); // 300000 × 0,50
    expect($totales['rubros'][0]['precio'])->toBe('300000.00');
});

test('suma el IVA del 21% cuando el presupuesto es con IVA', function () {
    $presupuesto = Presupuesto::factory()->create([
        'porc_beneficio' => 20,
        'porc_anticipo' => 50,
        'con_iva' => true,
    ]);
    $rubro = Rubro::factory()->for($presupuesto)->create();
    Item::factory()->for($rubro)->create([
        'tipo' => TipoItem::Material,
        'cantidad' => 2,
        'precio_unitario' => 100000,
        'bonificado' => false,
    ]);

    $totales = (new PresupuestoService)->totales($presupuesto);

    // costo 200.000 → sin IVA 240.000 → IVA 50.400 → precio 290.400
    expect($totales['precio_sin_iva'])->toBe('240000.00');
    expect($totales['iva'])->toBe('50400.00');
    expect($totales['precio'])->toBe('290400.00');
});
