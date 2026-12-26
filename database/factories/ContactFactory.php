<?php

namespace Database\Factories;

use App\Models\Contact;
use App\Models\Patient;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Contact>
 */
class ContactFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'patient_id' => null,
            'user_id' => null,
            'full_name' => fake()->name(),
            'phone' => '+5255'.fake()->numerify('########'),
            'email' => fake()->optional(0.6)->safeEmail(),
            'kind' => 'lead',
            'status' => 'lead',
            'source' => fake()->optional(0.8)->randomElement([
                'Instagram',
                'Recomendación de paciente',
                'Google Maps',
                'Facebook',
                'Volante en clínica',
                'Referencia médica',
            ]),
            'notes' => fake()->optional(0.8)->sentence(10),
            'next_follow_up_at' => null,
        ];
    }

    public function lead(): static
    {
        return $this->state(fn (): array => [
            'kind' => 'lead',
            'status' => 'lead',
        ]);
    }

    public function followingUp(): static
    {
        return $this->state(fn (): array => [
            'status' => 'following_up',
            'next_follow_up_at' => now()->addDays(fake()->numberBetween(1, 6))->toDateString(),
        ]);
    }

    public function referral(): static
    {
        return $this->state(fn (): array => [
            'kind' => 'referral',
            'status' => 'lead',
            'source' => 'Referencia médica',
        ]);
    }

    public function emergency(): static
    {
        return $this->state(fn (): array => [
            'kind' => 'emergency',
            'status' => 'inactive',
            'next_follow_up_at' => null,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => [
            'status' => 'inactive',
            'next_follow_up_at' => null,
        ]);
    }

    public function convertedTo(?Patient $patient = null): static
    {
        return $this->state(fn (): array => [
            'patient_id' => $patient?->id ?? Patient::factory(),
            'status' => 'patient',
            'next_follow_up_at' => null,
        ]);
    }
}
