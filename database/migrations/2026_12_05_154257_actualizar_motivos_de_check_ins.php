<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Cambia los motivos que ya no se ofrecen para que el enum `MotivoCheckIn` pueda leer todos los registros:
     * «estrés laboral» pasa a «sobrecarga laboral» y «problema personal que afecta lo laboral» pasa a «otro».
     */
    public function up(): void
    {
        DB::table('check_ins')->where('motivo', 'estres_laboral')->update(['motivo' => 'sobrecarga_laboral']);
        DB::table('check_ins')->where('motivo', 'personal_en_lo_laboral')->update(['motivo' => 'otro']);
    }

    /**
     * Solo deshace el cambio que es reversible: «otro» ya no se puede distinguir de lo que era antes.
     */
    public function down(): void
    {
        DB::table('check_ins')->where('motivo', 'sobrecarga_laboral')->update(['motivo' => 'estres_laboral']);
    }
};
