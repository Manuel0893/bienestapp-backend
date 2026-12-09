<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Agrega «mal» a `check_ins.estado`: la app ahora pregunta solo «bien o mal» y el detalle va en el motivo.
     * Los valores anteriores («cansado», «mal_emocional», «mal_fisico») se conservan para los registros ya guardados.
     */
    public function up(): void
    {
        Schema::table('check_ins', function (Blueprint $table) {
            $table->enum('estado', ['bien', 'cansado', 'mal_emocional', 'mal_fisico', 'mal', 'omitido'])->change();
        });
    }

    /**
     * Falla si ya hay check-ins «mal»: son datos de la persona y no se reescriben.
     */
    public function down(): void
    {
        Schema::table('check_ins', function (Blueprint $table) {
            $table->enum('estado', ['bien', 'cansado', 'mal_emocional', 'mal_fisico', 'omitido'])->change();
        });
    }
};
