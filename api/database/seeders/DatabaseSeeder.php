<?php

namespace Database\Seeders;

use App\Models\Deliverable;
use App\Models\Project;
use App\Models\Subtask;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Siembra una cuenta de desarrollo con un tablero completo: tres fases,
     * un proyecto y tareas que ejercitan todas las relaciones del diccionario.
     */
    public function run(): void
    {
        $user = User::firstOrCreate(
            ['email' => 'demo@track.test'],
            ['nombre' => 'Usuario Demo', 'password' => 'password']
        );

        // Mismas fases que AuthController crea al registrar una cuenta.
        $columns = collect(['Por hacer', 'En progreso', 'Hecho'])
            ->map(fn (string $nombre, int $orden) => $user->columns()->firstOrCreate(
                ['nombre' => $nombre],
                ['orden' => $orden]
            ));

        $tags = collect(['Frontend', 'Backend', 'Urgente'])
            ->map(fn (string $nombre) => $user->tags()->firstOrCreate(['nombre' => $nombre]));

        $project = Project::factory()->for($user, 'user')->create([
            'nombre' => 'T.R.A.C.K. — Fase 1',
            'descripcion' => 'Tablero de arranque del MVP.',
        ]);

        $columns->each(function ($column) use ($project, $tags) {
            $tasks = Task::factory()
                ->count(2)
                ->for($project, 'project')
                ->for($column, 'column')
                ->create();

            $tasks->each(function ($task) use ($tags) {
                Subtask::factory()->count(3)->for($task, 'task')->create();
                Deliverable::factory()->for($task, 'task')->create();
                $task->tags()->sync($tags->random(2)->pluck('id'));
            });
        });
    }
}
