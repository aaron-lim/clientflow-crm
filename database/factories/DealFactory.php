<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\Deal;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Deal>
 */
class DealFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'contact_id' => null,
            'title' => fake()->randomElement([
                'Website redesign',
                'CRM rollout',
                'Support retainer',
                'Marketing automation',
                'Operations dashboard',
            ]),
            'value' => fake()->randomFloat(2, 1000, 50000),
            'stage' => fake()->randomElement(Deal::stages()),
            'expected_close_date' => fake()->optional()->dateTimeBetween('now', '+90 days')?->format('Y-m-d'),
            'owner_id' => User::factory(),
            'notes' => fake()->optional()->paragraph(),
        ];
    }
}
