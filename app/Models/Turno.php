<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Turno extends Model
{
    protected $table = 'turnos';

    protected $fillable = ['inicio', 'fin'];

    protected function casts(): array
    {
        return [
            'inicio' => 'datetime',
            'fin' => 'datetime',
        ];
    }

    /** @return BelongsToMany<Profesional, $this> */
    public function profesionales(): BelongsToMany
    {
        return $this->belongsToMany(Profesional::class, 'profesional_turno', 'turno_id', 'profesional_id')
            ->withPivot('rol');
    }
}
