<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Rubro extends Model
{
    protected $table = 'rubros';

    protected $fillable = ['nombre'];

    public function appUsers(): HasMany
    {
        return $this->hasMany(AppUser::class, 'rubro_id');
    }
}
