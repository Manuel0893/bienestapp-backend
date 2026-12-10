<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Roles del panel y suspensión de cuentas. Excepción autorizada a la regla de no tocar tablas existentes.
 * `rol`: «administrador» o «profesional» (ser supervisor sigue siendo una marca de la ficha profesional).
 * `desactivado_at`: cuenta suspendida; conserva su historial pero no puede iniciar sesión.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('rol', 20)->default('profesional')->after('email');
            $table->timestamp('desactivado_at')->nullable()->after('rol');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['rol', 'desactivado_at']);
        });
    }
};
