<?php

namespace App\Models;

use App\Enums\DestinatarioLlamada;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Llamada registrada por un profesional en un caso rojo (a quién y qué ocurrió).
 * `detalle` es clínico: va cifrado y oculto, como `NotaClinica::contenido`.
 *
 * @property int $id
 * @property int $caso_id
 * @property int $user_id
 * @property DestinatarioLlamada $destinatario
 * @property string $detalle
 */
class LlamadaCaso extends Model
{
    protected $table = 'llamadas_caso';

    /**
     * @var list<string>
     */
    protected $fillable = ['caso_id', 'user_id', 'destinatario', 'detalle'];

    /**
     * @var list<string>
     */
    protected $hidden = ['detalle'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'destinatario' => DestinatarioLlamada::class,
            'detalle' => 'encrypted',
        ];
    }

    /**
     * @return BelongsTo<Caso, $this>
     */
    public function caso(): BelongsTo
    {
        return $this->belongsTo(Caso::class, 'caso_id');
    }

    /**
     * Profesional que hizo la llamada.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
