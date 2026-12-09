<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Agrega "llamada_registrada" a `caso_eventos.tipo`: en la línea de tiempo queda a quién se llamó
     * y quién lo hizo (el texto detallado vive cifrado en `llamadas_caso`).
     */
    public function up(): void
    {
        Schema::table('caso_eventos', function (Blueprint $table) {
            $table->enum('tipo', [
                'creado', 'tomado', 'devuelto', 'reclasificado', 'derivado',
                'seguimiento_iniciado', 'identidad_consultada', 'contactos_alertados',
                'reabierto', 'reasignado', 'llamada_registrada', 'cerrado',
            ])->change();
        });
    }

    /**
     * Falla si ya hay eventos "llamada_registrada": son constancia de lo actuado en el caso.
     */
    public function down(): void
    {
        Schema::table('caso_eventos', function (Blueprint $table) {
            $table->enum('tipo', [
                'creado', 'tomado', 'devuelto', 'reclasificado', 'derivado',
                'seguimiento_iniciado', 'identidad_consultada', 'contactos_alertados',
                'reabierto', 'reasignado', 'cerrado',
            ])->change();
        });
    }
};
