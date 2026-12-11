<?php

use App\Enums\EstadoObra;
use App\Models\Movimiento;
use App\Models\Obra;
use App\Models\Presupuesto;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Crea una obra en la que el usuario dado participa al 100%.
 */
function obraDe(User $user, EstadoObra $estado): Obra
{
    $obra = Obra::factory()->create(['estado' => $estado]);
    $obra->participantes()->attach([$user->id => ['porcentaje' => 100]]);

    return $obra;
}

test('muestra el detalle con totales y movimientos', function () {
    $user = User::factory()->create();
    $obra = obraDe($user, EstadoObra::EnObra);

    Movimiento::factory()->for($obra)->cobro()->create(['socio_id' => $user->id, 'monto' => 1_000_000]);
    Movimiento::factory()->for($obra)->pago()->create(['socio_id' => $user->id, 'monto' => 300_000]);

    $this->actingAs($user)
        ->get(route('obras.show', $obra))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('obras/show')
            ->where('totales.cobrado', '1000000.00')
            ->where('totales.pagado', '300000.00')
            ->where('totales.ganancia', '700000.00')
            ->has('movimientos', 2)
            ->has('obra.participantes', 1)
        );
});

test('no permite ver una obra en la que no participás', function () {
    $user = User::factory()->create();
    $obra = Obra::factory()->create();

    $this->actingAs($user)
        ->get(route('obras.show', $obra))
        ->assertForbidden();
});

test('registra un cobro en una obra en obra y lo asocia al socio de la sesión', function () {
    $user = User::factory()->create();
    $obra = obraDe($user, EstadoObra::EnObra);

    $this->actingAs($user)
        ->post(route('obras.movimientos.store', $obra), [
            'tipo' => 'cobro',
            'fecha' => '2026-10-01',
            'monto' => '1000000',
            'medio' => 'transferencia',
            'concepto' => 'Anticipo',
            'es_adelanto' => true,
        ])
        ->assertRedirect(route('obras.show', $obra));

    $this->assertDatabaseHas('movimientos', [
        'obra_id' => $obra->id,
        'socio_id' => $user->id,
        'tipo' => 'cobro',
        'es_adelanto' => true,
    ]);
});

test('un pago nunca queda marcado como anticipo', function () {
    $user = User::factory()->create();
    $obra = obraDe($user, EstadoObra::EnObra);

    $this->actingAs($user)->post(route('obras.movimientos.store', $obra), [
        'tipo' => 'pago',
        'fecha' => '2026-10-01',
        'monto' => '5000',
        'medio' => 'efectivo',
        'es_adelanto' => true,
    ]);

    $this->assertDatabaseHas('movimientos', [
        'obra_id' => $obra->id,
        'tipo' => 'pago',
        'es_adelanto' => false,
    ]);
});

test('no permite una fecha futura', function () {
    $user = User::factory()->create();
    $obra = obraDe($user, EstadoObra::EnObra);

    $this->actingAs($user)
        ->from(route('obras.show', $obra))
        ->post(route('obras.movimientos.store', $obra), [
            'tipo' => 'pago',
            'fecha' => now()->addDays(3)->format('Y-m-d'),
            'monto' => '5000',
            'medio' => 'efectivo',
        ])
        ->assertSessionHasErrors('fecha');

    expect(Movimiento::count())->toBe(0);
});

test('no permite cobrar más que el precio de la obra', function () {
    $user = User::factory()->create();
    $obra = Obra::factory()->create(['estado' => EstadoObra::EnObra, 'precio' => '100000']);
    $obra->participantes()->attach([$user->id => ['porcentaje' => 100]]);
    Movimiento::factory()->for($obra)->cobro()->create(['socio_id' => $user->id, 'monto' => 80000]);

    $this->actingAs($user)
        ->from(route('obras.show', $obra))
        ->post(route('obras.movimientos.store', $obra), [
            'tipo' => 'cobro',
            'fecha' => '2026-10-01',
            'monto' => '30000', // 80.000 + 30.000 > 100.000
            'medio' => 'transferencia',
        ])
        ->assertSessionHasErrors('monto');

    expect(Movimiento::count())->toBe(1);
});

