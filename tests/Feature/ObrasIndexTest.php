<?php

use App\Enums\EstadoObra;
use App\Models\Obra;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('el listado de obras requiere estar logueado', function () {
    $this->get(route('obras.index'))->assertRedirect(route('login'));
});

test('muestra solo las obras donde el socio participa', function () {
    $user = User::factory()->create();
    $otro = User::factory()->create();

    $mia = Obra::factory()->create(['direccion' => 'La mía']);
    $mia->participantes()->attach([$user->id => ['porcentaje' => 100]]);

    $ajena = Obra::factory()->create(['direccion' => 'La ajena']);
    $ajena->participantes()->attach([$otro->id => ['porcentaje' => 100]]);

    $this->actingAs($user)
        ->get(route('obras.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('obras/index')
            ->has('obras', 1)
            ->where('obras.0.direccion', 'La mía')
            ->where('obras.0.participantes', [$user->name])
        );
});

test('el resumen cuenta las obras por estado', function () {
    $user = User::factory()->create();

    foreach ([EstadoObra::Terminada, EstadoObra::EnObra, EstadoObra::Cancelada] as $estado) {
        $obra = Obra::factory()->create(['estado' => $estado]);
        $obra->participantes()->attach([$user->id => ['porcentaje' => 100]]);
    }

    $this->actingAs($user)
        ->get(route('obras.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('resumen.total', 3)
            ->where('resumen.completadas', 1)
            ->where('resumen.en_curso', 1)
            ->where('resumen.canceladas', 1)
        );
});

test('ordena las obras por fecha de alta, la más nueva primero', function () {
    $user = User::factory()->create();

    $vieja = Obra::factory()->create(['direccion' => 'Vieja', 'fecha_alta' => '2026-01-01']);
    $vieja->participantes()->attach([$user->id => ['porcentaje' => 100]]);
    $nueva = Obra::factory()->create(['direccion' => 'Nueva', 'fecha_alta' => '2026-10-01']);
    $nueva->participantes()->attach([$user->id => ['porcentaje' => 100]]);

    $this->actingAs($user)
        ->get(route('obras.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('obras.0.direccion', 'Nueva')
            ->where('obras.1.direccion', 'Vieja')
        );
});
