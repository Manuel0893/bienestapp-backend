<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Agrega "tema_chat" a `caso_eventos.tipo`: en la línea de tiempo queda qué temas generales
     * mencionó la persona en el chat de apoyo (solo etiquetas, nunca el texto de sus mensajes).
     */
    public function up(): void
    {
        Schema::table('caso_eventos', function (Blueprint $table) {
            $table->enum('tipo', [
                'creado', 'tomado', 'devuelto', 'reclasificado', 'derivado',
                'seguimiento_iniciado', 'identidad_consultada', 'contactos_alertados',
                'reabierto', 'reasignado', 'llamada_registrada', 'tema_chat', 'cerrado',
            ])->change();
        });
    }

    /**
     * Falla si ya hay eventos "tema_chat": son constancia de lo registrado en el caso.
     */
    public function down(): void
    {
        Schema::table('caso_eventos', function (Blueprint $table) {
            $table->enum('tipo', [
                'creado', 'tomado', 'devuelto', 'reclasificado', 'derivado',
                'seguimiento_iniciado', 'identidad_consultada', 'contactos_alertados',
                'reabierto', 'reasignado', 'llamada_registrada', 'cerrado',
            ])->change();
        });
    }
};
