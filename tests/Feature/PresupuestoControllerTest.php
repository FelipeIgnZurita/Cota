<?php

use App\Enums\EstadoObra;
use App\Models\Item;
use App\Models\Obra;
use App\Models\Presupuesto;
use App\Models\Rubro;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Crea una obra con el usuario como participante.
 */
function obraConParticipante(User $user): Obra
{
    $obra = Obra::factory()->create();
    $obra->participantes()->attach([$user->id => ['porcentaje' => 100]]);

    return $obra;
}

/**
 * Payload válido de presupuesto con un rubro y una línea.
 *
 * @return array<string, mixed>
 */
function payloadPresupuesto(array $override = []): array
{
    return array_merge([
        'porc_beneficio' => 20,
        'porc_anticipo' => 50,
        'con_iva' => false,
        'validez_dias' => 10,
        'rubros' => [
            [
                'nombre' => 'Pintura',
                'descripcion' => 'Interior',
                'items' => [
                    [
                        'tipo' => 'material',
                        'descripcion' => 'Látex',
                        'unidad' => 'U',
                        'cantidad' => '2',
                        'precio_unitario' => '100000',
                        'bonificado' => false,
                        'contratista_nombre' => null,
                    ],
                ],
            ],
        ],
    ], $override);
}

test('crea un presupuesto con rubros e ítems', function () {
    $user = User::factory()->create();
    $obra = obraConParticipante($user);

    $this->actingAs($user)
        ->post(route('presupuestos.store', $obra), payloadPresupuesto())
        ->assertRedirect(route('obras.show', $obra));

    $this->assertDatabaseHas('presupuestos', [
        'obra_id' => $obra->id,
        'numero' => 1,
        'estado' => 'borrador',
        'vigente' => true,
    ]);
    expect(Rubro::count())->toBe(1);
    expect(Item::count())->toBe(1);
    // La obra pasó de Presupuestando a Presupuestada.
    expect($obra->fresh()->estado)->toBe(EstadoObra::Presupuestada);
});

test('crea el contratista al vuelo si se nombra', function () {
    $user = User::factory()->create();
    $obra = obraConParticipante($user);

    $payload = payloadPresupuesto();
    $payload['rubros'][0]['items'][0]['tipo'] = 'mano_obra';
    $payload['rubros'][0]['items'][0]['contratista_nombre'] = 'Matías';

    $this->actingAs($user)->post(route('presupuestos.store', $obra), $payload);

    $this->assertDatabaseHas('contratistas', ['nombre' => 'Matías']);
});

test('un no participante no puede crear presupuesto', function () {
    $user = User::factory()->create();
    $obra = Obra::factory()->create();

    $this->actingAs($user)
        ->post(route('presupuestos.store', $obra), payloadPresupuesto())
        ->assertForbidden();

    expect(Presupuesto::count())->toBe(0);
});

test('rechaza un rubro sin líneas', function () {
    $user = User::factory()->create();
    $obra = obraConParticipante($user);

    $payload = payloadPresupuesto();
    $payload['rubros'][0]['items'] = [];

    $this->actingAs($user)
        ->from(route('presupuestos.create', $obra))
        ->post(route('presupuestos.store', $obra), $payload)
        ->assertSessionHasErrors('rubros.0.items');

    expect(Presupuesto::count())->toBe(0);
});

test('el detalle muestra los totales calculados', function () {
    $user = User::factory()->create();
    $obra = obraConParticipante($user);
    $presupuesto = Presupuesto::factory()->for($obra)->create(['porc_beneficio' => 20, 'porc_anticipo' => 50]);
    $rubro = Rubro::factory()->for($presupuesto)->create();
    Item::factory()->for($rubro)->create([
        'tipo' => 'material', 'cantidad' => 2, 'precio_unitario' => 100000, 'bonificado' => false,
    ]);

    $this->actingAs($user)
        ->get(route('presupuestos.show', $presupuesto))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('presupuestos/show')
            ->where('totales.costo', '200000.00')
            ->where('totales.precio', '240000.00')
        );
});

test('el detalle marca editable cuando la obra está en negociación', function () {
    $user = User::factory()->create();
    $obra = Obra::factory()->create(['estado' => EstadoObra::EnNegociacion]);
    $obra->participantes()->attach([$user->id => ['porcentaje' => 100]]);
    $presupuesto = Presupuesto::factory()->for($obra)->create();

    $this->actingAs($user)
        ->get(route('presupuestos.show', $presupuesto))
        ->assertInertia(fn (Assert $page) => $page->where('editable', true));
});

