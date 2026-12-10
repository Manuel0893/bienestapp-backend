<?php

namespace App\Models;

use App\Enums\EstadoCheckIn;
use App\Enums\MotivoCheckIn;
use Database\Factories\CheckInFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CheckIn extends Model
{
    /** @use HasFactory<CheckInFactory> */
    use HasFactory;

    protected $table = 'check_ins';

    protected $fillable = [
        'app_user_id',
        'estado',
        'motivo',
        'submotivo',
        'nota',
        'registrado_at',
    ];

    protected function casts(): array
    {
        return [
            'estado' => EstadoCheckIn::class,
            'motivo' => MotivoCheckIn::class,
            'registrado_at' => 'datetime',
        ];
    }
    // ----relaciones

    // "un check-in pertenece a un usuario de la app"
    /** @return BelongsTo<AppUser, $this> */
    public function appUser(): BelongsTo
    {
        return $this->belongsTo(AppUser::class, 'app_user_id');
    }

    // ── Scopes (consultas reutilizables) ──────────────────────
    // Un método que empieza con "scope" se usa sin ese prefijo:
    // scopeUltimosDias() se llama como CheckIn::ultimosDias(7).

    /**
     * Check-ins de los últimos N días (para el gráfico de ánimo, RF1.5).
     *
     * @param  Builder<CheckIn>  $query
     * @return Builder<CheckIn>
     */
    public function scopeUltimosDias(Builder $query, int $dias): Builder
    {
        return $query->where('registrado_at', '>=', now()->subDays($dias));
    }

    /**
     * Solo respuestas reales, no omitidas (para detectar tendencias, RF 1.6).
     *
     * @param  Builder<CheckIn>  $query
     * @return Builder<CheckIn>
     */
    public function scopeRespondidos(Builder $query): Builder
    {
        return $query->where('estado', '!=', EstadoCheckIn::Omitido);
    }

    /**
     * Excluye los omitidos de días en que la persona respondió después (respuesta tardía):
     * esos días cuentan como respondidos para el triaje. El omitido queda guardado para las métricas.
     *
     * @param  Builder<CheckIn>  $query
     * @return Builder<CheckIn>
     */
    public function scopeVigentes(Builder $query): Builder
    {
        return $query->where(function (Builder $q): void {
            $q->where('estado', '!=', EstadoCheckIn::Omitido)
                ->orWhereNotExists(function ($sub): void {
                    $sub->from('check_ins as respuesta')
                        ->whereColumn('respuesta.app_user_id', 'check_ins.app_user_id')
                        ->where('respuesta.estado', '!=', EstadoCheckIn::Omitido->value)
                        ->whereRaw('date(respuesta.registrado_at) = date(check_ins.registrado_at)');
                });
        });
    }
}
