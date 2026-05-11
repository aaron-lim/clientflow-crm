<?php

namespace Tests\Feature\Reports;

use App\Models\Deal;
use App\Models\Task;
use App\Models\User;
use App\Support\Modules\ModuleManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportsSummaryApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_reports_summary_is_blocked_while_reports_module_is_disabled(): void
    {
        $viewer = User::factory()->create(['role' => User::ROLE_VIEWER]);

        $this->actingAs($viewer)->getJson('/api/v1/reports/summary')
            ->assertForbidden()
            ->assertJsonPath('message', 'The [reports] module is disabled.');
    }

    public function test_reports_summary_returns_pipeline_and_task_metrics_when_enabled(): void
    {
        app(ModuleManager::class)->enable('reports');

        $viewer = User::factory()->create(['role' => User::ROLE_VIEWER]);
        $owner = User::factory()->create(['role' => User::ROLE_SALES]);

        Deal::factory()->for($owner, 'owner')->create([
            'stage' => Deal::STAGE_NEW_LEAD,
            'value' => 100,
        ]);
        Deal::factory()->for($owner, 'owner')->create([
            'stage' => Deal::STAGE_NEGOTIATION,
            'value' => 300,
        ]);
        Deal::factory()->for($owner, 'owner')->create([
            'stage' => Deal::STAGE_WON,
            'value' => 500,
        ]);
        Deal::factory()->for($owner, 'owner')->create([
            'stage' => Deal::STAGE_LOST,
            'value' => 700,
        ]);

        Task::factory()->for($owner, 'assignedTo')->create([
            'status' => Task::STATUS_COMPLETED,
            'completed_at' => now(),
            'due_date' => now()->subDay()->toDateString(),
        ]);
        Task::factory()->for($owner, 'assignedTo')->create([
            'status' => Task::STATUS_PENDING,
            'due_date' => now()->subDay()->toDateString(),
        ]);
        Task::factory()->for($owner, 'assignedTo')->create([
            'status' => Task::STATUS_PENDING,
            'due_date' => now()->addWeek()->toDateString(),
        ]);

        $response = $this->actingAs($viewer)->getJson('/api/v1/reports/summary')
            ->assertOk()
            ->assertJsonPath('data.total_open_deal_value', '400.00')
            ->assertJsonPath('data.total_won_deal_value', '500.00')
            ->assertJsonPath('data.completed_tasks', 1)
            ->assertJsonPath('data.overdue_tasks', 1);

        $dealsByStage = collect($response->json('data.deals_by_stage'))->keyBy('stage');

        $this->assertSame(1, $dealsByStage[Deal::STAGE_NEW_LEAD]['count']);
        $this->assertSame('100.00', $dealsByStage[Deal::STAGE_NEW_LEAD]['value']);
        $this->assertSame(1, $dealsByStage[Deal::STAGE_NEGOTIATION]['count']);
        $this->assertSame('300.00', $dealsByStage[Deal::STAGE_NEGOTIATION]['value']);
        $this->assertSame(1, $dealsByStage[Deal::STAGE_WON]['count']);
        $this->assertSame('500.00', $dealsByStage[Deal::STAGE_WON]['value']);
        $this->assertSame(1, $dealsByStage[Deal::STAGE_LOST]['count']);
        $this->assertSame('700.00', $dealsByStage[Deal::STAGE_LOST]['value']);
    }
}
