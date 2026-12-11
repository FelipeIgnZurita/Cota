<?php

namespace App\Models;

use Database\Factories\RubroFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $presupuesto_id
 * @property int $orden
 * @property string $nombre
 * @property string|null $descripcion
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['presupuesto_id', 'orden', 'nombre', 'descripcion'])]
class Rubro extends Model
{
    /** @use HasFactory<RubroFactory> */
    use HasFactory;

    protected $table = 'rubros';

    /**
     * Presupuesto al que pertenece el rubro.
     *
     * @return BelongsTo<Presupuesto, $this>
     */
    public function presupuesto(): BelongsTo
    {
        return $this->belongsTo(Presupuesto::class);
    }

    /**
     * Líneas (ítems) del rubro.
     *
     * @return HasMany<Item, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(Item::class);
    }
}
