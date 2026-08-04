<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tareas', function (Blueprint $table) {
            $table->id();

            $table->foreignId('proyecto_id')
                ->constrained('proyectos')
                ->cascadeOnDelete();

            // Cascada, no RESTRICT: eliminar una cuenta borra en paralelo sus
            // proyectos y sus columnas, y un RESTRICT aquí haría fallar esa
            // operación. La regla "no borres una columna que aún tiene
            // tarjetas" vive en la capa de aplicación, que puede responder con
            // un mensaje útil y ofrecer mover las tareas a otra columna.
            $table->foreignId('columna_id')
                ->constrained('columnas')
                ->cascadeOnDelete();

            $table->string('titulo');
            $table->text('descripcion')->nullable();
            $table->timestamp('fecha_inicio')->nullable();
            $table->timestamp('fecha_entrega')->nullable();
            $table->text('notas')->nullable();
            $table->timestamps();
            $table->softDeletes();

            // Pintar el tablero = traer las tareas de un proyecto agrupadas
            // por columna.
            $table->index(['proyecto_id', 'columna_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tareas');
    }
};
