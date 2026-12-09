<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Agrega el hash del teléfono (HMAC con pepper) para poder buscar una identidad
     * por teléfono sin descifrar nada. Es nullable para no romper filas ya existentes;
     * MySQL permite varios NULL en una columna única.
     */
    public function up(): void
    {
        Schema::table('identidades', function (Blueprint $table) {
            $table->string('telefono_hash', 64)->nullable()->unique()->after('telefono');
        });
    }

    /**
     * Revierte la migración.
     */
    public function down(): void
    {
        Schema::table('identidades', function (Blueprint $table) {
            $table->dropUnique(['telefono_hash']);
            $table->dropColumn('telefono_hash');
        });
    }
};
