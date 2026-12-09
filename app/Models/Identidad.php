<?php

namespace App\Models;

use Database\Factories\IdentidadFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use RuntimeException;

/**
 * Identidad real de una persona, separada de `app_users`.
 * Se une a AppUser SOLO por `codigo_interno`. No definir relaciones Eloquent aquí.
 *
 * `correo` identifica a la persona para entrar a la app (código por correo). Está cifrado (no se puede buscar);
 * `correo_hash` es su HMAC con pepper y sirve únicamente para encontrar la identidad a partir de un correo.
 * `telefono` es opcional: solo sirve para que un profesional llame a la persona en una emergencia.
 *
 * @property int $id
 * @property string $codigo_interno
 * @property string|null $telefono
 * @property string|null $correo
 * @property string|null $correo_hash
 * @property string|null $nombre_completo
 * @property string|null $rut
 */
class Identidad extends Model
{
    /** @use HasFactory<IdentidadFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'identidades';

    /**
     * Borrado lógico con columna en español: `delete()` rellena `eliminado_at` y las consultas
     * normales dejan de ver la fila (como un filtro `where eliminado_at is null` automático).
     */
    public const DELETED_AT = 'eliminado_at';

    /**
     * `correo_hash` no es asignable: lo calcula booted() a partir del correo.
     *
     * @var list<string>
     */
    protected $fillable = [
        'codigo_interno',
        'telefono',
        'correo',
        'nombre_completo',
        'rut',
    ];

    /**
     * $hidden evita que estos campos salgan al convertir el modelo a JSON/array.
     *
     * @var list<string>
     */
    protected $hidden = [
        'telefono',
        'correo',
        'correo_hash',
        'nombre_completo',
        'rut',
    ];

    /**
     * 'encrypted' cifra al guardar y descifra al leer, de forma transparente.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'telefono' => 'encrypted',
            'correo' => 'encrypted',
            'nombre_completo' => 'encrypted',
            'rut' => 'encrypted',
        ];
    }

    /**
     * Mantiene `correo_hash` sincronizado: el evento "saving" corre antes de cada
     * INSERT o UPDATE, y recalcula el hash solo si el correo cambió.
     */
    protected static function booted(): void
    {
        static::saving(function (Identidad $identidad): void {
            if ($identidad->isDirty('correo')) {
                $identidad->correo_hash = $identidad->correo === null ? null : self::hashDeCorreo($identidad->correo);
            }
        });
    }

    /**
     * Calcula el HMAC-SHA256 del correo con el pepper de `config/otp.php`.
     * Normaliza antes (minúsculas y sin espacios) para que "Ana@Correo.cl " y "ana@correo.cl"
     * produzcan el mismo hash.
     *
     * @throws RuntimeException si OTP_PEPPER no está configurado.
     */
    public static function hashDeCorreo(string $correo): string
    {
        $pepper = config('otp.pepper');

        if (! is_string($pepper) || $pepper === '') {
            throw new RuntimeException('OTP_PEPPER no está configurado.');
        }

        return hash_hmac('sha256', self::correoNormalizado($correo), $pepper);
    }

    /**
     * Correo en minúsculas y sin espacios alrededor.
     */
    public static function correoNormalizado(string $correo): string
    {
        return mb_strtolower(trim($correo));
    }

    /**
     * Teléfono sin espacios ni guiones: "+56 9 1234 5678" queda "+56912345678".
     */
    public static function telefonoNormalizado(string $telefono): string
    {
        return (string) preg_replace('/[^\d+]/', '', $telefono);
    }

    /**
     * Busca una identidad por correo usando su hash (el correo cifrado no es buscable).
     *
     * @param  Builder<Identidad>  $query
     * @return Builder<Identidad>
     */
    public function scopeConCorreo(Builder $query, string $correo): Builder
    {
        return $query->where('correo_hash', self::hashDeCorreo($correo));
    }
}
