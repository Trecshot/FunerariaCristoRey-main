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
            DB::statement('ALTER TABLE documentos_expediente DROP CONSTRAINT IF EXISTS documentos_expediente_tipo_documento_check');
            DB::statement('ALTER TABLE documentos_expediente ALTER COLUMN tipo_documento TYPE VARCHAR(50)');
        } else {
            Schema::table('documentos_expediente', function (Blueprint $table): void {
                $table->string('tipo_documento', 50)->change();
            });
        }
    }

    public function down(): void
    {
        // Mantener compatibilidad de tipos de documento ya registrados.
    }
};
