<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccesoExcepcional extends Model
{
    protected $table = 'accesos_excepcionales';

    // La tabla solo tiene `created_at`.
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'motivo', 'vence_at', 'cerrado_at'];

    protected function casts(): array
    {
        return [
            'vence_at' => 'datetime',
            'cerrado_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Accesos que siguen abiertos: no cerrados a mano y aún dentro de su vigencia.
     * Se usa sin el prefijo: `AccesoExcepcional::vigentes()->get()`.
     *
     * @param  Builder<AccesoExcepcional>  $query
     * @return Builder<AccesoExcepcional>
     */
    public function scopeVigentes(Builder $query): Builder
    {
        return $query->whereNull('cerrado_at')->where('vence_at', '>', now());
    }
}