test('permite cobrar justo hasta el precio', function () {
    $user = User::factory()->create();
    $obra = Obra::factory()->create(['estado' => EstadoObra::EnObra, 'precio' => '100000']);
    $obra->participantes()->attach([$user->id => ['porcentaje' => 100]]);
    Movimiento::factory()->for($obra)->cobro()->create(['socio_id' => $user->id, 'monto' => 80000]);

    $this->actingAs($user)
        ->post(route('obras.movimientos.store', $obra), [
            'tipo' => 'cobro',
            'fecha' => '2026-10-01',
            'monto' => '20000', // llega justo a 100.000
            'medio' => 'transferencia',
        ])
        ->assertRedirect(route('obras.show', $obra));

    expect(Movimiento::count())->toBe(2);
});

test('el tope no aplica a los pagos', function () {
    $user = User::factory()->create();
    $obra = Obra::factory()->create(['estado' => EstadoObra::EnObra, 'precio' => '100000']);
    $obra->participantes()->attach([$user->id => ['porcentaje' => 100]]);

    $this->actingAs($user)
        ->post(route('obras.movimientos.store', $obra), [
            'tipo' => 'pago',
            'fecha' => '2026-10-01',
            'monto' => '500000', // un pago puede superar el precio
            'medio' => 'efectivo',
        ])
        ->assertRedirect(route('obras.show', $obra));

    expect(Movimiento::count())->toBe(1);
});

test('no permite registrar movimientos antes de estar En obra', function () {
    $user = User::factory()->create();
    $obra = obraDe($user, EstadoObra::Aceptada);

    $this->actingAs($user)
        ->post(route('obras.movimientos.store', $obra), [
            'tipo' => 'pago',
            'fecha' => '2026-10-01',
            'monto' => '5000',
            'medio' => 'efectivo',
        ])
        ->assertForbidden();

    expect(Movimiento::count())->toBe(0);
});

test('no deja cerrar la obra sin haber cobrado el 100%', function () {
    $user = User::factory()->create();
    $obra = Obra::factory()->create(['estado' => EstadoObra::EnObra, 'precio' => '100000']);
    $obra->participantes()->attach([$user->id => ['porcentaje' => 100]]);
    Movimiento::factory()->for($obra)->cobro()->create(['socio_id' => $user->id, 'monto' => 50000]);

    $this->actingAs($user)
        ->from(route('obras.show', $obra))
        ->post(route('obras.estado', $obra), ['estado' => 'ajuste_de_cuentas'])
        ->assertSessionHasErrors('estado');

    expect($obra->fresh()->estado)->toBe(EstadoObra::EnObra);
});

test('deja cerrar la obra cuando se cobró el 100%', function () {
    $user = User::factory()->create();
    $obra = Obra::factory()->create(['estado' => EstadoObra::EnObra, 'precio' => '100000']);
    $obra->participantes()->attach([$user->id => ['porcentaje' => 100]]);
    Movimiento::factory()->for($obra)->cobro()->create(['socio_id' => $user->id, 'monto' => 100000]);

    $this->actingAs($user)
        ->from(route('obras.show', $obra))
        ->post(route('obras.estado', $obra), ['estado' => 'ajuste_de_cuentas']);

    expect($obra->fresh()->estado)->toBe(EstadoObra::AjusteDeCuentas);
});

test('cambia el estado con una transición válida', function () {
    $user = User::factory()->create();
    $obra = obraDe($user, EstadoObra::Presupuestada);
    Presupuesto::factory()->for($obra)->create();

    $this->actingAs($user)
        ->from(route('obras.show', $obra))
        ->post(route('obras.estado', $obra), ['estado' => 'en_negociacion'])
        ->assertRedirect(route('obras.show', $obra));

    expect($obra->fresh()->estado)->toBe(EstadoObra::EnNegociacion);
});

test('no se puede avanzar la obra sin un presupuesto', function () {
    $user = User::factory()->create();
    $obra = obraDe($user, EstadoObra::Presupuestando);

    $this->actingAs($user)
        ->from(route('obras.show', $obra))
        ->post(route('obras.estado', $obra), ['estado' => 'presupuestada'])
        ->assertSessionHasErrors('estado');

    expect($obra->fresh()->estado)->toBe(EstadoObra::Presupuestando);
});

test('rechaza una transición de estado inválida', function () {
    $user = User::factory()->create();
    $obra = obraDe($user, EstadoObra::Presupuestando);

    $this->actingAs($user)
        ->from(route('obras.show', $obra))
        ->post(route('obras.estado', $obra), ['estado' => 'terminada'])
        ->assertSessionHasErrors('estado');

    expect($obra->fresh()->estado)->toBe(EstadoObra::Presupuestando);
});
