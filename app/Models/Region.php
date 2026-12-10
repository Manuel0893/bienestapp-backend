<?php

namespace App\Models;

use Database\Factories\RegionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Region extends Model
{
    /** @use HasFactory<RegionFactory> */
    use HasFactory;

    protected $table = 'regiones';

    protected $fillable = ['nombre'];

    /** @return HasMany<Comuna, $this> */
    public function comunas(): HasMany
    {
        return $this->hasMany(Comuna::class, 'region_id');
    }
}
