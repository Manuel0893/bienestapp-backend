<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Constancia de qué versión de la política de privacidad aceptó la persona y cuándo.
     * Nullable: las cuentas anteriores no tienen constancia hasta que la acepten.
     */
    public function up(): void
    {
        Schema::table('app_users', function (Blueprint $table) {
            $table->string('politica_version', 20)->nullable()->after('pausado_hasta');
            $table->timestamp('politica_aceptada_at')->nullable()->after('politica_version');
        });
    }

    public function down(): void
    {
        Schema::table('app_users', function (Blueprint $table) {
            $table->dropColumn(['politica_version', 'politica_aceptada_at']);
        });
    }
};
