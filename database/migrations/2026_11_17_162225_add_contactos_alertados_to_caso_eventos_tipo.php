<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Agrega "contactos_alertados" a `caso_eventos.tipo`: queda en la línea de tiempo cuando el sistema
     * avisa a los contactos de confianza de la persona. Solo guarda cuántos, nunca sus datos.
     */
    public function up(): void
    {
        Schema::table('caso_eventos', function (Blueprint $table) {
            $table->enum('tipo', [
                'creado', 'tomado', 'devuelto', 'reclasificado', 'derivado',
                'seguimiento_iniciado', 'identidad_consultada', 'contactos_alertados', 'cerrado',
            ])->change();
        });
    }

    /**
     * Falla si ya hay eventos "contactos_alertados": son registro de auditoría y no se borran a la ligera.
     */
    public function down(): void
    {
        Schema::table('caso_eventos', function (Blueprint $table) {
            $table->enum('tipo', [
                'creado', 'tomado', 'devuelto', 'reclasificado', 'derivado',
                'seguimiento_iniciado', 'identidad_consultada', 'cerrado',
            ])->change();
        });
    }
};
