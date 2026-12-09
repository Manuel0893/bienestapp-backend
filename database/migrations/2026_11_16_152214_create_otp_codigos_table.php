<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Códigos OTP de un solo uso. Nunca se guarda el teléfono ni el código en claro:
     * solo sus hashes HMAC.
     */
    public function up(): void
    {
        Schema::create('otp_codigos', function (Blueprint $table) {
            $table->id();
            $table->string('telefono_hash', 64)->index();
            $table->string('codigo_hash', 64);
            $table->unsignedTinyInteger('intentos')->default(0);
            $table->timestamp('expira_at');
            $table->timestamp('consumido_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Revierte la migración.
     */
    public function down(): void
    {
        Schema::dropIfExists('otp_codigos');
    }
};
