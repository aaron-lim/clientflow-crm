<?php

namespace Tests\Feature\Crm;

use App\Models\Company;
use App\Models\Contact;
use App\Models\Deal;
use App\Models\Task;
use App\Models\User;
use App\Support\Modules\ModuleManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_sales_user_can_create_a_task(): void
    {
        $sales = User::factory()->create(['role' => User::ROLE_SALES]);
        $company = Company::factory()->create();
        $contact = Contact::factory()->create(['company_id' => $company->id]);
        $deal = Deal::factory()->create(['company_id' => $company->id, 'contact_id' => $contact->id]);

        $response = $this->actingAs($sales)->postJson('/api/v1/tasks', [
            'company_id' => $company->id,
            'contact_id' => $contact->id,
            'deal_id' => $deal->id,
            'assigned_to' => $sales->id,
            'title' => 'Follow up on proposal',
            'description' => 'Send revised scope and timeline.',
            'due_date' => '2026-06-20',
            'priority' => Task::PRIORITY_HIGH,
            'status' => Task::STATUS_PENDING,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.title', 'Follow up on proposal')
            ->assertJsonPath('data.priority', Task::PRIORITY_HIGH)
            ->assertJsonPath('data.status', Task::STATUS_PENDING)
            ->assertJsonPath('data.company.id', $company->id)
            ->assertJsonPath('data.contact.id', $contact->id)
            ->assertJsonPath('data.deal.id', $deal->id)
            ->assertJsonPath('data.assigned_to.id', $sales->id);

        $this->assertDatabaseHas('tasks', [
            'company_id' => $company->id,
            'contact_id' => $contact->id,
            'deal_id' => $deal->id,
            'assigned_to' => $sales->id,
            'title' => 'Follow up on proposal',
        ]);
    }

    public function test_viewer_cannot_create_update_delete_or_complete_tasks(): void
    {
        $viewer = User::factory()->create(['role' => User::ROLE_VIEWER]);
        $task = Task::factory()->create(['status' => Task::STATUS_PENDING]);

        $this->actingAs($viewer)->postJson('/api/v1/tasks', [
            'assigned_to' => $viewer->id,
            'title' => 'Blocked Task',
            'priority' => Task::PRIORITY_LOW,
            'status' => Task::STATUS_PENDING,
        ])->assertForbidden();

        $this->actingAs($viewer)->putJson("/api/v1/tasks/{$task->id}", [
            'assigned_to' => $viewer->id,
            'title' => 'Blocked Update',
            'priority' => Task::PRIORITY_HIGH,
            'status' => Task::STATUS_PENDING,
        ])->assertForbidden();

        $this->actingAs($viewer)->patchJson("/api/v1/tasks/{$task->id}/complete")
            ->assertForbidden();

        $this->actingAs($viewer)->deleteJson("/api/v1/tasks/{$task->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'status' => Task::STATUS_PENDING,
        ]);
        $this->assertDatabaseMissing('tasks', [
            'title' => 'Blocked Task',
        ]);
    }

    public function test_task_creation_validates_required_fields(): void
    {
        $sales = User::factory()->create(['role' => User::ROLE_SALES]);

        $this->actingAs($sales)->postJson('/api/v1/tasks', [
            'company_id' => 999,
            'contact_id' => 999,
            'deal_id' => 999,
            'assigned_to' => 999,
            'title' => '',
            'due_date' => 'not-a-date',
            'priority' => 'urgent',
            'status' => 'blocked',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['company_id', 'contact_id', 'deal_id', 'assigned_to', 'title', 'due_date', 'priority', 'status']);
    }

    public function test_task_relationships_must_match_when_multiple_subjects_are_selected(): void
    {
        $sales = User::factory()->create(['role' => User::ROLE_SALES]);
        $selectedCompany = Company::factory()->create();
        $otherCompany = Company::factory()->create();
        $otherCompanyContact = Contact::factory()->create(['company_id' => $otherCompany->id]);
        $otherCompanyDeal = Deal::factory()->create([
            'company_id' => $otherCompany->id,
            'contact_id' => $otherCompanyContact->id,
        ]);

        $this->actingAs($sales)->postJson('/api/v1/tasks', [
            'company_id' => $selectedCompany->id,
            'contact_id' => $otherCompanyContact->id,
            'deal_id' => $otherCompanyDeal->id,
            'assigned_to' => $sales->id,
            'title' => 'Mismatched follow up',
            'priority' => Task::PRIORITY_HIGH,
            'status' => Task::STATUS_PENDING,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['contact_id', 'deal_id']);
    }

    public function test_task_update_can_omit_assignee_and_preserve_existing_assignment(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $assignee = User::factory()->create(['role' => User::ROLE_SALES]);
        $task = Task::factory()->create([
            'assigned_to' => $assignee->id,
            'title' => 'Original Task',
            'priority' => Task::PRIORITY_LOW,
            'status' => Task::STATUS_PENDING,
        ]);

        $this->actingAs($admin)->putJson("/api/v1/tasks/{$task->id}", [
            'company_id' => null,
            'contact_id' => null,
            'deal_id' => null,
            'title' => 'Updated Task',
            'description' => 'Edited from the compact Vue form.',
            'due_date' => '2026-07-01',
            'priority' => Task::PRIORITY_MEDIUM,
            'status' => Task::STATUS_PENDING,
        ])
            ->assertOk()
            ->assertJsonPath('data.title', 'Updated Task')
            ->assertJsonPath('data.assigned_to.id', $assignee->id);

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'assigned_to' => $assignee->id,
        ]);
    }

    public function test_viewer_can_list_filter_overdue_and_paginate_tasks(): void
    {
        $assignee = User::factory()->create(['role' => User::ROLE_SALES]);

        Task::factory()->create([
            'assigned_to' => $assignee->id,
            'title' => 'Overdue follow up',
            'due_date' => now()->subDay()->toDateString(),
            'priority' => Task::PRIORITY_HIGH,
            'status' => Task::STATUS_PENDING,
        ]);
        Task::factory()->create([
            'assigned_to' => $assignee->id,
            'title' => 'Future follow up',
            'due_date' => now()->addDay()->toDateString(),
            'priority' => Task::PRIORITY_HIGH,
            'status' => Task::STATUS_PENDING,
        ]);
        Task::factory()->create([
            'assigned_to' => $assignee->id,
            'title' => 'Completed old task',
            'due_date' => now()->subDay()->toDateString(),
            'priority' => Task::PRIORITY_HIGH,
            'status' => Task::STATUS_COMPLETED,
            'completed_at' => now(),
        ]);

        $viewer = User::factory()->create(['role' => User::ROLE_VIEWER]);

        $response = $this->actingAs($viewer)->getJson('/api/v1/tasks?status=pending&priority=high&overdue=1&per_page=1');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Overdue follow up')
            ->assertJsonPath('data.0.status', Task::STATUS_PENDING)
            ->assertJsonPath('data.0.priority', Task::PRIORITY_HIGH)
            ->assertJsonPath('meta.per_page', 1)
            ->assertJsonPath('meta.total', 1);
    }

    public function test_admin_can_show_update_and_delete_a_task(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $assignee = User::factory()->create(['role' => User::ROLE_SALES]);
        $newAssignee = User::factory()->create(['role' => User::ROLE_SALES]);
        $company = Company::factory()->create();
        $task = Task::factory()->create([
            'company_id' => $company->id,
            'assigned_to' => $assignee->id,
            'title' => 'Original Task',
            'priority' => Task::PRIORITY_LOW,
        ]);

        $this->actingAs($admin)->getJson("/api/v1/tasks/{$task->id}")
            ->assertOk()
            ->assertJsonPath('data.title', 'Original Task')
            ->assertJsonPath('data.assigned_to.id', $assignee->id);

        $this->actingAs($admin)->putJson("/api/v1/tasks/{$task->id}", [
            'company_id' => $company->id,
            'contact_id' => null,
            'deal_id' => null,
            'assigned_to' => $newAssignee->id,
            'title' => 'Updated Task',
            'description' => 'Updated description.',
            'due_date' => '2026-07-01',
            'priority' => Task::PRIORITY_MEDIUM,
            'status' => Task::STATUS_PENDING,
        ])
            ->assertOk()
            ->assertJsonPath('data.title', 'Updated Task')
            ->assertJsonPath('data.priority', Task::PRIORITY_MEDIUM)
            ->assertJsonPath('data.assigned_to.id', $newAssignee->id);

        $this->actingAs($admin)->deleteJson("/api/v1/tasks/{$task->id}")
            ->assertNoContent();

        $this->assertDatabaseMissing('tasks', [
            'id' => $task->id,
        ]);
    }

    public function test_sales_user_can_mark_task_completed(): void
    {
        $sales = User::factory()->create(['role' => User::ROLE_SALES]);
        $task = Task::factory()->create([
            'assigned_to' => $sales->id,
            'status' => Task::STATUS_PENDING,
            'completed_at' => null,
        ]);

        $this->actingAs($sales)->patchJson("/api/v1/tasks/{$task->id}/complete")
            ->assertOk()
            ->assertJsonPath('data.status', Task::STATUS_COMPLETED)
            ->assertJsonPath('data.completed_at', fn (?string $completedAt): bool => $completedAt !== null);

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'status' => Task::STATUS_COMPLETED,
        ]);
    }

    public function test_disabled_crm_module_blocks_task_endpoints(): void
    {
        app(ModuleManager::class)->disable('crm');

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)->getJson('/api/v1/tasks')
            ->assertForbidden()
            ->assertJsonPath('message', 'The [crm] module is disabled.');
    }
}
