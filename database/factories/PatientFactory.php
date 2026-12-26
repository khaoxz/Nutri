<?php

namespace Database\Factories;

use App\Models\Patient;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Patient>
 */
class PatientFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $sex = fake()->randomElement(['female', 'male', 'female', 'male', 'other']);
        $height = $sex === 'male'
            ? fake()->randomFloat(1, 162, 188)
            : fake()->randomFloat(1, 150, 175);

        return [
            'user_id' => null,
            'full_name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => '+5255'.fake()->numerify('########'),
            'birth_date' => now()->subYears(fake()->numberBetween(18, 65))->subDays(fake()->numberBetween(0, 360))->toDateString(),
            'sex' => $sex,
            'height_cm' => $height,
            'target_weight_kg' => fake()->randomFloat(1, 52, 88),
            'objective' => fake()->randomElement(array_keys(Patient::OBJECTIVES)),
            'activity_level' => fake()->randomElement(array_keys(Patient::ACTIVITY_LEVELS)),
            'allergies' => fake()->optional(0.3)->randomElement([
                'Intolerancia a la lactosa.',
                'Alergia a la proteína de la leche de vaca.',
                'Alergia a los mariscos.',
                'Sensibilidad al gluten (no celiaquía diagnosticada).',
            ]),
            'medical_notes' => fake()->optional(0.5)->sentence(12),
            'emergency_contact_name' => fake()->optional(0.7)->name(),
            'emergency_contact_phone' => fake()->optional(0.7)->numerify('+5255########'),
            'status' => 'active',
            'last_visit_at' => null,
        ];
    }

    public function active(): static
    {
        return $this->state(fn (): array => ['status' => 'active']);
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => ['status' => 'inactive']);
    }

    public function archived(): static
    {
        return $this->state(fn (): array => ['status' => 'archived']);
    }

    public function weightLoss(): static
    {
        return $this->state(fn (): array => ['objective' => 'weight_loss']);
    }

    public function weightGain(): static
    {
        return $this->state(fn (): array => ['objective' => 'weight_gain']);
    }
}
