<?php

namespace App\Http\Controllers;

use App\Enums\TipoMovimiento;
use App\Http\Requests\StoreMovimientoRequest;
use App\Models\Obra;
use App\Services\ObraService;
use Brick\Math\BigDecimal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class MovimientoController extends Controller
{
    /**
     * Registra un cobro o pago en una obra.
     *
     * Siempre lo registra el socio de la sesión. Solo se permite en obras
     * Aceptada, En obra o Ajuste de cuentas.
     */
    public function store(StoreMovimientoRequest $request, Obra $obra, ObraService $service): RedirectResponse
    {
        Gate::authorize('update', $obra);

        abort_unless($obra->estado->permiteMovimientos(), 403, 'No se pueden registrar movimientos en este estado.');

        $data = $request->validated();

        // No se puede cobrar más que el precio de la obra (cuando ya tiene precio cargado).
        if ($data['tipo'] === TipoMovimiento::Cobro->value && $obra->precio !== null) {
            $restante = BigDecimal::of($obra->precio)->minus($service->cobrado($obra));

            if (BigDecimal::of($data['monto'])->isGreaterThan($restante)) {
                $restanteFmt = number_format((float) (string) $restante, 2, ',', '.');

                return back()->withErrors([
                    'monto' => "No se puede cobrar más que el precio de la obra. Falta cobrar \${$restanteFmt}.",
                ]);
            }
        }

        // El anticipo solo tiene sentido en un cobro; en un pago siempre es false.
        $esAdelanto = $data['tipo'] === TipoMovimiento::Cobro->value && ($data['es_adelanto'] ?? false);
        if ($esAdelanto) {
            $obra->anticipo_realizado = true;
            $obra->save();
        }

        $obra->movimientos()->create([
            'socio_id' => Auth::id(),
            'tipo' => $data['tipo'],
            'fecha' => $data['fecha'],
            'monto' => $data['monto'],
            'medio' => $data['medio'],
            'concepto' => $data['concepto'] ?? null,
            'detalle' => $data['detalle'] ?? null,
            'es_adelanto' => $esAdelanto,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Movimiento registrado.']);

        return redirect()->route('obras.show', $obra);
    }
}
