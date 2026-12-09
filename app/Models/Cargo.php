<?php

namespace App\Models;

use App\Enums\TipoOrganizacion;
use Database\Factories\CargoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Cargo que puede tener una persona, según el tipo de su organización.
 */
class Cargo extends Model
{
    /** @use HasFactory<CargoFactory> */
    use HasFactory;

    protected $table = 'cargos';

    protected $fillable = ['tipo_organizacion', 'nombre'];

    protected function casts(): array
    {
        return ['tipo_organizacion' => TipoOrganizacion::class];
    }
}
