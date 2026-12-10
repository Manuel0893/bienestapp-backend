<?php

namespace App\Models;

use App\Enums\EstadoRevisionOrientacion;
use App\Enums\NivelOrientacion;
use Database\Factories\OrientacionIaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Orientación de apoyo que la IA entrega al profesional a partir de un check-in.
 * No es un diagnóstico: el profesional la confirma o la descarta (`estado_revision`).
 */
class OrientacionIa extends Model
{
    /** @use HasFactory<OrientacionIaFactory> */
    use HasFactory;

    // Laravel deduciría "orientacion_ias"; se declara la tabla (convención del proyecto).
    protected $table = 'orientaciones_ia';

    protected $fillable = [
        'caso_id',
        'check_in_id',
        'nivel_sugerido',
        'resumen',
        'senales',
        'modelo',
        'version_prompt',
        'estado_revision',
        'revisada_por',
        'revisada_at',
    ];

    protected $hidden = ['resumen', 'senales'];

    protected function casts(): array
    {
        return [
            'nivel_sugerido' => NivelOrientacion::class,
            'estado_revision' => EstadoRevisionOrientacion::class,
            'resumen' => 'encrypted',
            // `encrypted:array` cifra y guarda el array como JSON (en TS: JSON.stringify + cifrado).
            'senales' => 'encrypted:array',
            'revisada_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Caso, $this> */
    public function caso(): BelongsTo
    {
        return $this->belongsTo(Caso::class, 'caso_id');
    }

    /** @return BelongsTo<CheckIn, $this> */
    public function checkIn(): BelongsTo
    {
        return $this->belongsTo(CheckIn::class, 'check_in_id');
    }

    /** @return BelongsTo<User, $this> */
    public function revisadaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revisada_por');
    }
}
