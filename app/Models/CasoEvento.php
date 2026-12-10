<?php

namespace App\Models;

use App\Enums\TipoEventoCaso;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Historial de acciones de un caso. `user_id` nulo = evento generado por el sistema.
 * Cada cambio de `casos.estado` o `casos.asignado_a` debe crear un evento en la misma transacción.
 */
class CasoEvento extends Model
{
    protected $table = 'caso_eventos';

    protected $fillable = [
        'caso_id',
        'user_id',
        'destino_id',
        'tipo',
        'detalle',
    ];

    protected function casts(): array
    {
        return [
            'tipo' => TipoEventoCaso::class,
        ];
    }

    /** @return BelongsTo<Caso, $this> */
    public function caso(): BelongsTo
    {
        return $this->belongsTo(Caso::class, 'caso_id');
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return BelongsTo<DestinoDerivacion, $this> */
    public function destino(): BelongsTo
    {
        return $this->belongsTo(DestinoDerivacion::class, 'destino_id');
    }
}
