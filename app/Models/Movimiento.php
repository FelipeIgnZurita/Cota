<?php

namespace App\Models;

use App\Enums\MedioPago;
use App\Enums\TipoMovimiento;
use Database\Factories\MovimientoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $obra_id
 * @property int $socio_id
 * @property TipoMovimiento $tipo
 * @property Carbon $fecha
 * @property string $monto
 * @property MedioPago $medio
 * @property string|null $concepto
 * @property string|null $detalle
 * @property bool $es_adelanto
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['obra_id', 'socio_id', 'tipo', 'fecha', 'monto', 'medio', 'concepto', 'detalle', 'es_adelanto'])]
class Movimiento extends Model
{
    /** @use HasFactory<MovimientoFactory> */
    use HasFactory;

    protected $table = 'movimientos';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tipo' => TipoMovimiento::class,
            'medio' => MedioPago::class,
            'fecha' => 'date',
            'monto' => 'decimal:2',
            'es_adelanto' => 'boolean',
        ];
    }

    /**
     * Obra a la que pertenece el movimiento.
     *
     * @return BelongsTo<Obra, $this>
     */
    public function obra(): BelongsTo
    {
        return $this->belongsTo(Obra::class);
    }

    /**
     * Socio que puso o recibió la plata.
     *
     * @return BelongsTo<User, $this>
     */
    public function socio(): BelongsTo
    {
        return $this->belongsTo(User::class, 'socio_id');
    }
}
