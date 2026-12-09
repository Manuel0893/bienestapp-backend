<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Organizaciones (empresas o escuelas) a las que pertenecen las personas. Cada una tiene un código de
     * invitación que la persona ingresa al registrarse; se crean con `php artisan organizacion:crear`.
     */
    public function up(): void
    {
        Schema::create('organizaciones', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 150);
            $table->enum('tipo', ['empresa', 'escuela']);
            $table->string('codigo_invitacion', 12)->unique();
            $table->boolean('activa')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organizaciones');
    }
};
