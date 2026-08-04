<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('proyectos', function (Blueprint $table) {
            $table->id();

            // Propiedad: un proyecto pertenece a un solo usuario. Si la cuenta
            // se elimina, sus proyectos (y en cascada tareas, subtareas,
            // entregables y vínculos con etiquetas) desaparecen con ella.
            $table->foreignId('usuario_id')
                ->constrained('usuarios')
                ->cascadeOnDelete();

            $table->string('nombre');
            $table->text('descripcion')->nullable();
            $table->timestamps();
            $table->softDeletes();

            // Listar "mis proyectos" ordenados por fecha es la consulta que
            // ejecuta el tablero en cada carga.
            $table->index(['usuario_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('proyectos');
    }
};
