<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Dispositivos desde los que un usuario inició sesión. Permite detectar
     * un dispositivo nuevo y avisar al usuario.
     */
    public function up(): void
    {
        Schema::create('dispositivos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('app_user_id')->constrained('app_users')->cascadeOnDelete();
            $table->string('nombre', 100);
            $table->string('identificador_hash', 64);
            $table->timestamp('ultimo_acceso_at')->nullable();
            $table->timestamps();

            // Un mismo dispositivo no se registra dos veces para el mismo usuario.
            $table->unique(['app_user_id', 'identificador_hash']);
        });
    }

    /**
     * Revierte la migración.
     */
    public function down(): void
    {
        Schema::dropIfExists('dispositivos');
    }
};
