<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Borrado lógico: al eliminar su cuenta, la persona queda "oculta" (`eliminado_at` con fecha) en vez
     * de borrarse la fila. Aplica al perfil seudónimo, a su identidad y a sus contactos de confianza.
     */
    public function up(): void
    {
        foreach (['app_users', 'identidades', 'contactos'] as $tabla) {
            Schema::table($tabla, function (Blueprint $table) {
                $table->softDeletes('eliminado_at');
            });
        }
    }

    public function down(): void
    {
        foreach (['app_users', 'identidades', 'contactos'] as $tabla) {
            Schema::table($tabla, function (Blueprint $table) {
                $table->dropSoftDeletes('eliminado_at');
            });
        }
    }
};
