<?php

namespace App\Models;

use Database\Factories\DispositivoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Dispositivo desde el que un usuario de la app inició sesión.
 * Sirve para detectar accesos desde un dispositivo nuevo.
 *
 * @property int $id
 * @property int $app_user_id
 * @property string $nombre
 * @property string $identificador_hash
 * @property Carbon|null $ultimo_acceso_at
 */
class Dispositivo extends Model
{
    /** @use HasFactory<DispositivoFactory> */
    use HasFactory;

    protected $table = 'dispositivos';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'app_user_id',
        'nombre',
        'identificador_hash',
        'ultimo_acceso_at',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'identificador_hash',
    ];

    /**
     * Conversiones automáticas de columnas a tipos de PHP.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ultimo_acceso_at' => 'datetime',
        ];
    }

    /**
     * Usuario dueño del dispositivo.
     *
     * @return BelongsTo<AppUser, $this>
     */
    public function appUser(): BelongsTo
    {
        return $this->belongsTo(AppUser::class, 'app_user_id');
    }
}
