<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Auditoría de una purga de datos personales (ver PurgaDatosService). Sin datos de personas.
 *
 * @property int $id
 * @property string $operador
 * @property string|null $criterio
 * @property int $cuentas
 */
class PurgaCuenta extends Model
{
    protected $table = 'purgas_cuentas';

    /**
     * @var list<string>
     */
    protected $fillable = ['operador', 'criterio', 'cuentas'];
}
