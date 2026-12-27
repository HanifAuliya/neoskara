<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\DeviceType;
use App\Models\PageView;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PageView>
 */
class PageViewFactory extends Factory
{
    public function definition(): array
    {
        return [
            'path' => '/',
            'route_name' => 'home',
            'visitor_hash' => hash('sha256', fake()->uuid()),
            'device' => DeviceType::Desktop,
            'created_at' => now(),
        ];
    }

    public function at(DateTimeInterface $time): static
    {
        return $this->state(fn (): array => ['created_at' => $time]);
    }

    public function visitor(string $id): static
    {
        return $this->state(fn (): array => ['visitor_hash' => hash('sha256', $id)]);
    }
}
