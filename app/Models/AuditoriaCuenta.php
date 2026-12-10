<?php

namespace App\Models;

use App\Enums\AccionCuenta;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditoriaCuenta extends Model
{
    protected $table = 'auditoria_cuentas';

    // La tabla solo tiene `created_at`: se le dice a Eloquent que no use `updated_at`.
    public const UPDATED_AT = null;

    protected $fillable = ['actor_id', 'objetivo_id', 'accion', 'detalle'];

    protected function casts(): array
    {
        return [
            'accion' => AccionCuenta::class,
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    /** @return BelongsTo<User, $this> */
    public function objetivo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'objetivo_id');
    }
}
