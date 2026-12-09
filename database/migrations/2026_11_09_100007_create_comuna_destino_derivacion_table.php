<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('comuna_destino_derivacion', function (Blueprint $table) {
            // Intermedia N a N: qué destinos atienden en qué comunas
            $table->foreignId('comuna_id')->constrained('comunas')->cascadeOnDelete();
            $table->foreignId('destino_derivacion_id')->constrained('destinos_derivacion')->cascadeOnDelete();

            $table->primary(['comuna_id', 'destino_derivacion_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comuna_destino_derivacion');
    }
};
