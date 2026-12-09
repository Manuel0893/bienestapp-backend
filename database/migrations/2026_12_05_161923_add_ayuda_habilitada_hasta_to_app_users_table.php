<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Agrega `app_users.ayuda_habilitada_hasta`: mientras esa fecha no pase, el botón de ayuda de la persona
     * funciona aunque esté fuera de su jornada laboral. Lo habilita a mano su profesional asignado.
     */
    public function up(): void
    {
        Schema::table('app_users', function (Blueprint $table) {
            $table->dateTime('ayuda_habilitada_hasta')->nullable()->after('pausado_hasta');
        });
    }

    public function down(): void
    {
        Schema::table('app_users', function (Blueprint $table) {
            $table->dropColumn('ayuda_habilitada_hasta');
        });
    }
};
