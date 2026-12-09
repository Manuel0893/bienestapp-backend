<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('casos', function (Blueprint $table) {
            $table->id();
            // restrict: al eliminar una cuenta, los casos se anonimizan desde la aplicación
            $table->foreignId('app_user_id')->constrained('app_users')->restrictOnDelete();
            // se actualiza en la misma transacción que caso_eventos
            $table->foreignId('asignado_a')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('nivel', ['amarillo', 'rojo']);
            $table->enum('estado', ['nuevo', 'en_contacto', 'en_seguimiento', 'derivado', 'cerrado'])->default('nuevo');
            $table->timestamp('cerrado_at')->nullable();
            $table->timestamps();

            $table->index(['estado', 'nivel', 'created_at']); // bandeja de casos
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('casos');
    }
};
