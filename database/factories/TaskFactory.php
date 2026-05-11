<?php

namespace Database\Factories;

use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Task>
 */
class TaskFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_id' => null,
            'contact_id' => null,
            'deal_id' => null,
            'assigned_to' => User::factory(),
            'title' => fake()->randomElement([
                'Follow up with client',
                'Prepare proposal',
                'Review contract',
                'Schedule discovery call',
                'Send onboarding notes',
            ]),
            'description' => fake()->optional()->paragraph(),
            'due_date' => fake()->optional()->dateTimeBetween('-7 days', '+30 days')?->format('Y-m-d'),
            'priority' => fake()->randomElement(Task::priorities()),
            'status' => Task::STATUS_PENDING,
            'completed_at' => null,
        ];
    }
}
