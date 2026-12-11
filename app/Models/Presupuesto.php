<?php

namespace App\Models;

use App\Enums\EstadoPresupuesto;
use Database\Factories\PresupuestoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $obra_id
 * @property int $numero
 * @property int $version
 * @property bool $vigente
 * @property EstadoPresupuesto $estado
 * @property Carbon $fecha
 * @property string $porc_beneficio
 * @property string $porc_anticipo
 * @property bool $con_iva
 * @property int $validez_dias
 * @property string|null $notas
 * @property int $modificado_por
 * @property Carbon $modificado_en
 */
#[Fillable(['obra_id', 'numero', 'version', 'vigente', 'estado', 'fecha', 'porc_beneficio', 'porc_anticipo', 'con_iva', 'validez_dias', 'notas', 'modificado_por', 'modificado_en'])]
class Presupuesto extends Model
{
    /** @use HasFactory<PresupuestoFactory> */
    use HasFactory;

    protected $table = 'presupuestos';

    /**
     * Esta tabla no usa created_at/updated_at; el seguimiento va por
     * modificado_por / modificado_en.
     */
    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'estado' => EstadoPresupuesto::class,
            'fecha' => 'date',
            'modificado_en' => 'datetime',
            'porc_beneficio' => 'decimal:2',
            'porc_anticipo' => 'decimal:2',
            'vigente' => 'boolean',
            'con_iva' => 'boolean',
        ];
    }

    /**
     * Obra a la que pertenece el presupuesto.
     *
     * @return BelongsTo<Obra, $this>
     */
    public function obra(): BelongsTo
    {
        return $this->belongsTo(Obra::class);
    }

    /**
     * Rubros del presupuesto.
     *
     * @return HasMany<Rubro, $this>
     */
    public function rubros(): HasMany
    {
        return $this->hasMany(Rubro::class);
    }

    /**
     * Aprobaciones de los participantes sobre este presupuesto.
     *
     * @return HasMany<Aprobacion, $this>
     */
    public function aprobaciones(): HasMany
    {
        return $this->hasMany(Aprobacion::class);
    }
}
