<?php

namespace App\Models;

use App\Enums\EstadoCaso;
use App\Enums\NivelCaso;
use Carbon\Carbon;
use Database\Factories\CasoFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Atributos calculados al vuelo (no son columnas): los agrega ResumenPanelService.
 *
 * @property-read string|null $eventos_max_created_at
 * @property-read string|null $notas_max_created_at
 * @property Carbon $ultima_actividad
 */
class Caso extends Model
{
    /** @use HasFactory<CasoFactory> */
    use HasFactory;

    protected $table = 'casos';

    protected $fillable = [
        'app_user_id',
        'asignado_a',
        'nivel',
        'estado',
        'abierto_at',
        'cerrado_at',
        'resuelto_verde',
    ];

    protected function casts(): array
    {
        return [
            'nivel' => NivelCaso::class,
            'estado' => EstadoCaso::class,
            'abierto_at' => 'datetime',
            'cerrado_at' => 'datetime',
            'resuelto_verde' => 'boolean',
        ];
    }

    /** @return BelongsTo<AppUser, $this> */
    public function appUser(): BelongsTo
    {
        // `withTrashed` incluye a quien eliminó su cuenta: el caso es un registro clínico y sigue siendo visible.
        return $this->belongsTo(AppUser::class, 'app_user_id')->withTrashed();
    }

    // El profesional asignado es un User del panel (casos.asignado_a -> users.id).
    /** @return BelongsTo<User, $this> */
    public function profesional(): BelongsTo
    {
        return $this->belongsTo(User::class, 'asignado_a');
    }

    /** @return HasMany<CasoEvento, $this> */
    public function eventos(): HasMany
    {
        return $this->hasMany(CasoEvento::class, 'caso_id');
    }

    /** @return HasMany<NotaClinica, $this> */
    public function notas(): HasMany
    {
        return $this->hasMany(NotaClinica::class, 'caso_id');
    }

    /**
     * Llamadas registradas por los profesionales en un caso rojo.
     *
     * @return HasMany<OrientacionIa, $this>
     */
    public function orientaciones(): HasMany
    {
        return $this->hasMany(OrientacionIa::class, 'caso_id');
    }

    /** @return HasMany<LlamadaCaso, $this> */
    public function llamadas(): HasMany
    {
        return $this->hasMany(LlamadaCaso::class, 'caso_id');
    }

    /** @return BelongsToMany<Motivo, $this> */
    public function motivos(): BelongsToMany
    {
        return $this->belongsToMany(Motivo::class, 'caso_motivo', 'caso_id', 'motivo_id')
            ->withPivot('detectado_at');
    }

    /**
     * Se usa sin el prefijo: Caso::abiertos()->get()
     *
     * @param  Builder<Caso>  $query
     * @return Builder<Caso>
     */
    public function scopeAbiertos(Builder $query): Builder
    {
        return $query->where('estado', '!=', EstadoCaso::Cerrado);
    }

    /**
     * Casos que un profesional puede ver: los sin asignar (bandeja) y los suyos.
     * Refleja la regla de CasoPolicy::view, pero filtrando en la consulta.
     *
     * Se usa sin el prefijo: `Caso::visiblesPara($user)->get()`.
     *
     * @param  Builder<Caso>  $query
     * @return Builder<Caso>
     */
    public function scopeVisiblesPara(Builder $query, User $user): Builder
    {
        // Los supervisores ven todos los casos (para poder reasignarlos o reabrirlos); también un
        // administrador con acceso excepcional vigente (solo lectura).
        if ($user->profesional?->es_supervisor === true || $user->tieneAccesoExcepcional()) {
            return $query;
        }

        // Agrupar el OR dentro de una función evita que se mezcle con otros `where` encadenados.
        return $query->where(function (Builder $visibles) use ($user): void {
            $visibles->whereNull('asignado_a')->orWhere('asignado_a', $user->id);
        });
    }

    /**
     * Orden de la bandeja: primero los rojos, luego los sin asignar y, a igualdad, los más antiguos.
     *
     * @param  Builder<Caso>  $query
     * @return Builder<Caso>
     */
    public function scopeEnOrdenDeBandeja(Builder $query): Builder
    {
        return $query
            ->orderByRaw('case when nivel = ? then 0 else 1 end', [NivelCaso::Rojo->value])
            ->orderByRaw('asignado_a is null desc')
            ->orderBy('created_at');
    }
}
