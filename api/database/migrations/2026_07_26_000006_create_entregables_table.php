<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('entregables', function (Blueprint $table) {
            $table->id();

            $table->foreignId('tarea_id')
                ->constrained('tareas')
                ->cascadeOnDelete();

            $table->string('nombre');

            // Enlace externo al recurso. 2048 caracteres cubre el límite
            // práctico de URL que aceptan los navegadores.
            $table->string('url', 2048);

            $table->timestamps();

            $table->index('tarea_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('entregables');
    }
};
