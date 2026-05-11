<?php

namespace Tests\Feature\Crm;

use App\Models\Company;
use App\Models\User;
use App\Support\Modules\ModuleManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanyApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_sales_user_can_create_a_company(): void
    {
        $sales = User::factory()->create(['role' => User::ROLE_SALES]);

        $response = $this->actingAs($sales)->postJson('/api/v1/companies', [
            'name' => 'Acme Studio',
            'website' => 'https://acme.example',
            'industry' => 'Design',
            'email' => 'hello@acme.example',
            'phone' => '+1 555 100 2000',
            'status' => 'lead',
            'notes' => 'Interested in a redesign project.',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.name', 'Acme Studio')
            ->assertJsonPath('data.status', 'lead')
            ->assertJsonPath('data.owner.id', $sales->id);

        $this->assertDatabaseHas('companies', [
            'name' => 'Acme Studio',
            'owner_id' => $sales->id,
            'status' => 'lead',
        ]);
    }

    public function test_viewer_cannot_create_update_or_delete_companies(): void
    {
        $viewer = User::factory()->create(['role' => User::ROLE_VIEWER]);
        $company = Company::factory()->create();

        $this->actingAs($viewer)->postJson('/api/v1/companies', [
            'name' => 'Blocked Company',
            'status' => 'lead',
        ])->assertForbidden();

        $this->actingAs($viewer)->putJson("/api/v1/companies/{$company->id}", [
            'name' => 'Blocked Update',
            'status' => 'customer',
        ])->assertForbidden();

        $this->actingAs($viewer)->deleteJson("/api/v1/companies/{$company->id}")
            ->assertForbidden();

        $this->assertDatabaseMissing('companies', [
            'name' => 'Blocked Company',
        ]);
        $this->assertDatabaseHas('companies', [
            'id' => $company->id,
            'name' => $company->name,
        ]);
    }

    public function test_company_creation_validates_required_fields(): void
    {
        $sales = User::factory()->create(['role' => User::ROLE_SALES]);

        $this->actingAs($sales)->postJson('/api/v1/companies', [
            'name' => '',
            'email' => 'not-an-email',
            'status' => 'prospect',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'status']);
    }

    public function test_viewer_can_list_search_filter_and_paginate_companies(): void
    {
        Company::factory()->create([
            'name' => 'Acme Studio',
            'email' => 'hello@acme.example',
            'status' => 'lead',
        ]);
        Company::factory()->create([
            'name' => 'Acme Holdings',
            'email' => 'ops@acme.example',
            'status' => 'customer',
        ]);
        Company::factory()->create([
            'name' => 'Beta Labs',
            'email' => 'hello@beta.example',
            'status' => 'lead',
        ]);

        $viewer = User::factory()->create(['role' => User::ROLE_VIEWER]);

        $response = $this->actingAs($viewer)->getJson('/api/v1/companies?search=acme&status=lead&per_page=1');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Acme Studio')
            ->assertJsonPath('data.0.status', 'lead')
            ->assertJsonPath('meta.per_page', 1)
            ->assertJsonPath('meta.total', 1);
    }

    public function test_admin_can_show_update_and_delete_a_company(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $owner = User::factory()->create(['role' => User::ROLE_SALES]);
        $company = Company::factory()->create([
            'owner_id' => $owner->id,
            'name' => 'Original Company',
            'status' => 'lead',
        ]);

        $this->actingAs($admin)->getJson("/api/v1/companies/{$company->id}")
            ->assertOk()
            ->assertJsonPath('data.name', 'Original Company')
            ->assertJsonPath('data.owner.id', $owner->id);

        $this->actingAs($admin)->putJson("/api/v1/companies/{$company->id}", [
            'name' => 'Updated Company',
            'website' => 'https://updated.example',
            'industry' => 'Consulting',
            'email' => 'team@updated.example',
            'phone' => '+1 555 999 0000',
            'status' => 'customer',
            'owner_id' => $admin->id,
            'notes' => 'Now an active customer.',
        ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Updated Company')
            ->assertJsonPath('data.status', 'customer')
            ->assertJsonPath('data.owner.id', $admin->id);

        $this->actingAs($admin)->deleteJson("/api/v1/companies/{$company->id}")
            ->assertNoContent();

        $this->assertDatabaseMissing('companies', [
            'id' => $company->id,
        ]);
    }

    public function test_disabled_crm_module_blocks_company_endpoints(): void
    {
        app(ModuleManager::class)->disable('crm');

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)->getJson('/api/v1/companies')
            ->assertForbidden()
            ->assertJsonPath('message', 'The [crm] module is disabled.');
    }
}
