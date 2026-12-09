<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Se elimina el SMS: el acceso de la app móvil pasa a un código enviado por correo.
     *
     * - `identidades.correo` (cifrado) y `correo_hash` (HMAC, para buscar sin descifrar) identifican a la persona.
     *   El teléfono pasa a ser opcional: solo sirve para que un profesional llame en una emergencia.
     * - `otp_codigos.telefono_hash` pasa a `correo_hash`. Los códigos pendientes se borran (duran 5 minutos).
     * - Se elimina el módulo de contactos de confianza (tablas `contactos` y `app_user_contacto` y la columna
     *   `purgas_cuentas.contactos`).
     */
    public function up(): void
    {
        Schema::table('identidades', function (Blueprint $table) {
            $table->text('telefono')->nullable()->change();
            $table->text('correo')->nullable()->after('telefono');
            $table->string('correo_hash', 64)->nullable()->unique()->after('correo');
        });

        DB::table('otp_codigos')->delete();
        Schema::table('otp_codigos', function (Blueprint $table) {
            $table->renameColumn('telefono_hash', 'correo_hash');
        });

        Schema::dropIfExists('app_user_contacto');
        Schema::dropIfExists('contactos');

        // La auditoría de purgas ya no cuenta contactos.
        Schema::table('purgas_cuentas', function (Blueprint $table) {
            $table->dropColumn('contactos');
        });
    }

    public function down(): void
    {
        Schema::table('purgas_cuentas', function (Blueprint $table) {
            $table->unsignedInteger('contactos')->default(0);
        });

        Schema::create('contactos', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 100);
            $table->text('telefono');
            $table->timestamps();
            $table->softDeletes('eliminado_at');
        });

        Schema::create('app_user_contacto', function (Blueprint $table) {
            $table->foreignId('app_user_id')->constrained('app_users')->cascadeOnDelete();
            $table->foreignId('contacto_id')->constrained('contactos')->cascadeOnDelete();
            $table->unsignedTinyInteger('prioridad')->default(1);
            $table->timestamp('aceptado_at')->nullable();
            $table->string('token_hash', 64)->nullable()->unique();
            $table->timestamp('invitacion_expira_at')->nullable();
            $table->timestamps();

            $table->primary(['app_user_id', 'contacto_id']);
        });

        DB::table('otp_codigos')->delete();
        Schema::table('otp_codigos', function (Blueprint $table) {
            $table->renameColumn('correo_hash', 'telefono_hash');
        });

        Schema::table('identidades', function (Blueprint $table) {
            $table->dropUnique(['correo_hash']);
            $table->dropColumn(['correo', 'correo_hash']);
        });
    }
};
