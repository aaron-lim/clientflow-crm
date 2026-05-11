<?php

namespace Tests\Feature\Crm;

use App\Domain\Crm\Events\CompanyCreated;
use App\Domain\Crm\Events\ContactCreated;
use App\Domain\Crm\Events\DealCreated;
use App\Domain\Crm\Events\DealStageChanged;
use App\Domain\Crm\Events\LeadImported;
use App\Domain\Crm\Events\TaskCompleted;
use App\Models\Activity;
use App\Models\Company;
use App\Models\Contact;
use App\Models\Deal;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class CrmDomainEventTest extends TestCase
{
    use RefreshDatabase;

    public function test_crm_write_endpoints_dispatch_domain_events(): void
    {
        Event::fake([
            CompanyCreated::class,
            ContactCreated::class,
            DealCreated::class,
            DealStageChanged::class,
            TaskCompleted::class,
        ]);

        $sales = User::factory()->create(['role' => User::ROLE_SALES]);

        $companyResponse = $this->actingAs($sales)->postJson('/api/v1/companies', [
            'name' => 'Acme Studio',
            'status' => Company::STATUS_LEAD,
        ])->assertCreated();

        $companyId = $companyResponse->json('data.id');

        Event::assertDispatched(
            CompanyCreated::class,
            fn (CompanyCreated $event): bool => $event->company->id === $companyId
                && $event->user?->is($sales)
        );

        $contactResponse = $this->actingAs($sales)->postJson('/api/v1/contacts', [
            'company_id' => $companyId,
            'first_name' => 'Sarah',
            'last_name' => 'Lee',
            'email' => 'sarah@acme.example',
        ])->assertCreated();

        $contactId = $contactResponse->json('data.id');

        Event::assertDispatched(
            ContactCreated::class,
            fn (ContactCreated $event): bool => $event->contact->id === $contactId
                && $event->user?->is($sales)
        );

        $dealResponse = $this->actingAs($sales)->postJson('/api/v1/deals', [
            'company_id' => $companyId,
            'contact_id' => $contactId,
            'title' => 'Website redesign',
            'value' => 2500,
            'stage' => Deal::STAGE_PROPOSAL_SENT,
        ])->assertCreated();

        $dealId = $dealResponse->json('data.id');

        Event::assertDispatched(
            DealCreated::class,
            fn (DealCreated $event): bool => $event->deal->id === $dealId
                && $event->user?->is($sales)
        );

        $this->actingAs($sales)->patchJson("/api/v1/deals/{$dealId}/stage", [
            'stage' => Deal::STAGE_WON,
        ])->assertOk();

        Event::assertDispatched(
            DealStageChanged::class,
            fn (DealStageChanged $event): bool => $event->deal->id === $dealId
                && $event->user?->is($sales)
                && $event->fromStage === Deal::STAGE_PROPOSAL_SENT
                && $event->toStage === Deal::STAGE_WON
        );

        $task = Task::factory()->create([
            'assigned_to' => $sales->id,
            'status' => Task::STATUS_PENDING,
        ]);

        $this->actingAs($sales)->patchJson("/api/v1/tasks/{$task->id}/complete")
            ->assertOk();

        Event::assertDispatched(
            TaskCompleted::class,
            fn (TaskCompleted $event): bool => $event->task->id === $task->id
                && $event->user?->is($sales)
        );
    }

    public function test_activity_listener_records_crm_domain_events(): void
    {
        $sales = User::factory()->create(['role' => User::ROLE_SALES]);
        $company = Company::factory()->create(['name' => 'Acme Studio', 'status' => Company::STATUS_LEAD]);
        $contact = Contact::factory()->for($company)->create(['first_name' => 'Sarah', 'last_name' => 'Lee']);
        $deal = Deal::factory()->for($company)->for($contact)->create([
            'title' => 'Website redesign',
            'stage' => Deal::STAGE_PROPOSAL_SENT,
        ]);
        $task = Task::factory()->create([
            'title' => 'Follow up on proposal',
            'status' => Task::STATUS_COMPLETED,
            'completed_at' => now(),
        ]);

        event(new CompanyCreated($company, $sales));
        event(new ContactCreated($contact, $sales));
        event(new DealCreated($deal, $sales));
        event(new DealStageChanged($deal, $sales, Deal::STAGE_PROPOSAL_SENT, Deal::STAGE_WON));
        event(new TaskCompleted($task, $sales));
        event(new LeadImported($company, $contact, $deal, null, ['source' => 'website_form']));

        $this->assertDatabaseHas('activities', [
            'user_id' => $sales->id,
            'subject_type' => Company::class,
            'subject_id' => $company->id,
            'action' => Activity::ACTION_COMPANY_CREATED,
        ]);
        $this->assertDatabaseHas('activities', [
            'user_id' => $sales->id,
            'subject_type' => Contact::class,
            'subject_id' => $contact->id,
            'action' => Activity::ACTION_CONTACT_CREATED,
        ]);
        $this->assertDatabaseHas('activities', [
            'user_id' => $sales->id,
            'subject_type' => Deal::class,
            'subject_id' => $deal->id,
            'action' => Activity::ACTION_DEAL_CREATED,
        ]);
        $this->assertDatabaseHas('activities', [
            'user_id' => $sales->id,
            'subject_type' => Deal::class,
            'subject_id' => $deal->id,
            'action' => Activity::ACTION_DEAL_STAGE_CHANGED,
        ]);
        $this->assertDatabaseHas('activities', [
            'user_id' => $sales->id,
            'subject_type' => Task::class,
            'subject_id' => $task->id,
            'action' => Activity::ACTION_TASK_COMPLETED,
        ]);

        $leadActivity = Activity::query()
            ->where('subject_type', Deal::class)
            ->where('subject_id', $deal->id)
            ->where('action', Activity::ACTION_LEAD_IMPORTED)
            ->firstOrFail();

        $this->assertNull($leadActivity->user_id);
        $this->assertSame('website_form', $leadActivity->metadata['source']);
        $this->assertSame($company->id, $leadActivity->metadata['company_id']);
        $this->assertSame($contact->id, $leadActivity->metadata['contact_id']);
    }
}
