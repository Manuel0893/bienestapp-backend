<?php

namespace App\Models;

use App\Enums\TipoDestino;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DestinoDerivacion extends Model
{
    protected $table = 'destinos_derivacion';

    protected $fillable = ['nombre', 'tipo', 'telefono'];

    protected function casts(): array
    {
        return [
            'tipo' => TipoDestino::class,
        ];
    }

    /** @return BelongsToMany<Comuna, $this> */
    public function comunas(): BelongsToMany
    {
        return $this->belongsToMany(
            Comuna::class,
            'comuna_destino_derivacion',
            'destino_derivacion_id',
            'comuna_id',
        );
    }

    // La FK en caso_eventos se llama `destino_id`, no la que Laravel deduciría.
    /** @return HasMany<CasoEvento, $this> */
    public function eventos(): HasMany
    {
        return $this->hasMany(CasoEvento::class, 'destino_id');
    }
}
