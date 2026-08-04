<?php

namespace Database\Factories;

use App\Models\Column;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Column>
 */
class ColumnFactory extends Factory
{
    public function definition(): array
    {
        return [
            'usuario_id' => User::factory(),
            'nombre' => fake()->randomElement(['Por hacer', 'En progreso', 'En revisión', 'Hecho']),
            'orden' => fake()->numberBetween(0, 5),
        ];
    }
}
