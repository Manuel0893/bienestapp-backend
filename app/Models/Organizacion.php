<?php

namespace App\Models;

use App\Enums\TipoOrganizacion;
use Database\Factories\OrganizacionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Empresa o escuela a la que pertenecen las personas. Se une por el código de invitación.
 */
class Organizacion extends Model
{
    /** @use HasFactory<OrganizacionFactory> */
    use HasFactory;

    protected $table = 'organizaciones';

    protected $fillable = ['nombre', 'tipo', 'codigo_invitacion', 'activa'];

    protected function casts(): array
    {
        return [
            'tipo' => TipoOrganizacion::class,
            'activa' => 'boolean',
        ];
    }

    /**
     * Código legible para dictar o escribir: letras y números sin los confusos (0/O, 1/I).
     */
    public static function generarCodigo(): string
    {
        do {
            $codigo = collect(str_split(Str::upper(Str::random(40))))
                ->reject(fn (string $c): bool => in_array($c, ['0', 'O', '1', 'I', 'L'], true))
                ->take(8)
                ->implode('');
        } while (strlen($codigo) < 8 || self::query()->where('codigo_invitacion', $codigo)->exists());

        return $codigo;
    }

    /**
     * Busca una organización activa por su código (sin distinguir mayúsculas ni espacios).
     */
    public static function activaPorCodigo(string $codigo): ?self
    {
        return self::query()
            ->where('activa', true)
            ->where('codigo_invitacion', Str::upper(trim($codigo)))
            ->first();
    }

    /** @return HasMany<AppUser, $this> */
    public function appUsers(): HasMany
    {
        return $this->hasMany(AppUser::class, 'organizacion_id');
    }
}
