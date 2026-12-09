<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('app_user_contacto', function (Blueprint $table) {
            // Intermedia N a N: contactos de confianza de cada usuario
            $table->foreignId('app_user_id')->constrained('app_users')->cascadeOnDelete();
            $table->foreignId('contacto_id')->constrained('contactos')->cascadeOnDelete();
            $table->unsignedTinyInteger('prioridad')->default(1);
            $table->timestamp('aceptado_at')->nullable();
            $table->timestamps();

            $table->primary(['app_user_id', 'contacto_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_user_contacto');
    }
};
