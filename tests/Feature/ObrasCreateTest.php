<?php

use App\Enums\EstadoObra;
use App\Models\Cliente;
use App\Models\Obra;
use App\Models\ObraTrabajo;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('el formulario de crear obra muestra los socios', function () {
    $user = User::factory()->create(['name' => 'Marcelo']);

    $this->actingAs($user)
        ->get(route('obras.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('obras/create')
            ->has('socios')
            ->where('usuarioActualId', $user->id)
        );
});

test('crea la obra con su cliente y participantes', function () {
    $user = User::factory()->create();
    $marce = User::factory()->create();
    $lucho = User::factory()->create();

    $this->actingAs($user)
        ->post(route('obras.store'), [
            'cliente_nombre' => 'Juan Pérez',
            'cliente_contacto' => '341-555',
            'direccion' => 'La Paz 1600',
            'fecha_alta' => '2026-09-01',
            'tiempo_estimado_dias' => 30,
            'participantes' => [
                ['user_id' => $marce->id, 'porcentaje' => 60],
                ['user_id' => $lucho->id, 'porcentaje' => 40],
            ],
        ])
        ->assertRedirect(route('obras.index'));

    $this->assertDatabaseHas('clientes', ['nombre' => 'Juan Pérez', 'contacto' => '341-555']);
    $this->assertDatabaseHas('obras', ['direccion' => 'La Paz 1600', 'estado' => 'presupuestando']);

    $obra = Obra::first();
    expect($obra->estado)->toBe(EstadoObra::Presupuestando);
    expect($obra->participantes)->toHaveCount(2);
    expect((float) $obra->participantes->firstWhere('id', $marce->id)->pivot->porcentaje)->toBe(60.0);
});

test('guarda los tipos de trabajo y la descripción de la obra', function () {
    $user = User::factory()->create();
    $socio = User::factory()->create();

    $this->actingAs($user)->post(route('obras.store'), [
        'cliente_nombre' => 'Juan Pérez',
        'direccion' => 'Calle 1',
        'descripcion' => 'Obra de prueba',
        'fecha_alta' => '2026-09-01',
        'trabajos' => [
            ['nombre' => 'Pintura', 'superficie_m2' => '120'],
            ['nombre' => 'Revoque', 'superficie_m2' => null],
        ],
        'participantes' => [['user_id' => $socio->id, 'porcentaje' => 100]],
    ])->assertRedirect(route('obras.index'));

    $this->assertDatabaseHas('obras', ['direccion' => 'Calle 1', 'descripcion' => 'Obra de prueba']);
    $this->assertDatabaseHas('obra_trabajos', ['nombre' => 'Pintura', 'superficie_m2' => '120.00']);
    expect(ObraTrabajo::count())->toBe(2);
});

test('reutiliza un cliente existente con el mismo nombre', function () {
    $user = User::factory()->create();
    $socio = User::factory()->create();
    Cliente::factory()->create(['nombre' => 'Juan Pérez']);

    $this->actingAs($user)->post(route('obras.store'), [
        'cliente_nombre' => 'Juan Pérez',
        'direccion' => 'Saavedra 1234',
        'fecha_alta' => '2026-09-01',
        'participantes' => [['user_id' => $socio->id, 'porcentaje' => 100]],
    ]);

    expect(Cliente::where('nombre', 'Juan Pérez')->count())->toBe(1);
});

test('rechaza si los porcentajes no suman 100', function () {
    $user = User::factory()->create();
    $marce = User::factory()->create();
    $lucho = User::factory()->create();

    $this->actingAs($user)
        ->from(route('obras.create'))
        ->post(route('obras.store'), [
            'cliente_nombre' => 'Cliente X',
            'direccion' => 'Calle 1',
            'fecha_alta' => '2026-09-01',
            'participantes' => [
                ['user_id' => $marce->id, 'porcentaje' => 60],
                ['user_id' => $lucho->id, 'porcentaje' => 30],
            ],
        ])
        ->assertRedirect(route('obras.create'))
        ->assertSessionHasErrors('participantes');

    expect(Obra::count())->toBe(0);
});

test('rechaza si no hay participantes', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from(route('obras.create'))
        ->post(route('obras.store'), [
            'cliente_nombre' => 'Cliente X',
            'direccion' => 'Calle 1',
            'fecha_alta' => '2026-09-01',
            'participantes' => [],
        ])
        ->assertSessionHasErrors('participantes');

    expect(Obra::count())->toBe(0);
});

test('no permite repetir el mismo socio', function () {
    $user = User::factory()->create();
    $socio = User::factory()->create();

    $this->actingAs($user)
        ->from(route('obras.create'))
        ->post(route('obras.store'), [
            'cliente_nombre' => 'Cliente X',
            'direccion' => 'Calle 1',
            'fecha_alta' => '2026-09-01',
            'participantes' => [
                ['user_id' => $socio->id, 'porcentaje' => 50],
                ['user_id' => $socio->id, 'porcentaje' => 50],
            ],
        ])
        ->assertSessionHasErrors('participantes.1.user_id');

    expect(Obra::count())->toBe(0);
});
