<?php

namespace Tests\Feature\Crm;

use App\Models\Activity;
use App\Models\Company;
use App\Models\Contact;
use App\Models\Deal;
use App\Models\Task;
use App\Models\User;
use App\Support\Modules\ModuleManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_viewer_can_load_dashboard_summary(): void
    {
        $viewer = User::factory()->create(['role' => User::ROLE_VIEWER]);
        $owner = User::factory()->create(['role' => User::ROLE_SALES]);
        $company = Company::factory()->for($owner, 'owner')->create(['name' => 'Acme Studio']);

        Company::factory()->for($owner, 'owner')->create();
        Contact::factory()->for($company)->for($owner, 'owner')->count(2)->create();

        Deal::factory()->for($company)->for($owner, 'owner')->create([
            'stage' => Deal::STAGE_NEW_LEAD,
            'value' => 100,
        ]);
        Deal::factory()->for($company)->for($owner, 'owner')->create([
            'stage' => Deal::STAGE_NEGOTIATION,
            'value' => 300,
        ]);
        Deal::factory()->for($company)->for($owner, 'owner')->create([
            'stage' => Deal::STAGE_WON,
            'value' => 500,
        ]);
        Deal::factory()->for($company)->for($owner, 'owner')->create([
            'stage' => Deal::STAGE_LOST,
            'value' => 700,
        ]);

        Task::factory()->for($owner, 'assignedTo')->count(2)->create([
            'status' => Task::STATUS_PENDING,
            'due_date' => now()->subDay()->toDateString(),
        ]);
        Task::factory()->for($owner, 'assignedTo')->create([
            'status' => Task::STATUS_COMPLETED,
            'due_date' => now()->subDay()->toDateString(),
            'completed_at' => now(),
        ]);
        Task::factory()->for($owner, 'assignedTo')->create([
            'status' => Task::STATUS_PENDING,
            'due_date' => now()->addWeek()->toDateString(),
        ]);

        collect(range(1, 6))->each(fn (int $index): Activity => Activity::factory()->create([
            'user_id' => $owner->id,
            'subject_type' => Company::class,
            'subject_id' => $company->id,
            'action' => Activity::ACTION_COMPANY_CREATED,
            'description' => "Activity {$index}",
            'created_at' => now()->subMinutes($index),
        ]));

        $this->actingAs($viewer)->getJson('/api/v1/dashboard')
            ->assertOk()
            ->assertJsonPath('data.total_companies', 2)
            ->assertJsonPath('data.total_contacts', 2)
            ->assertJsonPath('data.open_deals', 2)
            ->assertJsonPath('data.won_deals', 1)
            ->assertJsonPath('data.total_open_deal_value', '400.00')
            ->assertJsonPath('data.overdue_tasks', 2)
            ->assertJsonCount(5, 'data.recent_activities')
            ->assertJsonPath('data.recent_activities.0.description', 'Activity 1')
            ->assertJsonPath('data.recent_activities.0.subject.label', 'Acme Studio');
    }

    public function test_disabled_crm_module_blocks_dashboard_endpoint(): void
    {
        app(ModuleManager::class)->disable('crm');

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)->getJson('/api/v1/dashboard')
            ->assertForbidden()
            ->assertJsonPath('message', 'The [crm] module is disabled.');
    }
}
