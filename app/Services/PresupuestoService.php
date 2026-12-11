<?php

namespace App\Services;

use App\Enums\TipoItem;
use App\Models\Presupuesto;
use App\Models\Rubro;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

class PresupuestoService
{
    /**
     * Alícuota de IVA general (%), aplicada cuando el presupuesto es con IVA.
     */
    private const IVA = '21';

    /**
     * Calcula todos los totales del presupuesto a partir de sus rubros e ítems.
     *
     * Reglas (del contexto):
     * - Subtotal de línea = cantidad × precio unitario.
     * - Costo del rubro = suma de subtotales de líneas NO bonificadas (material + mano de obra).
     * - Precio (sin IVA) = costo × (1 + % de beneficio).
     * - Si el presupuesto es con IVA, se suma el 21% sobre el precio.
     * - Anticipo = precio (final) × % de anticipo.
     *
     * @return array{
     *     costo_material: string,
     *     costo_mano_obra: string,
     *     costo: string,
     *     ganancia: string,
     *     precio_sin_iva: string,
     *     iva: string,
     *     precio: string,
     *     anticipo: string,
     *     rubros: list<array{id: int, costo: string, precio: string}>
     * }
     */
    public function totales(Presupuesto $presupuesto): array
    {
        $presupuesto->loadMissing('rubros.items');

        $factor = $this->factorBeneficio($presupuesto->porc_beneficio);

        $totalMaterial = BigDecimal::zero();
        $totalManoObra = BigDecimal::zero();
        $rubros = [];

        foreach ($presupuesto->rubros as $rubro) {
            $material = BigDecimal::zero();
            $manoObra = BigDecimal::zero();

            foreach ($rubro->items as $item) {
                if ($item->bonificado) {
                    continue;
                }

                $subtotal = BigDecimal::of($item->cantidad)->multipliedBy($item->precio_unitario);

                if ($item->tipo === TipoItem::Material) {
                    $material = $material->plus($subtotal);
                } else {
                    $manoObra = $manoObra->plus($subtotal);
                }
            }

            $costoRubro = $material->plus($manoObra);

            $rubros[] = [
                'id' => $rubro->id,
                'costo' => $this->pesos($costoRubro),
                'precio' => $this->pesos($costoRubro->multipliedBy($factor)),
            ];

            $totalMaterial = $totalMaterial->plus($material);
            $totalManoObra = $totalManoObra->plus($manoObra);
        }

        $costo = $totalMaterial->plus($totalManoObra);
        $precioSinIva = $costo->multipliedBy($factor);
        $iva = $presupuesto->con_iva
            ? $precioSinIva->multipliedBy($this->fraccion(self::IVA))
            : BigDecimal::zero();
        $precio = $precioSinIva->plus($iva);
        $anticipo = $precio->multipliedBy($this->fraccion($presupuesto->porc_anticipo));

        return [
            'costo_material' => $this->pesos($totalMaterial),
            'costo_mano_obra' => $this->pesos($totalManoObra),
            'costo' => $this->pesos($costo),
            'ganancia' => $this->pesos($precioSinIva->minus($costo)),
            'precio_sin_iva' => $this->pesos($precioSinIva),
            'iva' => $this->pesos($iva),
            'precio' => $this->pesos($precio),
            'anticipo' => $this->pesos($anticipo),
            'rubros' => $rubros,
        ];
    }

    /**
     * Costo de un rubro (material + mano de obra, sin bonificados).
     */
    public function costoRubro(Rubro $rubro): BigDecimal
    {
        $rubro->loadMissing('items');

        $total = BigDecimal::zero();

        foreach ($rubro->items as $item) {
            if ($item->bonificado) {
                continue;
            }

            $total = $total->plus(BigDecimal::of($item->cantidad)->multipliedBy($item->precio_unitario));
        }

        return $total;
    }

    /**
     * Factor multiplicador del beneficio: 20% -> 1.20.
     */
    private function factorBeneficio(string $porcentaje): BigDecimal
    {
        return BigDecimal::one()->plus($this->fraccion($porcentaje));
    }

    /**
     * Pasa un porcentaje a fracción: "50.00" -> 0.5.
     */
    private function fraccion(string $porcentaje): BigDecimal
    {
        return BigDecimal::of($porcentaje)->dividedBy(100, 6, RoundingMode::HalfUp);
    }

    /**
     * Redondea a pesos con dos decimales y lo devuelve como string.
     */
    private function pesos(BigDecimal $valor): string
    {
        return (string) $valor->toScale(2, RoundingMode::HalfUp);
    }
}
