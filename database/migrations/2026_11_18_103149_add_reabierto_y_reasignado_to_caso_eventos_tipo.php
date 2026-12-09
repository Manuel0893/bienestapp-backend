<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Agrega "reabierto" y "reasignado" a `caso_eventos.tipo` (acciones de supervisor en la línea de tiempo).
     */
    public function up(): void
    {
        Schema::table('caso_eventos', function (Blueprint $table) {
            $table->enum('tipo', [
                'creado', 'tomado', 'devuelto', 'reclasificado', 'derivado',
                'seguimiento_iniciado', 'identidad_consultada', 'contactos_alertados',
                'reabierto', 'reasignado', 'cerrado',
            ])->change();
        });
    }

    /**
     * Falla si ya hay eventos de estos tipos: son parte del historial del caso y no se borran a la ligera.
     */
    public function down(): void
    {
        Schema::table('caso_eventos', function (Blueprint $table) {
            $table->enum('tipo', [
                'creado', 'tomado', 'devuelto', 'reclasificado', 'derivado',
                'seguimiento_iniciado', 'identidad_consultada', 'contactos_alertados', 'cerrado',
            ])->change();
        });
    }
};
