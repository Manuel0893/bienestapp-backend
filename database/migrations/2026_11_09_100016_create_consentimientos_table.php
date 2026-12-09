<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('consentimientos', function (Blueprint $table) {
            // Intermedia N a N con historial: sin índice único a propósito,
            // para conservar retiros y nuevos otorgamientos.
            $table->id();
            $table->foreignId('app_user_id')->constrained('app_users')->cascadeOnDelete();
            $table->foreignId('tipo_consentimiento_id')->constrained('tipos_consentimiento')->restrictOnDelete();
            $table->timestamp('otorgado_at');
            $table->timestamp('revocado_at')->nullable();
            $table->timestamps();

            $table->index(['app_user_id', 'tipo_consentimiento_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consentimientos');
    }
};
