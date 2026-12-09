<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profesional_turno', function (Blueprint $table) {
            // Intermedia N a N: profesionales en turnos de guardia
            $table->foreignId('profesional_id')->constrained('profesionales')->cascadeOnDelete();
            $table->foreignId('turno_id')->constrained('turnos')->cascadeOnDelete();
            $table->enum('rol', ['titular', 'respaldo']);

            $table->primary(['profesional_id', 'turno_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profesional_turno');
    }
};
