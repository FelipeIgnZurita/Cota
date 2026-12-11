<?php

namespace App\Services;

use App\Enums\EstadoObra;
use App\Enums\TipoMovimiento;
use App\Models\Obra;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ObraService
{
    /**
     * Total cobrado al cliente en la obra.
     */
    public function cobrado(Obra $obra): BigDecimal
    {
        return $this->sumaPorTipo($obra, TipoMovimiento::Cobro);
    }

    /**
     * Total pagado (gastos) en la obra.
     */
    public function pagado(Obra $obra): BigDecimal
    {
        return $this->sumaPorTipo($obra, TipoMovimiento::Pago);
    }

    /**
     * Ganancia hasta el momento = cobrado − pagado.
     */
    public function ganancia(Obra $obra): BigDecimal
    {
        return $this->cobrado($obra)->minus($this->pagado($obra));
    }

    /**
     * Total cobrado en concepto de anticipo (cobros con es_adelanto).
     */
    public function anticipo(Obra $obra): BigDecimal
    {
        $total = BigDecimal::zero();

        $montos = $obra->movimientos()
            ->where('tipo', TipoMovimiento::Cobro->value)
            ->where('es_adelanto', true)
            ->pluck('monto');

        foreach ($montos as $monto) {
            $total = $total->plus($monto);
        }

        return $total;
    }

    /**
     * Avance de la obra (0 a 100), sin contar el anticipo:
     * (cobrado − anticipo) ÷ (precio − anticipo). Null si la obra no tiene precio.
     */
    public function avance(Obra $obra): ?int
    {
        if ($obra->precio === null) {
            return null;
        }

        $precio = BigDecimal::of($obra->precio);
        $anticipo = $this->anticipo($obra);
        $base = $precio->minus($anticipo);

        if ($base->isLessThanOrEqualTo(0)) {
            return $this->cobrado($obra)->isLessThan($precio) ? 0 : 100;
        }

        $ratio = $this->cobrado($obra)->minus($anticipo)->dividedBy($base, 4, RoundingMode::HalfUp);
        $porcentaje = (int) round(((float) (string) $ratio) * 100);

        return max(0, min(100, $porcentaje));
    }

    /**
     * Cambia el estado de la obra validando que la transición sea permitida.
     *
     * @throws RuntimeException si la transición no está permitida.
     */
    public function cambiarEstado(Obra $obra, EstadoObra $destino): void
    {
        if (! $obra->estado->puedeTransicionarA($destino)) {
            throw new RuntimeException(
                "No se puede pasar de {$obra->estado->etiqueta()} a {$destino->etiqueta()}.",
            );
        }

        $cambios = ['estado' => $destino];

        // Al terminar la obra se guarda la fecha; si se reactiva, se limpia.
        if ($destino === EstadoObra::Terminada) {
            $cambios['fecha_terminada'] = now()->toDateString();
        } elseif ($obra->estado === EstadoObra::Terminada) {
            $cambios['fecha_terminada'] = null;
        }

        $obra->update($cambios);
    }

    /**
     * Reparto de la obra entre sus participantes.
     *
     * Para cada participante: neto = cobró − pagó; parte = ganancia × su %;
     * compensación = neto − parte (redondeada a pesos enteros). Si es negativa,
     * tiene que poner plata; si es positiva, tiene que recibir. Las transferencias
     * emparejan a los que ponen con los que reciben.
     *
     * @return array{
     *     ganancia: string,
     *     participantes: list<array{id: int, name: string, porcentaje: string, cobrado: string, pagado: string, neto: string, parte: string, compensacion: string}>,
     *     transferencias: list<array{de: string, a: string, monto: string}>
     * }
     */
    public function reparto(Obra $obra): array
    {
        $participantes = DB::table('obra_participante')
            ->join('users', 'users.id', '=', 'obra_participante.user_id')
            ->where('obra_participante.obra_id', $obra->id)
            ->get(['users.id', 'users.name', 'obra_participante.porcentaje']);

        $cobradoPorSocio = [];
        $pagadoPorSocio = [];

        foreach ($obra->movimientos()->get(['socio_id', 'tipo', 'monto']) as $movimiento) {
            if ($movimiento->tipo === TipoMovimiento::Cobro) {
                $cobradoPorSocio[$movimiento->socio_id] = ($cobradoPorSocio[$movimiento->socio_id] ?? BigDecimal::zero())->plus($movimiento->monto);
            } else {
                $pagadoPorSocio[$movimiento->socio_id] = ($pagadoPorSocio[$movimiento->socio_id] ?? BigDecimal::zero())->plus($movimiento->monto);
            }
        }

        $ganancia = $this->ganancia($obra);

        $detalle = [];
        $ponen = [];
        $reciben = [];

        foreach ($participantes as $participante) {
            $cobrado = $cobradoPorSocio[$participante->id] ?? BigDecimal::zero();
            $pagado = $pagadoPorSocio[$participante->id] ?? BigDecimal::zero();
            $neto = $cobrado->minus($pagado);
            $parte = $ganancia->multipliedBy($this->fraccion((string) $participante->porcentaje));
            $compensacion = $neto->minus($parte)->toScale(0, RoundingMode::HalfUp);

            $detalle[] = [
                'id' => (int) $participante->id,
                'name' => $participante->name,
                'porcentaje' => (string) $participante->porcentaje,
                'cobrado' => (string) $cobrado->toScale(2, RoundingMode::HalfUp),
                'pagado' => (string) $pagado->toScale(2, RoundingMode::HalfUp),
                'neto' => (string) $neto->toScale(2, RoundingMode::HalfUp),
                'parte' => (string) $parte->toScale(2, RoundingMode::HalfUp),
                'compensacion' => (string) $compensacion,
            ];

            // Compensación positiva = tiene de más → pone/da. Negativa = le falta → recibe.
            if ($compensacion->isPositive()) {
                $ponen[] = ['name' => $participante->name, 'monto' => $compensacion];
            } elseif ($compensacion->isNegative()) {
                $reciben[] = ['name' => $participante->name, 'monto' => $compensacion->negated()];
            }
        }

        // Empareja a los que ponen plata con los que reciben.
        $transferencias = [];
        $i = 0;
        $j = 0;

        while ($i < count($ponen) && $j < count($reciben)) {
            $monto = $ponen[$i]['monto']->isLessThan($reciben[$j]['monto'])
                ? $ponen[$i]['monto']
                : $reciben[$j]['monto'];

            if ($monto->isPositive()) {
                $transferencias[] = [
                    'de' => $ponen[$i]['name'],
                    'a' => $reciben[$j]['name'],
                    'monto' => (string) $monto,
                ];
            }

            $ponen[$i]['monto'] = $ponen[$i]['monto']->minus($monto);
            $reciben[$j]['monto'] = $reciben[$j]['monto']->minus($monto);

            if ($ponen[$i]['monto']->isZero()) {
                $i++;
            }
            if ($reciben[$j]['monto']->isZero()) {
                $j++;
            }
        }

        return [
            'ganancia' => (string) $ganancia->toScale(2, RoundingMode::HalfUp),
            'participantes' => $detalle,
            'transferencias' => $transferencias,
        ];
    }

    /**
     * Pasa un porcentaje a fracción: "50" -> 0.5.
     */
    private function fraccion(string $porcentaje): BigDecimal
    {
        return BigDecimal::of($porcentaje)->dividedBy(100, 6, RoundingMode::HalfUp);
    }

    /**
     * Suma los montos de los movimientos de un tipo, con precisión decimal.
     */
    private function sumaPorTipo(Obra $obra, TipoMovimiento $tipo): BigDecimal
    {
        $total = BigDecimal::zero();

        $montos = $obra->movimientos()
            ->where('tipo', $tipo->value)
            ->pluck('monto');

        foreach ($montos as $monto) {
            $total = $total->plus($monto);
        }

        return $total;
    }
}
