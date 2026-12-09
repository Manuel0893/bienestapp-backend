<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('caso_motivo', function (Blueprint $table) {
            // Intermedia N a N: un caso puede abrirse por varios motivos
            $table->foreignId('caso_id')->constrained('casos')->cascadeOnDelete();
            $table->foreignId('motivo_id')->constrained('motivos')->restrictOnDelete();
            $table->timestamp('detectado_at');

            $table->primary(['caso_id', 'motivo_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('caso_motivo');
    }
};
