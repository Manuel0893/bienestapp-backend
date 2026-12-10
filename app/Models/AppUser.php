<?php

namespace App\Models;

use App\Enums\RangoEdad;
use Database\Factories\AppUserFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;

/**
 * Usuario de la app móvil (seudónimo). Su identidad real vive en `identidades`
 * y se une SOLO por `codigo_interno`: no hay relación Eloquent hacia Identidad.
 *
 * Extiende Authenticatable (no Model) para poder autenticarse con el guard `app`
 * y usar políticas; HasApiTokens agrega createToken() y tokens() de Sanctum.
 *
 * @property int $id
 * @property string $codigo_interno
 * @property int $comuna_id
 * @property int|null $rubro_id
 * @property int|null $organizacion_id
 * @property int|null $cargo_id
 * @property string $alias
 * @property RangoEdad $rango_edad
 */
class AppUser extends Authenticatable
{
    /** @use HasFactory<AppUserFactory> */
    use HasApiTokens, HasFactory, SoftDeletes;

    protected $table = 'app_users';

    /**
     * Borrado lógico con columna en español: `delete()` rellena `eliminado_at` y las consultas
     * normales dejan de ver la fila (como un filtro `where eliminado_at is null` automático).
     */
    public const DELETED_AT = 'eliminado_at';

    /**
     * `codigo_interno` no está aquí a propósito: lo genera booted(), nadie lo asigna a mano.
     *
     * @var list<string>
     */
    protected $fillable = [
        'comuna_id',
        'rubro_id',
        'organizacion_id',
        'cargo_id',
        'alias',
        'rango_edad',
        'hora_checkin',
        'jornada_dias',
        'jornada_inicio',
        'jornada_fin',
        'pausado_hasta',
        'ayuda_habilitada_hasta',
    ];

    /**
     * Conversiones automáticas de columnas a tipos de PHP.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rango_edad' => RangoEdad::class,
            'pausado_hasta' => 'date',
            'ayuda_habilitada_hasta' => 'datetime',
            'politica_aceptada_at' => 'datetime',
        ];
    }

    /**
     * Días laborales de la persona. En la base es un texto "1,2,3,4,5"; en PHP es un arreglo de enteros.
     * `Attribute::make(get:, set:)` define cómo leer y cómo guardar la columna (como un getter y un setter en TS).
     *
     * @return Attribute<list<int>|null, list<int>|string>
     */
    protected function jornadaDias(): Attribute
    {
        return Attribute::make(
            get: fn (?string $valor): ?array => $valor === null ? null : array_map('intval', array_filter(explode(',', $valor), fn (string $dia): bool => $dia !== '')),
            set: fn (array|string $valor): string => is_array($valor) ? implode(',', array_unique($valor)) : $valor,
        );
    }

    /**
     * Engancha el evento "creating", que se dispara justo antes del INSERT,
     * para asignar el `codigo_interno` (UUID). `??=` asigna solo si el valor es null
     * (en TypeScript: `this.codigo ??= crypto.randomUUID()`).
     */
    protected static function booted(): void
    {
        static::creating(function (AppUser $appUser): void {
            $appUser->codigo_interno ??= (string) Str::uuid();
        });
    }

    /**
     * Comuna donde vive o trabaja el usuario.
     *
     * @return BelongsTo<Comuna, $this>
     */
    public function comuna(): BelongsTo
    {
        return $this->belongsTo(Comuna::class, 'comuna_id');
    }

    /**
     * Rubro laboral del usuario (opcional).
     *
     * @return BelongsTo<Organizacion, $this>
     */
    public function organizacion(): BelongsTo
    {
        return $this->belongsTo(Organizacion::class, 'organizacion_id');
    }

    /**
     * @return BelongsTo<Cargo, $this>
     */
    public function cargo(): BelongsTo
    {
        return $this->belongsTo(Cargo::class, 'cargo_id');
    }

    /**
     * @return BelongsTo<Rubro, $this>
     */
    public function rubro(): BelongsTo
    {
        return $this->belongsTo(Rubro::class, 'rubro_id');
    }

    /**
     * Check-ins diarios registrados por el usuario.
     *
     * @return HasMany<CheckIn, $this>
     */
    public function checkIns(): HasMany
    {
        return $this->hasMany(CheckIn::class, 'app_user_id');
    }

    /**
     * Conversaciones diarias con el asistente de IA.
     *
     * @return HasMany<ConversacionIa, $this>
     */
    public function conversacionesIa(): HasMany
    {
        return $this->hasMany(ConversacionIa::class, 'app_user_id');
    }

    /**
     * Casos (amarillos o rojos) abiertos a partir de sus check-ins.
     *
     * @return HasMany<Caso, $this>
     */
    public function casos(): HasMany
    {
        return $this->hasMany(Caso::class, 'app_user_id');
    }

    /**
     * Consentimientos otorgados o revocados por el usuario.
     *
     * @return HasMany<Consentimiento, $this>
     */
    public function consentimientos(): HasMany
    {
        return $this->hasMany(Consentimiento::class, 'app_user_id');
    }

    /**
     * Dispositivos desde los que el usuario ha iniciado sesión.
     *
     * @return HasMany<Dispositivo, $this>
     */
    public function dispositivos(): HasMany
    {
        return $this->hasMany(Dispositivo::class, 'app_user_id');
    }
}
