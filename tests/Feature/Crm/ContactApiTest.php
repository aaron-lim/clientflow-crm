<?php

namespace Tests\Feature\Crm;

use App\Models\Company;
use App\Models\Contact;
use App\Models\User;
use App\Support\Modules\ModuleManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_sales_user_can_create_a_contact(): void
    {
        $sales = User::factory()->create(['role' => User::ROLE_SALES]);
        $company = Company::factory()->create();

        $response = $this->actingAs($sales)->postJson('/api/v1/contacts', [
            'company_id' => $company->id,
            'first_name' => 'Sarah',
            'last_name' => 'Lee',
            'email' => 'sarah@example.com',
            'phone' => '+1 555 123 4567',
            'job_title' => 'Operations Director',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.first_name', 'Sarah')
            ->assertJsonPath('data.last_name', 'Lee')
            ->assertJsonPath('data.email', 'sarah@example.com')
            ->assertJsonPath('data.company.id', $company->id)
            ->assertJsonPath('data.owner.id', $sales->id);

        $this->assertDatabaseHas('contacts', [
            'company_id' => $company->id,
            'first_name' => 'Sarah',
            'last_name' => 'Lee',
            'owner_id' => $sales->id,
        ]);
    }

    public function test_viewer_cannot_create_update_or_delete_contacts(): void
    {
        $viewer = User::factory()->create(['role' => User::ROLE_VIEWER]);
        $contact = Contact::factory()->create();

        $this->actingAs($viewer)->postJson('/api/v1/contacts', [
            'company_id' => $contact->company_id,
            'first_name' => 'Blocked',
            'last_name' => 'Contact',
            'email' => 'blocked@example.com',
        ])->assertForbidden();

        $this->actingAs($viewer)->putJson("/api/v1/contacts/{$contact->id}", [
            'company_id' => $contact->company_id,
            'first_name' => 'Blocked',
            'last_name' => 'Update',
            'email' => 'blocked-update@example.com',
        ])->assertForbidden();

        $this->actingAs($viewer)->deleteJson("/api/v1/contacts/{$contact->id}")
            ->assertForbidden();

        $this->assertDatabaseMissing('contacts', [
            'email' => 'blocked@example.com',
        ]);
        $this->assertDatabaseHas('contacts', [
            'id' => $contact->id,
            'email' => $contact->email,
        ]);
    }

    public function test_contact_creation_validates_required_fields(): void
    {
        $sales = User::factory()->create(['role' => User::ROLE_SALES]);

        $this->actingAs($sales)->postJson('/api/v1/contacts', [
            'company_id' => 999,
            'first_name' => '',
            'last_name' => '',
            'email' => 'not-an-email',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['company_id', 'first_name', 'last_name', 'email']);
    }

    public function test_viewer_can_list_search_filter_and_paginate_contacts(): void
    {
        $acme = Company::factory()->create(['name' => 'Acme Studio']);
        $beta = Company::factory()->create(['name' => 'Beta Labs']);

        Contact::factory()->create([
            'company_id' => $acme->id,
            'first_name' => 'Sarah',
            'last_name' => 'Lee',
            'email' => 'sarah@acme.example',
        ]);
        Contact::factory()->create([
            'company_id' => $acme->id,
            'first_name' => 'Sam',
            'last_name' => 'Morgan',
            'email' => 'sam@acme.example',
        ]);
        Contact::factory()->create([
            'company_id' => $beta->id,
            'first_name' => 'Sarah',
            'last_name' => 'Stone',
            'email' => 'sarah@beta.example',
        ]);

        $viewer = User::factory()->create(['role' => User::ROLE_VIEWER]);

        $response = $this->actingAs($viewer)->getJson("/api/v1/contacts?search=sarah&company_id={$acme->id}&per_page=1");

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.first_name', 'Sarah')
            ->assertJsonPath('data.0.last_name', 'Lee')
            ->assertJsonPath('data.0.company.id', $acme->id)
            ->assertJsonPath('meta.per_page', 1)
            ->assertJsonPath('meta.total', 1);
    }

    public function test_admin_can_show_update_and_delete_a_contact(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $company = Company::factory()->create(['name' => 'Original Company']);
        $newCompany = Company::factory()->create(['name' => 'Updated Company']);
        $owner = User::factory()->create(['role' => User::ROLE_SALES]);
        $contact = Contact::factory()->create([
            'company_id' => $company->id,
            'owner_id' => $owner->id,
            'first_name' => 'Original',
            'last_name' => 'Person',
            'email' => 'original@example.com',
        ]);

        $this->actingAs($admin)->getJson("/api/v1/contacts/{$contact->id}")
            ->assertOk()
            ->assertJsonPath('data.first_name', 'Original')
            ->assertJsonPath('data.company.id', $company->id)
            ->assertJsonPath('data.owner.id', $owner->id);

        $this->actingAs($admin)->putJson("/api/v1/contacts/{$contact->id}", [
            'company_id' => $newCompany->id,
            'first_name' => 'Updated',
            'last_name' => 'Person',
            'email' => 'updated@example.com',
            'phone' => '+1 555 900 1000',
            'job_title' => 'VP Sales',
            'owner_id' => $admin->id,
        ])
            ->assertOk()
            ->assertJsonPath('data.first_name', 'Updated')
            ->assertJsonPath('data.email', 'updated@example.com')
            ->assertJsonPath('data.company.id', $newCompany->id)
            ->assertJsonPath('data.owner.id', $admin->id);

        $this->actingAs($admin)->deleteJson("/api/v1/contacts/{$contact->id}")
            ->assertNoContent();

        $this->assertDatabaseMissing('contacts', [
            'id' => $contact->id,
        ]);
    }

    public function test_disabled_crm_module_blocks_contact_endpoints(): void
    {
        app(ModuleManager::class)->disable('crm');

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)->getJson('/api/v1/contacts')
            ->assertForbidden()
            ->assertJsonPath('message', 'The [crm] module is disabled.');
    }
}
