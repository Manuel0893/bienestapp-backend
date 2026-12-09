<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Motivo que la persona elige al enviar su estado (estrés laboral, convivencia laboral, etc.).
     * Nullable: los check-ins anteriores, los «bien» y los «omitidos» no tienen motivo.
     * Los valores válidos viven en el enum `App\Enums\MotivoCheckIn`.
     */
    public function up(): void
    {
        Schema::table('check_ins', function (Blueprint $table) {
            $table->string('motivo', 30)->nullable()->after('estado');
        });
    }

    public function down(): void
    {
        Schema::table('check_ins', function (Blueprint $table) {
            $table->dropColumn('motivo');
        });
    }
};
