<?php

namespace App\Models;

use Database\Factories\ComunaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Comuna extends Model
{
    /** @use HasFactory<ComunaFactory> */
    use HasFactory;

    protected $table = 'comunas';

    protected $fillable = ['region_id', 'nombre'];

    /** @return BelongsTo<Region, $this> */
    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'region_id');
    }

    /** @return HasMany<AppUser, $this> */
    public function appUsers(): HasMany
    {
        return $this->hasMany(AppUser::class, 'comuna_id');
    }

    // Destinos de derivación que atienden en esta comuna (tabla intermedia N a N).
    /** @return BelongsToMany<DestinoDerivacion, $this> */
    public function destinosDerivacion(): BelongsToMany
    {
        return $this->belongsToMany(
            DestinoDerivacion::class,
            'comuna_destino_derivacion',
            'comuna_id',
            'destino_derivacion_id',
        );
    }
}
