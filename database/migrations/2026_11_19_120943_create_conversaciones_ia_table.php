<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Chat de apoyo con la IA: una conversación por persona y día, con sus mensajes.
     * El texto de los mensajes es lo que la persona escribe, por eso va cifrado.
     */
    public function up(): void
    {
        Schema::create('conversaciones_ia', function (Blueprint $table) {
            $table->id();
            $table->foreignId('app_user_id')->constrained('app_users')->cascadeOnDelete();
            $table->date('fecha');
            $table->timestamps();

            $table->unique(['app_user_id', 'fecha']);
        });

        Schema::create('mensajes_ia', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversacion_id')->constrained('conversaciones_ia')->cascadeOnDelete();
            $table->string('rol', 10);
            $table->text('contenido'); // cifrado
            $table->boolean('ofrecer_profesional')->default(false);
            $table->boolean('es_crisis')->default(false);
            $table->string('modelo', 120)->nullable();
            $table->string('version_prompt', 20)->nullable();
            $table->timestamps();

            $table->index(['conversacion_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mensajes_ia');
        Schema::dropIfExists('conversaciones_ia');
    }
};
