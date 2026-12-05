<?php

use App\Enums\EstadoObra;

test('permite las transiciones válidas', function () {
    expect(EstadoObra::Presupuestando->puedeTransicionarA(EstadoObra::Presupuestada))->toBeTrue();
    expect(EstadoObra::Presupuestada->puedeTransicionarA(EstadoObra::Aceptada))->toBeTrue();
    expect(EstadoObra::Presupuestada->puedeTransicionarA(EstadoObra::EnNegociacion))->toBeTrue();
    expect(EstadoObra::EnNegociacion->puedeTransicionarA(EstadoObra::Presupuestada))->toBeTrue();
    expect(EstadoObra::Aceptada->puedeTransicionarA(EstadoObra::EnObra))->toBeTrue();
    expect(EstadoObra::EnObra->puedeTransicionarA(EstadoObra::AjusteDeCuentas))->toBeTrue();
    expect(EstadoObra::EnObra->puedeTransicionarA(EstadoObra::Cancelada))->toBeTrue();
    expect(EstadoObra::AjusteDeCuentas->puedeTransicionarA(EstadoObra::Terminada))->toBeTrue();
    expect(EstadoObra::Cancelada->puedeTransicionarA(EstadoObra::EnNegociacion))->toBeTrue();
});

test('rechaza transiciones inválidas', function () {
    expect(EstadoObra::Presupuestando->puedeTransicionarA(EstadoObra::Terminada))->toBeFalse();
    expect(EstadoObra::Terminada->puedeTransicionarA(EstadoObra::EnObra))->toBeFalse();
    expect(EstadoObra::Aceptada->puedeTransicionarA(EstadoObra::Presupuestando))->toBeFalse();
});

test('solo se registran movimientos en Aceptada, En obra o Ajuste de cuentas', function () {
    expect(EstadoObra::Aceptada->permiteMovimientos())->toBeTrue();
    expect(EstadoObra::EnObra->permiteMovimientos())->toBeTrue();
    expect(EstadoObra::AjusteDeCuentas->permiteMovimientos())->toBeTrue();

    expect(EstadoObra::Presupuestando->permiteMovimientos())->toBeFalse();
    expect(EstadoObra::Terminada->permiteMovimientos())->toBeFalse();
});
