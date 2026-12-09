<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('app_users', function (Blueprint $table) {
            $table->id();
            $table->uuid('codigo_interno')->unique(); // vincula con identidades
            $table->foreignId('comuna_id')->constrained('comunas')->restrictOnDelete();
            $table->foreignId('rubro_id')->nullable()->constrained('rubros')->nullOnDelete();
            $table->string('alias', 50);
            $table->enum('rango_edad', ['18-29', '30-44', '45-59', '60+']);
            $table->time('hora_checkin')->default('20:00:00');
            $table->date('pausado_hasta')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_users');
    }
};
