<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * RF-33: estadísticas del dashboard que el administrador eligió ver.
     * NULL = todavía no personalizó nada (se muestran todas).
     */
    public function up(): void
    {
        if (! Schema::hasColumn('usuarios', 'dashboard_estadisticas')) {
            Schema::table('usuarios', function (Blueprint $table) {
                $table->json('dashboard_estadisticas')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('usuarios', 'dashboard_estadisticas')) {
            Schema::table('usuarios', function (Blueprint $table) {
                $table->dropColumn('dashboard_estadisticas');
            });
        }
    }
};
