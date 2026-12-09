<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('identidades', function (Blueprint $table) {
            // Identidad separada: SIN llave foránea, se une por codigo_interno.
            // Los campos sensibles usan el cast "encrypted" en el modelo, por eso son text.
            $table->id();
            $table->uuid('codigo_interno')->unique();
            $table->text('telefono');
            $table->text('nombre_completo')->nullable();
            $table->text('rut')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('identidades');
    }
};
