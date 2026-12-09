<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Agrega el tipo de evento "seguimiento_iniciado" a la columna enum `caso_eventos.tipo`.
     * Una columna enum de MySQL no admite valores nuevos sin modificarla; `change()` la redefine
     * completa, por eso se repite la lista entera de valores.
     */
    public function up(): void
    {
        Schema::table('caso_eventos', function (Blueprint $table) {
            $table->enum('tipo', [
                'creado', 'tomado', 'devuelto', 'reclasificado', 'derivado', 'seguimiento_iniciado', 'cerrado',
            ])->change();
        });
    }

    /**
     * Vuelve a la lista original. Falla si ya existen eventos "seguimiento_iniciado":
     * hay que borrarlos antes de revertir.
     */
    public function down(): void
    {
        Schema::table('caso_eventos', function (Blueprint $table) {
            $table->enum('tipo', [
                'creado', 'tomado', 'devuelto', 'reclasificado', 'derivado', 'cerrado',
            ])->change();
        });
    }
};
