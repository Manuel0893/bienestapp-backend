<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Agrega "ayuda_habilitada" a `caso_eventos.tipo`: en la línea de tiempo queda quién habilitó el botón
     * de ayuda de la persona fuera de su jornada y por cuántas horas.
     */
    public function up(): void
    {
        Schema::table('caso_eventos', function (Blueprint $table) {
            $table->enum('tipo', [
                'creado', 'tomado', 'devuelto', 'reclasificado', 'derivado',
                'seguimiento_iniciado', 'identidad_consultada', 'contactos_alertados',
                'reabierto', 'reasignado', 'llamada_registrada', 'tema_chat', 'ayuda_habilitada', 'cerrado',
            ])->change();
        });
    }

    /**
     * Falla si ya hay eventos "ayuda_habilitada": son constancia de lo actuado en el caso.
     */
    public function down(): void
    {
        Schema::table('caso_eventos', function (Blueprint $table) {
            $table->enum('tipo', [
                'creado', 'tomado', 'devuelto', 'reclasificado', 'derivado',
                'seguimiento_iniciado', 'identidad_consultada', 'contactos_alertados',
                'reabierto', 'reasignado', 'llamada_registrada', 'tema_chat', 'cerrado',
            ])->change();
        });
    }
};
