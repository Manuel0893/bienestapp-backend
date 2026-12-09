<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Agrega el tipo "identidad_consultada" a `caso_eventos.tipo`: cada vez que un profesional
     * revela la identidad real de una persona (protocolo de emergencia) queda en la línea de tiempo.
     * `change()` redefine la columna enum completa, por eso se repite toda la lista.
     */
    public function up(): void
    {
        Schema::table('caso_eventos', function (Blueprint $table) {
            $table->enum('tipo', [
                'creado', 'tomado', 'devuelto', 'reclasificado', 'derivado',
                'seguimiento_iniciado', 'identidad_consultada', 'cerrado',
            ])->change();
        });
    }

    /**
     * Vuelve a la lista anterior. Falla si ya existen eventos "identidad_consultada":
     * no se deben borrar a la ligera, son el registro de auditoría de accesos a datos personales.
     */
    public function down(): void
    {
        Schema::table('caso_eventos', function (Blueprint $table) {
            $table->enum('tipo', [
                'creado', 'tomado', 'devuelto', 'reclasificado', 'derivado', 'seguimiento_iniciado', 'cerrado',
            ])->change();
        });
    }
};
