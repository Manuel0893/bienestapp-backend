<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Consentimiento extends Model
{
    protected $table = 'consentimientos';

    protected $fillable = [
        'app_user_id',
        'tipo_consentimiento_id',
        'otorgado_at',
        'revocado_at',
    ];

    protected function casts(): array
    {
        return [
            'otorgado_at' => 'datetime',
            'revocado_at' => 'datetime',
        ];
    }

    public function appUser(): BelongsTo
    {
        return $this->belongsTo(AppUser::class, 'app_user_id');
    }

    public function tipoConsentimiento(): BelongsTo
    {
        return $this->belongsTo(TipoConsentimiento::class, 'tipo_consentimiento_id');
    }

    // Consentimientos vigentes: los que no han sido revocados.
    public function scopeActivos(Builder $query): Builder
    {
        return $query->whereNull('revocado_at');
    }
}
