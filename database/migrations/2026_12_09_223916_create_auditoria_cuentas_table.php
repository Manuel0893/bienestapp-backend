<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Registro de lo que hacen los administradores con las cuentas del panel (crear, desactivar, etc.).
 * No guarda datos clínicos ni de las personas que usan la app: solo cuentas del equipo.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('auditoria_cuentas', function (Blueprint $table) {
            $table->id();
            // Si se borra una cuenta, el registro queda (con el campo en null) para no perder la historia.
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('objetivo_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('accion', 40);
            $table->text('detalle')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('auditoria_cuentas');
    }
};
