<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Constancia de las llamadas que hace un profesional en un caso rojo: a quién y qué ocurrió.
     * El texto (`detalle`) es clínico y va cifrado, igual que las notas.
     */
    public function up(): void
    {
        Schema::create('llamadas_caso', function (Blueprint $table) {
            $table->id();
            $table->foreignId('caso_id')->constrained('casos')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('destinatario', 30);
            $table->text('detalle'); // cifrado
            $table->timestamps();

            $table->index(['caso_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('llamadas_caso');
    }
};
