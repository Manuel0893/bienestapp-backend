<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Detalle opcional del motivo (p. ej. «plazos ajustados» dentro de «sobrecarga laboral»).
     * Nullable: los check-ins anteriores y los motivos sin subopciones no lo tienen.
     * Los valores válidos viven en `App\Enums\MotivoCheckIn::subopciones()`.
     */
    public function up(): void
    {
        Schema::table('check_ins', function (Blueprint $table) {
            $table->string('submotivo', 40)->nullable()->after('motivo');
        });
    }

    public function down(): void
    {
        Schema::table('check_ins', function (Blueprint $table) {
            $table->dropColumn('submotivo');
        });
    }
};
