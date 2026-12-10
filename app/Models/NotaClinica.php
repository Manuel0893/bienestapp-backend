<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotaClinica extends Model
{
    protected $table = 'notas_clinicas';

    protected $fillable = [
        'caso_id',
        'user_id',
        'contenido',
    ];

    protected $hidden = ['contenido'];

    protected function casts(): array
    {
        return [
            'contenido' => 'encrypted',
        ];
    }

    /** @return BelongsTo<Caso, $this> */
    public function caso(): BelongsTo
    {
        return $this->belongsTo(Caso::class, 'caso_id');
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
