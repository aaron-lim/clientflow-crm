<?php

namespace Tests\Feature\Auth;

use App\Models\Company;
use App\Models\Contact;
use App\Models\Deal;
use App\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProtectedApiAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_protected_crm_and_reports_endpoints(): void
    {
        $company = Company::factory()->create();
        $contact = Contact::factory()->create(['company_id' => $company->id]);
        $deal = Deal::factory()->create([
            'company_id' => $company->id,
            'contact_id' => $contact->id,
        ]);
        $task = Task::factory()->create([
            'company_id' => $company->id,
            'contact_id' => $contact->id,
            'deal_id' => $deal->id,
        ]);

        $protectedRequests = [
            ['getJson', '/api/v1/dashboard'],
            ['getJson', '/api/v1/activities'],
            ['getJson', '/api/v1/companies'],
            ['postJson', '/api/v1/companies', ['name' => 'Guest Company']],
            ['getJson', "/api/v1/companies/{$company->id}"],
            ['putJson', "/api/v1/companies/{$company->id}", ['name' => 'Guest Update']],
            ['deleteJson', "/api/v1/companies/{$company->id}"],
            ['getJson', '/api/v1/contacts'],
            ['postJson', '/api/v1/contacts', ['company_id' => $company->id]],
            ['getJson', "/api/v1/contacts/{$contact->id}"],
            ['putJson', "/api/v1/contacts/{$contact->id}", ['company_id' => $company->id]],
            ['deleteJson', "/api/v1/contacts/{$contact->id}"],
            ['getJson', '/api/v1/deals'],
            ['postJson', '/api/v1/deals', ['company_id' => $company->id]],
            ['getJson', "/api/v1/deals/{$deal->id}"],
            ['putJson', "/api/v1/deals/{$deal->id}", ['company_id' => $company->id]],
            ['patchJson', "/api/v1/deals/{$deal->id}/stage", ['stage' => Deal::STAGE_WON]],
            ['deleteJson', "/api/v1/deals/{$deal->id}"],
            ['getJson', '/api/v1/tasks'],
            ['postJson', '/api/v1/tasks', ['title' => 'Guest Task']],
            ['getJson', "/api/v1/tasks/{$task->id}"],
            ['putJson', "/api/v1/tasks/{$task->id}", ['title' => 'Guest Update']],
            ['patchJson', "/api/v1/tasks/{$task->id}/complete"],
            ['deleteJson', "/api/v1/tasks/{$task->id}"],
            ['getJson', '/api/v1/reports/summary'],
        ];

        foreach ($protectedRequests as $request) {
            [$method, $uri] = $request;

            $this->{$method}($uri, $request[2] ?? [])->assertUnauthorized();
        }
    }
}
