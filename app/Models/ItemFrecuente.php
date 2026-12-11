<?php

namespace App\Models;

use Database\Factories\ItemFrecuenteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $nombre
 * @property string $unidad
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['nombre', 'unidad'])]
class ItemFrecuente extends Model
{
    /** @use HasFactory<ItemFrecuenteFactory> */
    use HasFactory;

    protected $table = 'items_frecuentes';
}
