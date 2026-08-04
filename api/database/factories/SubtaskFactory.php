<?php

namespace Database\Factories;

use App\Models\Subtask;
use App\Models\Task;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Subtask>
 */
class SubtaskFactory extends Factory
{
    public function definition(): array
    {
        return [
            'tarea_id' => Task::factory(),
            'nombre' => fake()->sentence(3),
            'completada' => fake()->boolean(30),
        ];
    }
}
