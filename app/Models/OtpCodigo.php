<?php

namespace App\Models;

use Database\Factories\OtpCodigoFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Código OTP de un solo uso para iniciar sesión por teléfono.
 * Guarda solo hashes (HMAC) del teléfono y del código, nunca los valores en claro.
 *
 * @property int $id
 * @property string $correo_hash
 * @property string $codigo_hash
 * @property int $intentos
 * @property Carbon $expira_at
 * @property Carbon|null $consumido_at
 */
class OtpCodigo extends Model
{
    /** @use HasFactory<OtpCodigoFactory> */
    use HasFactory;

    protected $table = 'otp_codigos';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'correo_hash',
        'codigo_hash',
        'intentos',
        'expira_at',
        'consumido_at',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'correo_hash',
        'codigo_hash',
    ];

    /**
     * Conversiones automáticas de columnas a tipos de PHP.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'intentos' => 'integer',
            'expira_at' => 'datetime',
            'consumido_at' => 'datetime',
        ];
    }

    /**
     * Códigos que aún se pueden usar: no consumidos y no vencidos.
     *
     * Se invoca sin el prefijo: `OtpCodigo::vigentes()`.
     *
     * @param  Builder<OtpCodigo>  $query
     * @return Builder<OtpCodigo>
     */
    public function scopeVigentes(Builder $query): Builder
    {
        return $query->whereNull('consumido_at')->where('expira_at', '>', now());
    }

    /**
     * Indica si el código ya venció.
     */
    public function haExpirado(): bool
    {
        return $this->expira_at->isPast();
    }

    /**
     * Indica si el código ya fue usado.
     */
    public function estaConsumido(): bool
    {
        return $this->consumido_at !== null;
    }
}
