<?php

namespace Database\Factories;

use App\Models\WhatsAppLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WhatsAppLog>
 */
class WhatsAppLogFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'meal_plan_id' => null,
            'patient_id' => null,
            'user_id' => null,
            'phone' => '+5255'.fake()->numerify('########'),
            'mode' => 'quick',
            'status' => 'queued',
            'message' => 'Hola, te comparto tu plan de alimentación personalizado.',
            'provider_message_id' => null,
            'error' => null,
            'sent_at' => null,
            'delivered_at' => null,
        ];
    }

    public function quick(): static
    {
        return $this->state(fn (): array => [
            'mode' => 'quick',
            'status' => 'sent',
            'sent_at' => now(),
        ]);
    }

    public function queued(): static
    {
        return $this->state(fn (): array => [
            'mode' => 'cloud',
            'status' => 'queued',
        ]);
    }

    public function sent(): static
    {
        return $this->state(fn (): array => [
            'mode' => 'cloud',
            'status' => 'sent',
            'provider_message_id' => 'wamid.'.fake()->sha1(),
            'sent_at' => now(),
        ]);
    }

    public function delivered(): static
    {
        return $this->state(fn (): array => [
            'mode' => 'cloud',
            'status' => 'delivered',
            'provider_message_id' => 'wamid.'.fake()->sha1(),
            'sent_at' => now()->subMinutes(10),
            'delivered_at' => now()->subMinutes(8),
        ]);
    }

    public function failed(): static
    {
        return $this->state(fn (): array => [
            'mode' => 'cloud',
            'status' => 'failed',
            'provider_message_id' => 'wamid.'.fake()->sha1(),
            'error' => 'El número de destino no tiene una cuenta de WhatsApp activa.',
        ]);
    }
}
