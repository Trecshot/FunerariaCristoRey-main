<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE movimientos_inventario DROP CONSTRAINT IF EXISTS movimientos_inventario_tipo_movimiento_check');
            DB::statement('ALTER TABLE movimientos_inventario ALTER COLUMN tipo_movimiento TYPE VARCHAR(50)');
        } else {
            Schema::table('movimientos_inventario', function (Blueprint $table): void {
                $table->string('tipo_movimiento', 50)->change();
            });
        }
    }

    public function down(): void
    {
        // Mantener compatibilidad de tipos de movimiento ya registrados.
    }
};
