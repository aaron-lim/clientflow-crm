<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Company>
 */
class CompanyFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'website' => fake()->url(),
            'industry' => fake()->randomElement(['Technology', 'Consulting', 'Healthcare', 'Finance', 'Retail']),
            'email' => fake()->companyEmail(),
            'phone' => fake()->phoneNumber(),
            'status' => fake()->randomElement(Company::statuses()),
            'owner_id' => User::factory(),
            'notes' => fake()->optional()->paragraph(),
        ];
    }
}
