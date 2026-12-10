<?php

namespace App\Models;

use App\Services\ConsentimientoService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TipoConsentimiento extends Model
{
    protected $table = 'tipos_consentimiento';

    protected $fillable = ['codigo', 'descripcion'];

    /** @return HasMany<Consentimiento, $this> */
    public function consentimientos(): HasMany
    {
        return $this->hasMany(Consentimiento::class, 'tipo_consentimiento_id');
    }

    /**
     * Permisos que se pueden ofrecer hoy. Con la IA apagada (`asistente.habilitado`), el permiso
     * «Usar el asistente de IA» no se ofrece ni se puede otorgar. Se usa sin el prefijo: `TipoConsentimiento::disponibles()`.
     *
     * @param  Builder<TipoConsentimiento>  $query
     * @return Builder<TipoConsentimiento>
     */
    public function scopeDisponibles(Builder $query): Builder
    {
        // `alertar_contactos` perteneció al módulo de contactos de confianza (retirado): puede seguir en
        // bases antiguas, pero ya no se ofrece.
        $query->where('codigo', '!=', 'alertar_contactos');

        if (config('asistente.habilitado')) {
            return $query;
        }

        return $query->where('codigo', '!=', ConsentimientoService::USAR_ASISTENTE_IA);
    }
}
