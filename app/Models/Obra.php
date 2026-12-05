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
 * @property EstadoObra $estado
 * @property int|null $tiempo_estimado_dias
 * @property Carbon $fecha_alta
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['cliente_id', 'direccion', 'estado', 'tiempo_estimado_dias', 'fecha_alta'])]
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
}
