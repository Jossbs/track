<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabla intermedia de la relación N:M entre Tarea y Etiqueta.
     */
    public function up(): void
    {
        Schema::create('etiqueta_tarea', function (Blueprint $table) {
            $table->foreignId('tarea_id')
                ->constrained('tareas')
                ->cascadeOnDelete();

            $table->foreignId('etiqueta_id')
                ->constrained('etiquetas')
                ->cascadeOnDelete();

            // La pareja es la identidad de la fila: evita duplicar el mismo
            // vínculo y sirve de índice para consultar por tarea.
            $table->primary(['tarea_id', 'etiqueta_id']);

            // El índice inverso cubre el filtro "tareas con esta etiqueta".
            $table->index('etiqueta_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('etiqueta_tarea');
    }
};
