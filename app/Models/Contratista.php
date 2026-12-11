<?php

namespace App\Models;

use Database\Factories\ContratistaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $nombre
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['nombre'])]
class Contratista extends Model
{
    /** @use HasFactory<ContratistaFactory> */
    use HasFactory;

    protected $table = 'contratistas';

    /**
     * Ítems de mano de obra a cargo de este contratista.
     *
     * @return HasMany<Item, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(Item::class);
    }
}
