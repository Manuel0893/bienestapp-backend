<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Marca a los profesionales que pueden planificar la guardia (crear, editar y borrar turnos).
     * Por defecto nadie es supervisor.
     */
    public function up(): void
    {
        Schema::table('profesionales', function (Blueprint $table) {
            $table->boolean('es_supervisor')->default(false)->after('limite_casos');
        });
    }

    public function down(): void
    {
        Schema::table('profesionales', function (Blueprint $table) {
            $table->dropColumn('es_supervisor');
        });
    }
};
