<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\SubscriberSource;
use App\Enums\SubscriberStatus;
use App\Models\Subscriber;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Subscriber>
 */
class SubscriberFactory extends Factory
{
    public function definition(): array
    {
        return [
            'email' => fake()->unique()->safeEmail(),
            'name' => fake()->name(),
            'source' => SubscriberSource::Newsletter,
            'status' => SubscriberStatus::Subscribed,
            'consent_at' => now(),
            'consent_ip' => '127.0.0.1',
            'confirmed_at' => now(),
        ];
    }

    public function pending(): static
    {
        return $this->state(fn (): array => ['status' => SubscriberStatus::Pending, 'consent_at' => null, 'confirmed_at' => null, 'confirmation_sent_at' => now()]);
    }

    public function unsubscribed(): static
    {
        return $this->state(fn (): array => ['status' => SubscriberStatus::Unsubscribed, 'unsubscribed_at' => now()]);
    }
}
