<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('casos', function (Blueprint $table): void {
            // Momento exacto de la emisión del caso (en rojo, de la señal) y marca "verde" de caso resuelto.
            $table->timestamp('abierto_at')->nullable()->after('estado');
            $table->boolean('resuelto_verde')->default(false)->after('cerrado_at');
        });

        // Casos existentes: la apertura es su fecha de creación y los cerrados quedan como resueltos.
        DB::table('casos')->update(['abierto_at' => DB::raw('created_at')]);
        DB::table('casos')->whereNotNull('cerrado_at')->update(['resuelto_verde' => true]);
    }

    public function down(): void
    {
        Schema::table('casos', function (Blueprint $table): void {
            $table->dropColumn(['abierto_at', 'resuelto_verde']);
        });
    }
};
