<?php

namespace App\Models;

use Database\Factories\ConversacionIaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Conversación de un día entre una persona y el asistente de IA. El equipo profesional no la ve.
 */
class ConversacionIa extends Model
{
    /** @use HasFactory<ConversacionIaFactory> */
    use HasFactory;

    // Laravel deduciría "conversacion_ias"; se declara la tabla (convención del proyecto).
    protected $table = 'conversaciones_ia';

    protected $fillable = ['app_user_id', 'fecha'];

    protected function casts(): array
    {
        return ['fecha' => 'date'];
    }

    /** @return BelongsTo<AppUser, $this> */
    public function appUser(): BelongsTo
    {
        return $this->belongsTo(AppUser::class, 'app_user_id');
    }

    /** @return HasMany<MensajeIa, $this> */
    public function mensajes(): HasMany
    {
        return $this->hasMany(MensajeIa::class, 'conversacion_id')->orderBy('id');
    }
}
