<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('productos', 'visible_catalogo')) {
            Schema::table('productos', function (Blueprint $table) {
                // true por defecto: los productos existentes aparecen en el catálogo hasta que el admin los oculte
                $table->boolean('visible_catalogo')->default(true)->after('activo');
                $table->index('visible_catalogo');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('productos', 'visible_catalogo')) {
            Schema::table('productos', function (Blueprint $table) {
                $table->dropIndex(['visible_catalogo']);
                $table->dropColumn('visible_catalogo');
            });
        }
    }
};
