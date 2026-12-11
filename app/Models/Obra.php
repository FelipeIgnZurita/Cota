<?php

namespace App\Models;

use App\Enums\EstadoObra;
use Database\Factories\ObraFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $cliente_id
 * @property string $direccion
 * @property string|null $descripcion
 * @property string|null $precio
 * @property EstadoObra $estado
 * @property int|null $tiempo_estimado_dias
 * @property Carbon $fecha_alta
 * @property Carbon|null $fecha_terminada
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property bool $anticipo_realizado
 */
#[Fillable(['cliente_id', 'direccion', 'descripcion', 'precio', 'estado', 'tiempo_estimado_dias', 'fecha_alta', 'fecha_terminada', 'anticipo_realizado'])]
class Obra extends Model
{
    /** @use HasFactory<ObraFactory> */
    use HasFactory;

    protected $table = 'obras';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'estado' => EstadoObra::class,
            'fecha_alta' => 'date',
            'fecha_terminada' => 'date',
            'anticipo_realizado' => 'boolean',
            'precio' => 'decimal:2',
        ];
    }

    /**
     * Cliente que encarga la obra.
     *
     * @return BelongsTo<Cliente, $this>
     */
    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    /**
     * Socios que participan de la ganancia de esta obra, con su porcentaje.
     *
     * @return BelongsToMany<User, $this>
     */
    public function participantes(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'obra_participante')
            ->withPivot('porcentaje')
            ->withTimestamps();
    }

    /**
     * Cobros y pagos registrados en esta obra.
     *
     * @return HasMany<Movimiento, $this>
     */
    public function movimientos(): HasMany
    {
        return $this->hasMany(Movimiento::class);
    }

    /**
     * Presupuestos de la obra (se versionan).
     *
     * @return HasMany<Presupuesto, $this>
     */
    public function presupuestos(): HasMany
    {
        return $this->hasMany(Presupuesto::class);
    }

    /**
     * Tipos de trabajo de la obra, con su superficie (m²) opcional.
     *
     * @return HasMany<ObraTrabajo, $this>
     */
    public function trabajos(): HasMany
    {
        return $this->hasMany(ObraTrabajo::class);
    }
}
