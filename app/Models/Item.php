<?php

namespace App\Models;

use App\Enums\TipoItem;
use Database\Factories\ItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $rubro_id
 * @property int|null $item_frecuente_id
 * @property int|null $contratista_id
 * @property TipoItem $tipo
 * @property string $descripcion
 * @property string $unidad
 * @property string $cantidad
 * @property string $precio_unitario
 * @property bool $bonificado
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['rubro_id', 'item_frecuente_id', 'contratista_id', 'tipo', 'descripcion', 'unidad', 'cantidad', 'precio_unitario', 'bonificado'])]
class Item extends Model
{
    /** @use HasFactory<ItemFactory> */
    use HasFactory;

    protected $table = 'items';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tipo' => TipoItem::class,
            'cantidad' => 'decimal:2',
            'precio_unitario' => 'decimal:2',
            'bonificado' => 'boolean',
        ];
    }

    /**
     * Rubro al que pertenece la línea.
     *
     * @return BelongsTo<Rubro, $this>
     */
    public function rubro(): BelongsTo
    {
        return $this->belongsTo(Rubro::class);
    }

    /**
     * Ítem frecuente del catálogo del que salió (opcional).
     *
     * @return BelongsTo<ItemFrecuente, $this>
     */
    public function itemFrecuente(): BelongsTo
    {
        return $this->belongsTo(ItemFrecuente::class);
    }

    /**
     * Contratista a cargo (solo para mano de obra, opcional).
     *
     * @return BelongsTo<Contratista, $this>
     */
    public function contratista(): BelongsTo
    {
        return $this->belongsTo(Contratista::class);
    }
}
