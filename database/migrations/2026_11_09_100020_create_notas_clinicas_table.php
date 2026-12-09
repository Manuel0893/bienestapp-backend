<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notas_clinicas', function (Blueprint $table) {
            // Entidad asociativa entre users y casos: notas privadas
            $table->id();
            $table->foreignId('caso_id')->constrained('casos')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->text('contenido'); // cifrado
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notas_clinicas');
    }
};
