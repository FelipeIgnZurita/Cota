<?php

use App\Enums\EstadoObra;
use App\Enums\MedioPago;
use App\Enums\TipoMovimiento;
use App\Models\Cliente;
use App\Models\Movimiento;
use App\Models\Obra;
use App\Models\User;

test('un cliente tiene obras', function () {
    $cliente = Cliente::factory()
        ->has(Obra::factory()->count(2))
        ->create();

    expect($cliente->obras)->toHaveCount(2);
    expect($cliente->obras->first()->cliente->is($cliente))->toBeTrue();
});

test('una obra tiene participantes con su porcentaje', function () {
    $obra = Obra::factory()->create();
    $marce = User::factory()->create();
    $lucho = User::factory()->create();

    $obra->participantes()->attach([
        $marce->id => ['porcentaje' => 60],
        $lucho->id => ['porcentaje' => 40],
    ]);

    expect($obra->participantes)->toHaveCount(2);

    $suma = $obra->participantes->sum(fn ($u) => (float) $u->pivot->porcentaje);
    expect($suma)->toBe(100.0);

    // La relación inversa también funciona.
    expect($marce->obras->first()->is($obra))->toBeTrue();
});

test('la obra arranca en estado Presupuestando', function () {
    $obra = Obra::factory()->create();

    expect($obra->estado)->toBe(EstadoObra::Presupuestando);
});

test('un movimiento castea sus enums, monto y booleano', function () {
    $obra = Obra::factory()->create();
    $socio = User::factory()->create();

    $mov = Movimiento::factory()->for($obra)->create([
        'socio_id' => $socio->id,
        'tipo' => TipoMovimiento::Cobro,
        'medio' => MedioPago::Efectivo,
        'monto' => '1500000.50',
        'es_adelanto' => true,
    ]);

    $mov->refresh();

    expect($mov->tipo)->toBe(TipoMovimiento::Cobro);
    expect($mov->medio)->toBe(MedioPago::Efectivo);
    expect($mov->monto)->toBe('1500000.50');
    expect($mov->es_adelanto)->toBeTrue();
    expect($mov->obra->is($obra))->toBeTrue();
    expect($mov->socio->is($socio))->toBeTrue();
});
