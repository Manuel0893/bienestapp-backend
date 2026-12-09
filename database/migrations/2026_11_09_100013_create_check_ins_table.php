<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('check_ins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('app_user_id')->constrained('app_users')->cascadeOnDelete();
            $table->enum('estado', ['bien', 'cansado', 'mal_emocional', 'mal_fisico', 'omitido']);
            $table->text('nota')->nullable();
            $table->timestamp('registrado_at');
            $table->timestamps();

            $table->index(['app_user_id', 'registrado_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('check_ins');
    }
};
