<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Las columnas son globales al usuario, no al proyecto: el diccionario de
     * la Fase 1 no define 'proyecto_id' en esta entidad. Todos los tableros de
     * una misma cuenta comparten las mismas fases.
     */
    public function up(): void
    {
        Schema::create('columnas', function (Blueprint $table) {
            $table->id();

            $table->foreignId('usuario_id')
                ->constrained('usuarios')
                ->cascadeOnDelete();

            $table->string('nombre');

            // Posición visual de izquierda a derecha. Sin índice único sobre
            // (usuario_id, orden): al reordenar por arrastre se producen
            // colisiones intermedias que un UNIQUE rechazaría.
            $table->unsignedSmallInteger('orden');

            $table->timestamps();

            $table->index(['usuario_id', 'orden']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('columnas');
    }
};
