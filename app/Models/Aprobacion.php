<?php

namespace App\Models;

use Database\Factories\AprobacionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $presupuesto_id
 * @property int $socio_id
 * @property Carbon $fecha
 */
#[Fillable(['presupuesto_id', 'socio_id', 'fecha'])]
class Aprobacion extends Model
{
    /** @use HasFactory<AprobacionFactory> */
    use HasFactory;

    protected $table = 'aprobaciones';

    // PK compuesta (presupuesto_id, socio_id): sin id autoincremental ni timestamps.
    public $incrementing = false;

    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fecha' => 'datetime',
        ];
    }

    /**
     * Presupuesto aprobado.
     *
     * @return BelongsTo<Presupuesto, $this>
     */
    public function presupuesto(): BelongsTo
    {
        return $this->belongsTo(Presupuesto::class);
    }

    /**
     * Socio que aprobó.
     *
     * @return BelongsTo<User, $this>
     */
    public function socio(): BelongsTo
    {
        return $this->belongsTo(User::class, 'socio_id');
    }
}
