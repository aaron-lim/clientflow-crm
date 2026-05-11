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

class ActivityApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_viewer_can_list_recent_activities(): void
    {
        $viewer = User::factory()->create(['role' => User::ROLE_VIEWER]);
        $company = Company::factory()->create(['name' => 'Acme Studio']);

        Activity::factory()->create([
            'user_id' => $viewer->id,
            'subject_type' => $company::class,
            'subject_id' => $company->id,
            'action' => Activity::ACTION_COMPANY_CREATED,
            'description' => 'Company Acme Studio was created.',
            'metadata' => ['status' => 'lead'],
        ]);

        $this->actingAs($viewer)->getJson('/api/v1/activities')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.action', Activity::ACTION_COMPANY_CREATED)
            ->assertJsonPath('data.0.description', 'Company Acme Studio was created.')
            ->assertJsonPath('data.0.user.id', $viewer->id)
            ->assertJsonPath('data.0.subject.type', 'company')
            ->assertJsonPath('data.0.subject.id', $company->id)
            ->assertJsonPath('data.0.metadata.status', 'lead');
    }

    public function test_company_contact_and_deal_creation_record_activities(): void
    {
        $sales = User::factory()->create(['role' => User::ROLE_SALES]);

        $companyResponse = $this->actingAs($sales)->postJson('/api/v1/companies', [
            'name' => 'Acme Studio',
            'status' => Company::STATUS_LEAD,
        ])->assertCreated();

        $companyId = $companyResponse->json('data.id');

        $contactResponse = $this->actingAs($sales)->postJson('/api/v1/contacts', [
            'company_id' => $companyId,
            'first_name' => 'Sarah',
            'last_name' => 'Lee',
            'email' => 'sarah@acme.example',
        ])->assertCreated();

        $this->actingAs($sales)->postJson('/api/v1/deals', [
            'company_id' => $companyId,
            'contact_id' => $contactResponse->json('data.id'),
            'title' => 'Website redesign',
            'value' => 2500,
            'stage' => Deal::STAGE_NEW_LEAD,
        ])->assertCreated();

        $this->assertDatabaseHas('activities', [
            'user_id' => $sales->id,
            'action' => Activity::ACTION_COMPANY_CREATED,
            'subject_type' => Company::class,
            'subject_id' => $companyId,
        ]);
        $this->assertDatabaseHas('activities', [
            'user_id' => $sales->id,
            'action' => Activity::ACTION_CONTACT_CREATED,
            'subject_type' => Contact::class,
            'subject_id' => $contactResponse->json('data.id'),
        ]);
        $this->assertDatabaseHas('activities', [
            'user_id' => $sales->id,
            'action' => Activity::ACTION_DEAL_CREATED,
            'subject_type' => Deal::class,
            'subject_id' => 1,
        ]);
    }

    public function test_deal_stage_change_records_activity_with_metadata(): void
    {
        $sales = User::factory()->create(['role' => User::ROLE_SALES]);
        $deal = Deal::factory()->create([
            'owner_id' => $sales->id,
            'stage' => Deal::STAGE_PROPOSAL_SENT,
        ]);

        $this->actingAs($sales)->patchJson("/api/v1/deals/{$deal->id}/stage", [
            'stage' => Deal::STAGE_WON,
        ])->assertOk();

        $activity = Activity::query()
            ->where('action', Activity::ACTION_DEAL_STAGE_CHANGED)
            ->where('subject_type', Deal::class)
            ->where('subject_id', $deal->id)
            ->firstOrFail();

        $this->assertSame($sales->id, $activity->user_id);
        $this->assertSame(Deal::STAGE_PROPOSAL_SENT, $activity->metadata['from_stage']);
        $this->assertSame(Deal::STAGE_WON, $activity->metadata['to_stage']);
    }

    public function test_task_completion_records_activity(): void
    {
        $sales = User::factory()->create(['role' => User::ROLE_SALES]);
        $task = Task::factory()->create([
            'assigned_to' => $sales->id,
            'status' => Task::STATUS_PENDING,
        ]);

        $this->actingAs($sales)->patchJson("/api/v1/tasks/{$task->id}/complete")
            ->assertOk();

        $this->assertDatabaseHas('activities', [
            'user_id' => $sales->id,
            'action' => Activity::ACTION_TASK_COMPLETED,
            'subject_type' => Task::class,
            'subject_id' => $task->id,
        ]);
    }

    public function test_completing_an_already_completed_task_does_not_duplicate_activity(): void
    {
        $sales = User::factory()->create(['role' => User::ROLE_SALES]);
        $task = Task::factory()->create([
            'assigned_to' => $sales->id,
            'status' => Task::STATUS_COMPLETED,
            'completed_at' => now()->subDay(),
        ]);

        $this->actingAs($sales)->patchJson("/api/v1/tasks/{$task->id}/complete")
            ->assertOk();

        $this->assertSame(0, Activity::query()
            ->where('action', Activity::ACTION_TASK_COMPLETED)
            ->where('subject_type', Task::class)
            ->where('subject_id', $task->id)
            ->count());
    }

    public function test_disabled_crm_module_blocks_activity_endpoint(): void
    {
        app(ModuleManager::class)->disable('crm');

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)->getJson('/api/v1/activities')
            ->assertForbidden()
            ->assertJsonPath('message', 'The [crm] module is disabled.');
    }
}
