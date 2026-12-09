<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jornada laboral de cada persona: el seguimiento solo cubre lo que ocurre dentro de ella.
     * `jornada_dias` son los días de la semana en formato ISO (1 = lunes ... 7 = domingo), separados por coma.
     * Por defecto: lunes a viernes, 08:00 a 18:00. La hora del check-in debe caer dentro de la jornada,
     * por eso su valor por defecto pasa de 20:00 a 17:00 y se corrigen las ya guardadas fuera de ella.
     */
    public function up(): void
    {
        Schema::table('app_users', function (Blueprint $table) {
            $table->string('jornada_dias', 13)->default('1,2,3,4,5')->after('hora_checkin');
            $table->time('jornada_inicio')->default('08:00:00')->after('jornada_dias');
            $table->time('jornada_fin')->default('18:00:00')->after('jornada_inicio');
            $table->time('hora_checkin')->default('17:00:00')->change();
        });

        DB::table('app_users')->where('hora_checkin', '>=', '18:00:00')->update(['hora_checkin' => '17:00:00']);
    }

    public function down(): void
    {
        Schema::table('app_users', function (Blueprint $table) {
            $table->dropColumn(['jornada_dias', 'jornada_inicio', 'jornada_fin']);
            $table->time('hora_checkin')->default('20:00:00')->change();
        });
    }
};
