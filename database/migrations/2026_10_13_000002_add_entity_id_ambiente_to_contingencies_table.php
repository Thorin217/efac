<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Contingency no tenia ni equipo ni ambiente propios -- un evento de
     * contingencia de cualquier equipo se consideraba "el" evento activo
     * global (ver scopeExternalApiAccepted(), usado sin filtro en
     * BoosterService/ContingencyService), y se reportaba a Hacienda siempre
     * con credenciales/ambiente de produccion sin importar el equipo. Se
     * fija una sola vez al crear, igual que Dte::ambiente.
     */
    public function up(): void
    {
        Schema::table('contingencies', function (Blueprint $table) {
            $table->unsignedBigInteger('entity_id')->nullable()->after('user_id');
            $table->string('ambiente', 2)->default('01')->after('entity_id');
        });
    }

    public function down(): void
    {
        Schema::table('contingencies', function (Blueprint $table) {
            $table->dropColumn(['entity_id', 'ambiente']);
        });
    }
};
