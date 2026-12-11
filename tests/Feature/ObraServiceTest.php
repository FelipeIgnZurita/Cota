<?php

use App\Enums\EstadoObra;
use App\Models\Movimiento;
use App\Models\Obra;
use App\Models\User;
use App\Services\ObraService;

test('calcula cobrado, pagado y ganancia con precisión decimal', function () {
    $obra = Obra::factory()->create();
    $socio = User::factory()->create();

    Movimiento::factory()->for($obra)->cobro()->create(['socio_id' => $socio->id, 'monto' => '1000000.50']);
    Movimiento::factory()->for($obra)->cobro()->create(['socio_id' => $socio->id, 'monto' => '500000.25']);
    Movimiento::factory()->for($obra)->pago()->create(['socio_id' => $socio->id, 'monto' => '400000.25']);

    $service = new ObraService;

    expect((string) $service->cobrado($obra))->toBe('1500000.75');
    expect((string) $service->pagado($obra))->toBe('400000.25');
    expect((string) $service->ganancia($obra))->toBe('1100000.50');
});

test('calcula el avance de la obra sin contar el anticipo', function () {
    $obra = Obra::factory()->create(['precio' => '100000']);
    $socio = User::factory()->create();

    // Anticipo 20.000 + cobro normal 40.000.
    // base = 100.000 − 20.000 = 80.000; (cobrado − anticipo) = 40.000 → 50%.
    Movimiento::factory()->for($obra)->cobro()->create(['socio_id' => $socio->id, 'monto' => 20000, 'es_adelanto' => true]);
    Movimiento::factory()->for($obra)->cobro()->create(['socio_id' => $socio->id, 'monto' => 40000, 'es_adelanto' => false]);

    expect((new ObraService)->avance($obra))->toBe(50);
});

test('el avance es null si la obra no tiene precio', function () {
    $obra = Obra::factory()->create(['precio' => null]);

    expect((new ObraService)->avance($obra))->toBeNull();
});

test('calcula el reparto: quién le tiene que pasar a quién', function () {
    $obra = Obra::factory()->create();
    $a = User::factory()->create(['name' => 'A']);
    $b = User::factory()->create(['name' => 'B']);
    $obra->participantes()->attach([
        $a->id => ['porcentaje' => 50],
        $b->id => ['porcentaje' => 50],
    ]);

    // A cobró 1000, nadie pagó. Ganancia 1000, parte de cada uno 500.
    // A tiene 1000 (de más) → le pasa 500 a B, que no tiene nada.
    Movimiento::factory()->for($obra)->cobro()->create(['socio_id' => $a->id, 'monto' => 1000]);

    $reparto = (new ObraService)->reparto($obra);

    expect($reparto['ganancia'])->toBe('1000.00');
    expect($reparto['transferencias'])->toHaveCount(1);
    expect($reparto['transferencias'][0]['de'])->toBe('A');
    expect($reparto['transferencias'][0]['a'])->toBe('B');
    expect($reparto['transferencias'][0]['monto'])->toBe('500');
});

test('al terminar la obra se guarda la fecha de terminada', function () {
    $obra = Obra::factory()->create(['estado' => EstadoObra::AjusteDeCuentas]);

    expect($obra->fecha_terminada)->toBeNull();

    (new ObraService)->cambiarEstado($obra, EstadoObra::Terminada);

    expect($obra->fresh()->fecha_terminada?->format('Y-m-d'))->toBe(now()->toDateString());
});
