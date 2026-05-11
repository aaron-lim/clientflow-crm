<?php

namespace Database\Factories;

use App\Models\Activity;
use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Activity>
 */
class ActivityFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'subject_type' => Company::class,
            'subject_id' => Company::factory(),
            'action' => Activity::ACTION_COMPANY_CREATED,
            'description' => fake()->sentence(),
            'metadata' => null,
        ];
    }
}
