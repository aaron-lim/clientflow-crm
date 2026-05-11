<?php

namespace Tests\Feature\LeadIntake;

use App\Models\Activity;
use App\Models\Company;
use App\Models\Contact;
use App\Models\Deal;
use App\Models\User;
use App\Support\Modules\ModuleManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeadIntakeApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_lead_intake_creates_crm_records_and_activity_without_login(): void
    {
        $owner = User::factory()->create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'role' => User::ROLE_ADMIN,
        ]);

        $response = $this->postJson('/api/v1/lead-intake/leads', $this->payload())
            ->assertCreated()
            ->assertJsonPath('message', 'Lead imported successfully.')
            ->assertJsonPath('data.company.name', 'Acme Inc')
            ->assertJsonPath('data.contact.email', 'sarah@acme.com')
            ->assertJsonPath('data.deal.title', 'Website redesign')
            ->assertJsonPath('data.deal.stage', Deal::STAGE_NEW_LEAD);

        $companyId = $response->json('data.company.id');
        $contactId = $response->json('data.contact.id');
        $dealId = $response->json('data.deal.id');

        $this->assertDatabaseHas('companies', [
            'id' => $companyId,
            'name' => 'Acme Inc',
            'status' => Company::STATUS_LEAD,
            'owner_id' => $owner->id,
        ]);
        $this->assertDatabaseHas('contacts', [
            'id' => $contactId,
            'company_id' => $companyId,
            'first_name' => 'Sarah',
            'last_name' => 'Lee',
            'email' => 'sarah@acme.com',
            'phone' => '+1 555 123 4567',
            'owner_id' => $owner->id,
        ]);
        $this->assertDatabaseHas('deals', [
            'id' => $dealId,
            'company_id' => $companyId,
            'contact_id' => $contactId,
            'title' => 'Website redesign',
            'stage' => Deal::STAGE_NEW_LEAD,
            'owner_id' => $owner->id,
        ]);

        $activity = Activity::query()
            ->where('subject_type', Deal::class)
            ->where('subject_id', $dealId)
            ->where('action', Activity::ACTION_LEAD_IMPORTED)
            ->firstOrFail();

        $this->assertNull($activity->user_id);
        $this->assertSame('website_form', $activity->metadata['source']);
        $this->assertSame($companyId, $activity->metadata['company_id']);
        $this->assertSame($contactId, $activity->metadata['contact_id']);
        $this->assertSame($dealId, $activity->metadata['deal_id']);
    }

    public function test_lead_intake_reuses_existing_company_and_contact_but_creates_a_new_deal(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $company = Company::factory()->for($owner, 'owner')->create(['name' => 'Acme Inc']);
        $contact = Contact::factory()
            ->for($company)
            ->for($owner, 'owner')
            ->create(['email' => 'sarah@acme.com']);

        $this->postJson('/api/v1/lead-intake/leads', $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.company.id', $company->id)
            ->assertJsonPath('data.contact.id', $contact->id);

        $this->assertSame(1, Company::query()->count());
        $this->assertSame(1, Contact::query()->count());
        $this->assertSame(1, Deal::query()->count());
    }

    public function test_lead_intake_keeps_reused_contact_and_deal_on_the_imported_company(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $oldCompany = Company::factory()->for($owner, 'owner')->create(['name' => 'Old Company']);
        $contact = Contact::factory()
            ->for($oldCompany)
            ->for($owner, 'owner')
            ->create([
                'email' => 'sarah@acme.com',
                'first_name' => 'Old',
                'last_name' => 'Name',
                'phone' => '+1 555 000 0000',
            ]);

        $response = $this->postJson('/api/v1/lead-intake/leads', $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.contact.id', $contact->id)
            ->assertJsonPath('data.contact.first_name', 'Sarah')
            ->assertJsonPath('data.contact.last_name', 'Lee')
            ->assertJsonPath('data.contact.phone', '+1 555 123 4567');

        $importedCompanyId = $response->json('data.company.id');
        $dealId = $response->json('data.deal.id');

        $this->assertNotSame($oldCompany->id, $importedCompanyId);
        $this->assertDatabaseHas('contacts', [
            'id' => $contact->id,
            'company_id' => $importedCompanyId,
            'first_name' => 'Sarah',
            'last_name' => 'Lee',
            'phone' => '+1 555 123 4567',
        ]);
        $this->assertDatabaseHas('deals', [
            'id' => $dealId,
            'company_id' => $importedCompanyId,
            'contact_id' => $contact->id,
        ]);
    }

    public function test_lead_intake_validates_required_payload_fields(): void
    {
        User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->postJson('/api/v1/lead-intake/leads', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'company_name',
                'contact_first_name',
                'contact_last_name',
                'email',
                'deal_title',
                'source',
            ]);
    }

    public function test_lead_intake_defaults_missing_deal_value_to_zero(): void
    {
        User::factory()->create(['role' => User::ROLE_ADMIN]);
        $payload = $this->payload();
        unset($payload['deal_value']);

        $this->postJson('/api/v1/lead-intake/leads', $payload)
            ->assertCreated()
            ->assertJsonPath('data.deal.value', '0.00');

        $this->assertDatabaseHas('deals', [
            'title' => 'Website redesign',
            'value' => 0,
        ]);
    }

    public function test_disabled_lead_intake_module_blocks_endpoint(): void
    {
        app(ModuleManager::class)->disable('lead-intake');

        $this->postJson('/api/v1/lead-intake/leads', $this->payload())
            ->assertForbidden()
            ->assertJsonPath('message', 'The [lead-intake] module is disabled.');
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(): array
    {
        return [
            'company_name' => 'Acme Inc',
            'contact_first_name' => 'Sarah',
            'contact_last_name' => 'Lee',
            'email' => 'sarah@acme.com',
            'phone' => '+1 555 123 4567',
            'deal_title' => 'Website redesign',
            'deal_value' => 2500,
            'source' => 'website_form',
        ];
    }
}
