<?php

namespace Database\Factories;

use App\Models\BannedEmail;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BannedEmail>
 */
class BannedEmailFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'email_hash' => BannedEmail::hashFor(fake()->unique()->safeEmail()),
            'reason' => fake()->sentence(),
        ];
    }
}
