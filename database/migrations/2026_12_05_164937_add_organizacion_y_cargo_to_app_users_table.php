<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * La organización y el cargo de la persona. Nullable: las cuentas anteriores no los tienen.
     * Viven en `app_users` (lado seudónimo), nunca en `identidades`.
     */
    public function up(): void
    {
        Schema::table('app_users', function (Blueprint $table) {
            $table->foreignId('organizacion_id')->nullable()->after('rubro_id')->constrained('organizaciones')->nullOnDelete();
            $table->foreignId('cargo_id')->nullable()->after('organizacion_id')->constrained('cargos')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('app_users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cargo_id');
            $table->dropConstrainedForeignId('organizacion_id');
        });
    }
};
