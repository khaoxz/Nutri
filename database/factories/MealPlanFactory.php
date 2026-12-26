<?php

namespace Database\Factories;

use App\Models\MealPlan;
use App\Models\Patient;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MealPlan>
 */
class MealPlanFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'patient_id' => Patient::factory(),
            'user_id' => null,
            'title' => fake()->randomElement([
                'Plan de descenso de peso',
                'Plan de alimentación equilibrada',
                'Plan de mantenimiento saludable',
                'Plan de rendimiento deportivo',
                'Plan de aumento de masa muscular',
                'Plan de control glucémico',
            ]).' · '.fake()->numberBetween(1500, 2200).' kcal',
            'start_date' => now()->subDays(3)->toDateString(),
            'end_date' => now()->addDays(26)->toDateString(),
            'days_count' => 5,
            'status' => 'draft',
            'target_calories' => 1600,
            'target_protein_g' => 110,
            'target_carbs_g' => 170,
            'target_fat_g' => 50,
            'recommendations' => 'Bebe al menos 2 litros de agua natural al día, cocina al vapor o a la plancha y respeta los horarios de tus comidas.',
            'notes' => null,
            'pdf_path' => null,
            'pdf_generated_at' => null,
            'sent_at' => null,
        ];
    }

    public function draft(): static
    {
        return $this->state(fn (): array => ['status' => 'draft']);
    }

    public function active(): static
    {
        return $this->state(fn (): array => [
            'status' => 'active',
            'start_date' => now()->subDays(3)->toDateString(),
            'end_date' => now()->addDays(26)->toDateString(),
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn (): array => [
            'status' => 'expired',
            'start_date' => now()->subDays(45)->toDateString(),
            'end_date' => now()->subDays(15)->toDateString(),
        ]);
    }

    public function archived(): static
    {
        return $this->state(fn (): array => [
            'status' => 'archived',
            'start_date' => now()->subDays(120)->toDateString(),
            'end_date' => now()->subDays(90)->toDateString(),
        ]);
    }
}
