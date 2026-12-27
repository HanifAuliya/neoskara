<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\EmailCampaign;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EmailCampaign>
 */
class EmailCampaignFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Drop '.fake()->word(),
            'subject' => 'Drop baru Neoskara',
            'preheader' => 'Lihat koleksi terbaru',
            'heading' => 'Drop baru sudah datang',
            'body' => "Koleksi baru dari Barabai.\n\nStok terbatas.",
            'product_ids' => [],
            'button_text' => 'Belanja sekarang',
            'button_url' => '/shop',
        ];
    }
}
