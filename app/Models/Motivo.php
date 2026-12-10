<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Motivo extends Model
{
    protected $table = 'motivos';

    protected $fillable = ['nombre'];

    /** @return BelongsToMany<Caso, $this> */
    public function casos(): BelongsToMany
    {
        return $this->belongsToMany(Caso::class, 'caso_motivo', 'motivo_id', 'caso_id')
            ->withPivot('detectado_at');
    }
}
