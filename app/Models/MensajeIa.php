<?php

namespace App\Models;

use App\Enums\RolMensajeIa;
use Database\Factories\MensajeIaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Un mensaje del chat de apoyo. `contenido` va cifrado y oculto.
 */
class MensajeIa extends Model
{
    /** @use HasFactory<MensajeIaFactory> */
    use HasFactory;

    protected $table = 'mensajes_ia';

    protected $fillable = [
        'conversacion_id',
        'rol',
        'contenido',
        'ofrecer_profesional',
        'es_crisis',
        'modelo',
        'version_prompt',
    ];

    protected $hidden = ['contenido'];

    protected function casts(): array
    {
        return [
            'rol' => RolMensajeIa::class,
            'contenido' => 'encrypted',
            'ofrecer_profesional' => 'boolean',
            'es_crisis' => 'boolean',
        ];
    }

    /** @return BelongsTo<ConversacionIa, $this> */
    public function conversacion(): BelongsTo
    {
        return $this->belongsTo(ConversacionIa::class, 'conversacion_id');
    }
}
