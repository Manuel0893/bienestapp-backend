<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('caso_eventos', function (Blueprint $table) {
            // Entidad asociativa entre users y casos: historial de acciones
            $table->id();
            $table->foreignId('caso_id')->constrained('casos')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->restrictOnDelete(); // null = evento del sistema
            $table->foreignId('destino_id')->nullable()->constrained('destinos_derivacion')->restrictOnDelete();
            $table->enum('tipo', ['creado', 'tomado', 'devuelto', 'reclasificado', 'derivado', 'cerrado']);
            $table->text('detalle')->nullable();
            $table->timestamps();

            $table->index(['caso_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('caso_eventos');
    }
};
