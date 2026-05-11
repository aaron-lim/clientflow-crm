<?php

namespace Tests\Feature\Crm;

use App\Models\Activity;
use App\Models\Company;
use App\Models\Contact;
use App\Models\Deal;
use App\Models\User;
use App\Support\Modules\ModuleManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DealApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_sales_user_can_create_a_deal(): void
    {
        $sales = User::factory()->create(['role' => User::ROLE_SALES]);
        $company = Company::factory()->create();
        $contact = Contact::factory()->create(['company_id' => $company->id]);

        $response = $this->actingAs($sales)->postJson('/api/v1/deals', [
            'company_id' => $company->id,
            'contact_id' => $contact->id,
            'title' => 'Website redesign',
            'value' => 2500,
            'stage' => Deal::STAGE_NEW_LEAD,
            'expected_close_date' => '2026-06-15',
            'notes' => 'Inbound lead from the site.',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.title', 'Website redesign')
            ->assertJsonPath('data.value', '2500.00')
            ->assertJsonPath('data.stage', Deal::STAGE_NEW_LEAD)
            ->assertJsonPath('data.company.id', $company->id)
            ->assertJsonPath('data.contact.id', $contact->id)
            ->assertJsonPath('data.owner.id', $sales->id);

        $this->assertDatabaseHas('deals', [
            'company_id' => $company->id,
            'contact_id' => $contact->id,
            'title' => 'Website redesign',
            'owner_id' => $sales->id,
        ]);
    }

    public function test_viewer_cannot_create_update_delete_or_change_deal_stage(): void
    {
        $viewer = User::factory()->create(['role' => User::ROLE_VIEWER]);
        $deal = Deal::factory()->create(['stage' => Deal::STAGE_NEW_LEAD]);

        $this->actingAs($viewer)->postJson('/api/v1/deals', [
            'company_id' => $deal->company_id,
            'title' => 'Blocked Deal',
            'value' => 1000,
            'stage' => Deal::STAGE_CONTACTED,
        ])->assertForbidden();

        $this->actingAs($viewer)->putJson("/api/v1/deals/{$deal->id}", [
            'company_id' => $deal->company_id,
            'title' => 'Blocked Update',
            'value' => 1000,
            'stage' => Deal::STAGE_CONTACTED,
        ])->assertForbidden();

        $this->actingAs($viewer)->patchJson("/api/v1/deals/{$deal->id}/stage", [
            'stage' => Deal::STAGE_WON,
        ])->assertForbidden();

        $this->actingAs($viewer)->deleteJson("/api/v1/deals/{$deal->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('deals', [
            'id' => $deal->id,
            'stage' => Deal::STAGE_NEW_LEAD,
        ]);
        $this->assertDatabaseMissing('deals', [
            'title' => 'Blocked Deal',
        ]);
    }

    public function test_deal_creation_validates_required_fields(): void
    {
        $sales = User::factory()->create(['role' => User::ROLE_SALES]);

        $this->actingAs($sales)->postJson('/api/v1/deals', [
            'company_id' => 999,
            'contact_id' => 999,
            'title' => '',
            'value' => -10,
            'stage' => 'bad_stage',
            'expected_close_date' => 'not-a-date',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['company_id', 'contact_id', 'title', 'value', 'stage', 'expected_close_date']);
    }

    public function test_deal_contact_must_belong_to_the_selected_company(): void
    {
        $sales = User::factory()->create(['role' => User::ROLE_SALES]);
        $selectedCompany = Company::factory()->create();
        $otherCompany = Company::factory()->create();
        $otherCompanyContact = Contact::factory()->create(['company_id' => $otherCompany->id]);
        $deal = Deal::factory()->create([
            'company_id' => $selectedCompany->id,
            'stage' => Deal::STAGE_NEW_LEAD,
        ]);

        $payload = [
            'company_id' => $selectedCompany->id,
            'contact_id' => $otherCompanyContact->id,
            'title' => 'Mismatched contact deal',
            'value' => 2500,
            'stage' => Deal::STAGE_CONTACTED,
        ];

        $this->actingAs($sales)->postJson('/api/v1/deals', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['contact_id']);

        $this->actingAs($sales)->putJson("/api/v1/deals/{$deal->id}", $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['contact_id']);
    }

    public function test_viewer_can_list_search_filter_and_paginate_deals(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_SALES]);
        $otherOwner = User::factory()->create(['role' => User::ROLE_SALES]);

        Deal::factory()->create([
            'title' => 'Acme Redesign',
            'stage' => Deal::STAGE_PROPOSAL_SENT,
            'owner_id' => $owner->id,
        ]);
        Deal::factory()->create([
            'title' => 'Acme Support',
            'stage' => Deal::STAGE_CONTACTED,
            'owner_id' => $owner->id,
        ]);
        Deal::factory()->create([
            'title' => 'Beta Portal',
            'stage' => Deal::STAGE_PROPOSAL_SENT,
            'owner_id' => $otherOwner->id,
        ]);

        $viewer = User::factory()->create(['role' => User::ROLE_VIEWER]);

        $response = $this->actingAs($viewer)->getJson("/api/v1/deals?search=acme&stage=proposal_sent&owner_id={$owner->id}&per_page=1");

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Acme Redesign')
            ->assertJsonPath('data.0.stage', Deal::STAGE_PROPOSAL_SENT)
            ->assertJsonPath('data.0.owner.id', $owner->id)
            ->assertJsonPath('meta.per_page', 1)
            ->assertJsonPath('meta.total', 1);
    }

    public function test_admin_can_show_update_and_delete_a_deal(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $company = Company::factory()->create(['name' => 'Original Company']);
        $newCompany = Company::factory()->create(['name' => 'Updated Company']);
        $contact = Contact::factory()->create(['company_id' => $newCompany->id]);
        $owner = User::factory()->create(['role' => User::ROLE_SALES]);
        $deal = Deal::factory()->create([
            'company_id' => $company->id,
            'owner_id' => $owner->id,
            'title' => 'Original Deal',
            'stage' => Deal::STAGE_NEW_LEAD,
        ]);

        $this->actingAs($admin)->getJson("/api/v1/deals/{$deal->id}")
            ->assertOk()
            ->assertJsonPath('data.title', 'Original Deal')
            ->assertJsonPath('data.company.id', $company->id)
            ->assertJsonPath('data.owner.id', $owner->id);

        $this->actingAs($admin)->putJson("/api/v1/deals/{$deal->id}", [
            'company_id' => $newCompany->id,
            'contact_id' => $contact->id,
            'title' => 'Updated Deal',
            'value' => 7500,
            'stage' => Deal::STAGE_NEGOTIATION,
            'expected_close_date' => '2026-07-01',
            'owner_id' => $admin->id,
            'notes' => 'Updated scope.',
        ])
            ->assertOk()
            ->assertJsonPath('data.title', 'Updated Deal')
            ->assertJsonPath('data.value', '7500.00')
            ->assertJsonPath('data.stage', Deal::STAGE_NEGOTIATION)
            ->assertJsonPath('data.company.id', $newCompany->id)
            ->assertJsonPath('data.contact.id', $contact->id)
            ->assertJsonPath('data.owner.id', $admin->id);

        $this->actingAs($admin)->deleteJson("/api/v1/deals/{$deal->id}")
            ->assertNoContent();

        $this->assertDatabaseMissing('deals', [
            'id' => $deal->id,
        ]);
    }

    public function test_sales_user_can_update_deal_stage(): void
    {
        $sales = User::factory()->create(['role' => User::ROLE_SALES]);
        $deal = Deal::factory()->create([
            'owner_id' => $sales->id,
            'stage' => Deal::STAGE_PROPOSAL_SENT,
        ]);

        $this->actingAs($sales)->patchJson("/api/v1/deals/{$deal->id}/stage", [
            'stage' => Deal::STAGE_WON,
        ])
            ->assertOk()
            ->assertJsonPath('data.stage', Deal::STAGE_WON);

        $this->assertDatabaseHas('deals', [
            'id' => $deal->id,
            'stage' => Deal::STAGE_WON,
        ]);
    }

    public function test_deal_stage_update_records_activity_only_when_stage_changes(): void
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
            ->where('subject_type', Deal::class)
            ->where('subject_id', $deal->id)
            ->where('action', Activity::ACTION_DEAL_STAGE_CHANGED)
            ->firstOrFail();

        $this->assertSame($sales->id, $activity->user_id);
        $this->assertSame(Deal::STAGE_PROPOSAL_SENT, $activity->metadata['from_stage']);
        $this->assertSame(Deal::STAGE_WON, $activity->metadata['to_stage']);

        $this->actingAs($sales)->patchJson("/api/v1/deals/{$deal->id}/stage", [
            'stage' => Deal::STAGE_WON,
        ])->assertOk();

        $this->assertSame(1, Activity::query()
            ->where('subject_type', Deal::class)
            ->where('subject_id', $deal->id)
            ->where('action', Activity::ACTION_DEAL_STAGE_CHANGED)
            ->count());
    }

    public function test_disabled_crm_module_blocks_deal_endpoints(): void
    {
        app(ModuleManager::class)->disable('crm');

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)->getJson('/api/v1/deals')
            ->assertForbidden()
            ->assertJsonPath('message', 'The [crm] module is disabled.');
    }
}
