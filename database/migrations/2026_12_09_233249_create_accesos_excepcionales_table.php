<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Accesos de solo lectura a los casos que un administrador abre con un motivo y por tiempo limitado.
 * Cada apertura, cierre y caso consultado además queda en `auditoria_cuentas`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accesos_excepcionales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->text('motivo');
            $table->timestamp('vence_at');
            $table->timestamp('cerrado_at')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['user_id', 'vence_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accesos_excepcionales');
    }
};
