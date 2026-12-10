<?php

namespace App\Models;

use Database\Factories\ProfesionalFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Profesional extends Model
{
    /** @use HasFactory<ProfesionalFactory> */
    use HasFactory;

    protected $table = 'profesionales';

    protected $fillable = [
        'user_id',
        'titulo',
        'registro_sis',
        'limite_casos',
        'es_supervisor',
        'validado_at',
    ];

    protected function casts(): array
    {
        return [
            'validado_at' => 'datetime',
            'es_supervisor' => 'boolean',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // `rol` (titular o respaldo) viene de la tabla intermedia; se lee como $turno->pivot->rol.
    /** @return BelongsToMany<Turno, $this> */
    public function turnos(): BelongsToMany
    {
        return $this->belongsToMany(Turno::class, 'profesional_turno', 'profesional_id', 'turno_id')
            ->withPivot('rol');
    }
}
