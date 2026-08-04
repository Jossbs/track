<?php

namespace Database\Factories;

use App\Models\Deliverable;
use App\Models\Task;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Deliverable>
 */
class DeliverableFactory extends Factory
{
    public function definition(): array
    {
        return [
            'tarea_id' => Task::factory(),
            'nombre' => fake()->randomElement(['Diseño en Figma', 'Doc de Requerimientos', 'Pull Request']),
            'url' => fake()->url(),
        ];
    }
}
