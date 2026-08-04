<?php

namespace Database\Factories;

use App\Models\Column;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Task>
 */
class TaskFactory extends Factory
{
    public function definition(): array
    {
        return [
            'proyecto_id' => Project::factory(),
            'columna_id' => Column::factory(),
            'titulo' => fake()->sentence(4),
            'descripcion' => fake()->optional()->paragraph(),
            'fecha_inicio' => fake()->optional()->dateTimeBetween('-1 week', '+1 week'),
            'fecha_entrega' => fake()->optional()->dateTimeBetween('+1 week', '+1 month'),
            'notas' => fake()->optional()->sentence(),
        ];
    }
}
