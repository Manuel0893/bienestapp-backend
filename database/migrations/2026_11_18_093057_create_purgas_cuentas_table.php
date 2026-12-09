<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Registro de auditoría de las purgas de datos personales de cuentas eliminadas.
     * Guarda quién la ordenó, con qué criterio y cuánto se borró; nunca datos de personas.
     */
    public function up(): void
    {
        Schema::create('purgas_cuentas', function (Blueprint $table) {
            $table->id();
            $table->string('operador', 150); // quien ordenó la purga (administrador o dictamen de la política)
            $table->string('criterio', 255)->nullable(); // p. ej. "antes de 2026-01-01" o "una cuenta"
            $table->unsignedInteger('cuentas');
            $table->unsignedInteger('contactos');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purgas_cuentas');
    }
};
