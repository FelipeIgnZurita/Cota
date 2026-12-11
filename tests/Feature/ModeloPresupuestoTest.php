<?php

use App\Enums\EstadoPresupuesto;
use App\Enums\TipoItem;
use App\Models\Aprobacion;
use App\Models\Contratista;
use App\Models\Item;
use App\Models\Obra;
use App\Models\Presupuesto;
use App\Models\Rubro;
use App\Models\User;

test('un presupuesto pertenece a una obra y castea su estado', function () {
    $obra = Obra::factory()->create();
    $presupuesto = Presupuesto::factory()->for($obra)->create();

    expect($presupuesto->estado)->toBe(EstadoPresupuesto::Borrador);
    expect($presupuesto->obra->is($obra))->toBeTrue();
    expect($obra->presupuestos)->toHaveCount(1);
});

test('la cadena presupuesto -> rubros -> items funciona', function () {
    $presupuesto = Presupuesto::factory()
        ->has(Rubro::factory()->has(Item::factory()->count(3)))
        ->create();

    expect($presupuesto->rubros)->toHaveCount(1);
    expect($presupuesto->rubros->first()->items)->toHaveCount(3);
});

test('un ítem castea tipo, decimales y bonificado, y puede tener contratista', function () {
    $contratista = Contratista::factory()->create();
    $item = Item::factory()->create([
        'tipo' => TipoItem::ManoObra,
        'contratista_id' => $contratista->id,
        'cantidad' => '2.50',
        'precio_unitario' => '100000.00',
        'bonificado' => true,
    ]);

    $item->refresh();

    expect($item->tipo)->toBe(TipoItem::ManoObra);
    expect($item->cantidad)->toBe('2.50');
    expect($item->precio_unitario)->toBe('100000.00');
    expect($item->bonificado)->toBeTrue();
    expect($item->contratista->is($contratista))->toBeTrue();
});

test('una aprobación vincula presupuesto y socio', function () {
    $socio = User::factory()->create();
    $presupuesto = Presupuesto::factory()->create();

    $presupuesto->aprobaciones()->create([
        'socio_id' => $socio->id,
        'fecha' => now(),
    ]);

    expect($presupuesto->aprobaciones)->toHaveCount(1);
    expect(Aprobacion::first()->socio->is($socio))->toBeTrue();
});