test('se puede editar el presupuesto mientras la obra está presupuestada', function () {
    $user = User::factory()->create();
    $obra = Obra::factory()->create(['estado' => EstadoObra::Presupuestada]);
    $obra->participantes()->attach([$user->id => ['porcentaje' => 100]]);
    $presupuesto = Presupuesto::factory()->for($obra)->create();

    $this->actingAs($user)
        ->get(route('presupuestos.edit', $presupuesto))
        ->assertOk();
});

test('no se puede editar el presupuesto si la obra ya fue aceptada', function () {
    $user = User::factory()->create();
    $obra = Obra::factory()->create(['estado' => EstadoObra::Aceptada]);
    $obra->participantes()->attach([$user->id => ['porcentaje' => 100]]);
    $presupuesto = Presupuesto::factory()->for($obra)->create();

    $this->actingAs($user)
        ->get(route('presupuestos.edit', $presupuesto))
        ->assertForbidden();
});

test('no crea un segundo presupuesto en la misma obra', function () {
    $user = User::factory()->create();
    $obra = obraConParticipante($user);
    Presupuesto::factory()->for($obra)->create();

    $this->actingAs($user)
        ->post(route('presupuestos.store', $obra), payloadPresupuesto())
        ->assertRedirect(route('obras.show', $obra));

    expect($obra->presupuestos()->count())->toBe(1);
});

test('al aceptar la obra, el precio se congela con el total del presupuesto', function () {
    $user = User::factory()->create();
    $obra = Obra::factory()->create(['estado' => EstadoObra::Presupuestada]);
    $obra->participantes()->attach([$user->id => ['porcentaje' => 100]]);
    $presupuesto = Presupuesto::factory()->for($obra)->create(['vigente' => true, 'porc_beneficio' => 20]);
    $rubro = Rubro::factory()->for($presupuesto)->create();
    Item::factory()->for($rubro)->create([
        'tipo' => 'material', 'cantidad' => 2, 'precio_unitario' => 100000, 'bonificado' => false,
    ]);

    $this->actingAs($user)
        ->from(route('obras.show', $obra))
        ->post(route('obras.estado', $obra), ['estado' => 'aceptada']);

    // costo 200000 × 1,20 = 240000
    expect($obra->fresh()->precio)->toBe('240000.00');
});

test('se puede borrar un presupuesto con sus rubros', function () {
    $user = User::factory()->create();
    $obra = obraConParticipante($user);
    $presupuesto = Presupuesto::factory()->for($obra)->create();
    Rubro::factory()->for($presupuesto)->create();

    $this->actingAs($user)
        ->delete(route('presupuestos.destroy', $presupuesto))
        ->assertRedirect(route('obras.show', $obra));

    expect(Presupuesto::count())->toBe(0);
    expect(Rubro::count())->toBe(0);
});

test('actualizar reemplaza los rubros del presupuesto', function () {
    $user = User::factory()->create();
    $obra = Obra::factory()->create(['estado' => EstadoObra::Presupuestada]);
    $obra->participantes()->attach([$user->id => ['porcentaje' => 100]]);
    $presupuesto = Presupuesto::factory()->for($obra)->create();
    $viejo = Rubro::factory()->for($presupuesto)->create(['nombre' => 'Viejo']);
    Item::factory()->for($viejo)->create();

    $this->actingAs($user)
        ->put(route('presupuestos.update', $presupuesto), payloadPresupuesto())
        ->assertRedirect();

    expect(Rubro::where('nombre', 'Viejo')->exists())->toBeFalse();
    expect($presupuesto->fresh()->rubros()->count())->toBe(1);
});

test('descarga el PDF del presupuesto en los dos modos', function () {
    $user = User::factory()->create();
    $obra = obraConParticipante($user);
    $presupuesto = Presupuesto::factory()->for($obra)->create();
    $rubro = Rubro::factory()->for($presupuesto)->create();
    Item::factory()->for($rubro)->create([
        'tipo' => 'material', 'cantidad' => 2, 'precio_unitario' => 100000, 'bonificado' => false,
    ]);

    $this->actingAs($user)
        ->get(route('presupuestos.pdf', $presupuesto))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');

    $this->actingAs($user)
        ->get(route('presupuestos.pdf', ['presupuesto' => $presupuesto, 'modo' => 'itemizado']))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');
});

test('un no participante no puede descargar el PDF', function () {
    $user = User::factory()->create();
    $otro = User::factory()->create();
    $obra = obraConParticipante($user);
    $presupuesto = Presupuesto::factory()->for($obra)->create();

    $this->actingAs($otro)
        ->get(route('presupuestos.pdf', $presupuesto))
        ->assertForbidden();
});
