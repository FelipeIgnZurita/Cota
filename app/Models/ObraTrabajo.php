<?php

namespace App\Models;

use Database\Factories\ObraTrabajoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $obra_id
 * @property string $nombre
 * @property string|null $superficie_m2
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['obra_id', 'nombre', 'superficie_m2'])]
class ObraTrabajo extends Model
{
    /** @use HasFactory<ObraTrabajoFactory> */
    use HasFactory;

    protected $table = 'obra_trabajos';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'superficie_m2' => 'decimal:2',
        ];
    }

    /**
     * Obra a la que pertenece el trabajo.
     *
     * @return BelongsTo<Obra, $this>
     */
    public function obra(): BelongsTo
    {
        return $this->belongsTo(Obra::class);
    }
}
