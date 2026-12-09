<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Orientación de apoyo generada por la IA para un check-in (no es un diagnóstico).
     * Un profesional la revisa; el resumen y las señales salen de texto de la persona, por eso van cifrados.
     */
    public function up(): void
    {
        Schema::create('orientaciones_ia', function (Blueprint $table) {
            $table->id();
            $table->foreignId('caso_id')->constrained('casos')->cascadeOnDelete();
            // Una sola orientación por check-in: así reintentar el job no la duplica.
            $table->foreignId('check_in_id')->unique()->constrained('check_ins')->cascadeOnDelete();
            $table->string('nivel_sugerido', 10);
            $table->text('resumen'); // cifrado
            $table->text('senales'); // cifrado (lista JSON)
            $table->string('modelo', 120)->nullable();
            $table->string('version_prompt', 20);
            $table->string('estado_revision', 15)->default('pendiente');
            $table->foreignId('revisada_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('revisada_at')->nullable();
            $table->timestamps();

            $table->index(['caso_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orientaciones_ia');
    }
};
