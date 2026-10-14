<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Contador atomico del "numero de control" por empresa + tipo de DTE +
     * ambiente + anio. Separa pruebas (00) de produccion (01) para que no
     * compartan secuencia, y al incluir el anio en la llave se reinicia
     * solo cada 1 de enero (no existe fila para el anio nuevo todavia).
     * Ver Dte::generateNumberControl() y DteNumberControl::nextFor().
     */
    public function up(): void
    {
        Schema::create('dte_number_controls', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('emitter_entity_id');
            $table->unsignedBigInteger('dte_type_id');
            $table->string('ambiente', 2);
            $table->unsignedSmallInteger('year');
            $table->unsignedBigInteger('next_number')->default(1);
            $table->timestamps();

            $table->unique(
                ['emitter_entity_id', 'dte_type_id', 'ambiente', 'year'],
                'dte_number_controls_unique'
            );
            $table->foreign('dte_type_id')->references('id')->on('dte_types');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dte_number_controls');
    }
};
