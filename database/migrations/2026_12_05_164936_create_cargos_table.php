<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Catálogo de cargos, uno por tipo de organización (los de una escuela no son los de una empresa).
     */
    public function up(): void
    {
        Schema::create('cargos', function (Blueprint $table) {
            $table->id();
            $table->enum('tipo_organizacion', ['empresa', 'escuela']);
            $table->string('nombre', 100);
            $table->timestamps();

            $table->unique(['tipo_organizacion', 'nombre']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cargos');
    }
};
