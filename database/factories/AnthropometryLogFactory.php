<?php

namespace Database\Factories;

use App\Models\AnthropometryLog;
use App\Models\Patient;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AnthropometryLog>
 */
class AnthropometryLogFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $weight = fake()->randomFloat(1, 52, 110);

        return [
            'patient_id' => Patient::factory(),
            'user_id' => null,
            'measured_at' => now()->subDays(fake()->numberBetween(0, 90))->toDateString(),
            'weight_kg' => $weight,
            'height_cm' => null,
            'body_fat_pct' => fake()->randomFloat(1, 18, 38),
            'muscle_pct' => fake()->randomFloat(1, 28, 45),
            'waist_cm' => fake()->randomFloat(1, 68, 105),
            'adherence_score' => fake()->numberBetween(55, 98),
            'notes' => fake()->optional(0.6)->sentence(8),
        ];
    }

    /**
     * Medición de hoy para pruebas de consultas del mes.
     */
    public function today(): static
    {
        return $this->state(fn (): array => [
            'measured_at' => today()->toDateString(),
        ]);
    }
}
