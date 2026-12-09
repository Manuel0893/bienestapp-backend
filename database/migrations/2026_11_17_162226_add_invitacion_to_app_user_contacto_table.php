<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Invitación al contacto de confianza: el enlace que recibe por SMS lleva un token del que aquí
     * solo se guarda el HMAC (`token_hash`), con vencimiento. Al aceptar se borra el hash.
     */
    public function up(): void
    {
        Schema::table('app_user_contacto', function (Blueprint $table) {
            $table->string('token_hash', 64)->nullable()->unique()->after('aceptado_at');
            $table->timestamp('invitacion_expira_at')->nullable()->after('token_hash');
        });
    }

    public function down(): void
    {
        Schema::table('app_user_contacto', function (Blueprint $table) {
            $table->dropUnique(['token_hash']);
            $table->dropColumn(['token_hash', 'invitacion_expira_at']);
        });
    }
};
