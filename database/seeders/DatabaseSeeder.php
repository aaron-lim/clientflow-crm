<?php

namespace Database\Seeders;

use App\Models\Activity;
use App\Models\Company;
use App\Models\Contact;
use App\Models\Deal;
use App\Models\InstalledModule;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $users = collect([
            ['name' => 'Admin User', 'email' => 'admin@example.com', 'role' => User::ROLE_ADMIN, 'password' => 'secretPwd123'],
            ['name' => 'Sales User', 'email' => 'sales@example.com', 'role' => User::ROLE_SALES, 'password' => 'password'],
            ['name' => 'Viewer User', 'email' => 'viewer@example.com', 'role' => User::ROLE_VIEWER, 'password' => 'password'],
        ])
            ->mapWithKeys(fn (array $user): array => [
                $user['email'] => User::query()->updateOrCreate(
                    ['email' => $user['email']],
                    [
                        'name' => $user['name'],
                        'password' => Hash::make($user['password']),
                        'role' => $user['role'],
                    ],
                ),
            ]);

        $this->seedModules();
        $companies = $this->seedCompanies($users['sales@example.com']);
        $contacts = $this->seedContacts($companies, $users['sales@example.com']);
        $deals = $this->seedDeals($companies, $contacts, $users['sales@example.com']);
        $this->seedTasks($companies, $contacts, $deals, $users['sales@example.com']);
        $this->seedActivities($companies, $contacts, $deals, $users['sales@example.com']);
    }

    private function seedModules(): void
    {
        collect([
            ['module_key' => 'core', 'enabled' => true],
            ['module_key' => 'crm', 'enabled' => true],
            ['module_key' => 'lead-intake', 'enabled' => true],
            ['module_key' => 'reports', 'enabled' => false],
        ])->each(fn (array $module): InstalledModule => InstalledModule::query()->updateOrCreate(
            ['module_key' => $module['module_key']],
            [
                'enabled' => $module['enabled'],
                'installed_at' => now(),
            ],
        ));
    }

    /**
     * @return array<string, Company>
     */
    private function seedCompanies(User $owner): array
    {
        $companies = [
            ['name' => 'Acme Studio', 'website' => 'https://acme.example', 'industry' => 'Design', 'email' => 'hello@acme.example', 'phone' => '+1 555 0101', 'status' => Company::STATUS_CUSTOMER, 'notes' => 'Existing design client with an active website refresh and a small monthly maintenance retainer.'],
            ['name' => 'Northstar Labs', 'website' => 'https://northstar.example', 'industry' => 'Technology', 'email' => 'ops@northstar.example', 'phone' => '+1 555 0102', 'status' => Company::STATUS_LEAD, 'notes' => 'Product team evaluating analytics and API integration work for the next planning cycle.'],
            ['name' => 'Brightline Health', 'website' => 'https://brightline.example', 'industry' => 'Healthcare', 'email' => 'care@brightline.example', 'phone' => '+1 555 0103', 'status' => Company::STATUS_CUSTOMER, 'notes' => 'Healthcare operations account focused on intake workflows, security reviews, and handoff documentation.'],
            ['name' => 'Meridian Finance', 'website' => 'https://meridian.example', 'industry' => 'Finance', 'email' => 'team@meridian.example', 'phone' => '+1 555 0104', 'status' => Company::STATUS_LEAD, 'notes' => 'Finance prospect comparing compliance workflow options before committing to a scoped CRM build.'],
            ['name' => 'Bluepeak Retail', 'website' => 'https://bluepeak.example', 'industry' => 'Retail', 'email' => 'stores@bluepeak.example', 'phone' => '+1 555 0105', 'status' => Company::STATUS_INACTIVE, 'notes' => 'Retail account paused after discovery; keep warm for a future store operations follow-up.'],
            ['name' => 'Atlas Logistics', 'website' => 'https://atlas.example', 'industry' => 'Logistics', 'email' => 'dispatch@atlas.example', 'phone' => '+1 555 0106', 'status' => Company::STATUS_CUSTOMER, 'notes' => 'Logistics customer planning dispatch visibility improvements and a lightweight customer portal sprint.'],
            ['name' => 'Harbor Foods', 'website' => 'https://harbor.example', 'industry' => 'Food Service', 'email' => 'orders@harbor.example', 'phone' => '+1 555 0107', 'status' => Company::STATUS_LEAD, 'notes' => 'Inbound food-service lead interested in wholesale order tracking and integration readiness.'],
            ['name' => 'Quantum Works', 'website' => 'https://quantum.example', 'industry' => 'Consulting', 'email' => 'partners@quantum.example', 'phone' => '+1 555 0108', 'status' => Company::STATUS_CUSTOMER, 'notes' => 'Consulting client rolling out a compact CRM workflow across partner-led programs.'],
        ];

        return collect($companies)
            ->mapWithKeys(fn (array $company): array => [
                $company['name'] => Company::query()->updateOrCreate(
                    ['name' => $company['name']],
                    [
                        ...$company,
                        'owner_id' => $owner->id,
                        'notes' => $company['notes'],
                    ],
                ),
            ])
            ->all();
    }

    /**
     * @param  array<string, Company>  $companies
     * @return array<string, Contact>
     */
    private function seedContacts(array $companies, User $owner): array
    {
        $contacts = [
            ['company' => 'Acme Studio', 'first_name' => 'Sarah', 'last_name' => 'Lee', 'email' => 'sarah@acme.example', 'phone' => '+1 555 0201', 'job_title' => 'Operations Director'],
            ['company' => 'Acme Studio', 'first_name' => 'Marcus', 'last_name' => 'Chen', 'email' => 'marcus@acme.example', 'phone' => '+1 555 0202', 'job_title' => 'Founder'],
            ['company' => 'Northstar Labs', 'first_name' => 'Priya', 'last_name' => 'Nair', 'email' => 'priya@northstar.example', 'phone' => '+1 555 0203', 'job_title' => 'Product Lead'],
            ['company' => 'Northstar Labs', 'first_name' => 'Evan', 'last_name' => 'Moore', 'email' => 'evan@northstar.example', 'phone' => '+1 555 0204', 'job_title' => 'Engineering Manager'],
            ['company' => 'Brightline Health', 'first_name' => 'Olivia', 'last_name' => 'Park', 'email' => 'olivia@brightline.example', 'phone' => '+1 555 0205', 'job_title' => 'Clinic Administrator'],
            ['company' => 'Brightline Health', 'first_name' => 'Noah', 'last_name' => 'Kim', 'email' => 'noah@brightline.example', 'phone' => '+1 555 0206', 'job_title' => 'IT Manager'],
            ['company' => 'Meridian Finance', 'first_name' => 'Amelia', 'last_name' => 'Grant', 'email' => 'amelia@meridian.example', 'phone' => '+1 555 0207', 'job_title' => 'VP Finance'],
            ['company' => 'Meridian Finance', 'first_name' => 'Julian', 'last_name' => 'Stone', 'email' => 'julian@meridian.example', 'phone' => '+1 555 0208', 'job_title' => 'Compliance Lead'],
            ['company' => 'Bluepeak Retail', 'first_name' => 'Maya', 'last_name' => 'Rivera', 'email' => 'maya@bluepeak.example', 'phone' => '+1 555 0209', 'job_title' => 'Retail Director'],
            ['company' => 'Atlas Logistics', 'first_name' => 'Daniel', 'last_name' => 'Reed', 'email' => 'daniel@atlas.example', 'phone' => '+1 555 0210', 'job_title' => 'Logistics Manager'],
            ['company' => 'Atlas Logistics', 'first_name' => 'Grace', 'last_name' => 'Lin', 'email' => 'grace@atlas.example', 'phone' => '+1 555 0211', 'job_title' => 'Customer Success Lead'],
            ['company' => 'Harbor Foods', 'first_name' => 'Leo', 'last_name' => 'Martinez', 'email' => 'leo@harbor.example', 'phone' => '+1 555 0212', 'job_title' => 'General Manager'],
            ['company' => 'Harbor Foods', 'first_name' => 'Emma', 'last_name' => 'Wilson', 'email' => 'emma@harbor.example', 'phone' => '+1 555 0213', 'job_title' => 'Procurement Lead'],
            ['company' => 'Quantum Works', 'first_name' => 'Iris', 'last_name' => 'Wong', 'email' => 'iris@quantum.example', 'phone' => '+1 555 0214', 'job_title' => 'Managing Partner'],
            ['company' => 'Quantum Works', 'first_name' => 'Theo', 'last_name' => 'Bennett', 'email' => 'theo@quantum.example', 'phone' => '+1 555 0215', 'job_title' => 'Program Director'],
        ];

        return collect($contacts)
            ->mapWithKeys(fn (array $contact): array => [
                $contact['email'] => Contact::query()->updateOrCreate(
                    ['email' => $contact['email']],
                    [
                        'company_id' => $companies[$contact['company']]->id,
                        'first_name' => $contact['first_name'],
                        'last_name' => $contact['last_name'],
                        'phone' => $contact['phone'],
                        'job_title' => $contact['job_title'],
                        'owner_id' => $owner->id,
                    ],
                ),
            ])
            ->all();
    }

    /**
     * @param  array<string, Company>  $companies
     * @param  array<string, Contact>  $contacts
     * @return array<string, Deal>
     */
    private function seedDeals(array $companies, array $contacts, User $owner): array
    {
        $deals = [
            ['company' => 'Acme Studio', 'contact' => 'sarah@acme.example', 'title' => 'Website redesign', 'value' => 2500, 'stage' => Deal::STAGE_PROPOSAL_SENT, 'days' => 18],
            ['company' => 'Acme Studio', 'contact' => 'marcus@acme.example', 'title' => 'Maintenance retainer', 'value' => 12000, 'stage' => Deal::STAGE_WON, 'days' => -5],
            ['company' => 'Northstar Labs', 'contact' => 'priya@northstar.example', 'title' => 'Product analytics dashboard', 'value' => 18000, 'stage' => Deal::STAGE_NEGOTIATION, 'days' => 32],
            ['company' => 'Northstar Labs', 'contact' => 'evan@northstar.example', 'title' => 'API integration audit', 'value' => 6500, 'stage' => Deal::STAGE_CONTACTED, 'days' => 12],
            ['company' => 'Brightline Health', 'contact' => 'olivia@brightline.example', 'title' => 'Patient intake portal', 'value' => 22000, 'stage' => Deal::STAGE_WON, 'days' => -12],
            ['company' => 'Brightline Health', 'contact' => 'noah@brightline.example', 'title' => 'Security review', 'value' => 4800, 'stage' => Deal::STAGE_NEW_LEAD, 'days' => 24],
            ['company' => 'Meridian Finance', 'contact' => 'amelia@meridian.example', 'title' => 'Compliance workflow CRM', 'value' => 31000, 'stage' => Deal::STAGE_PROPOSAL_SENT, 'days' => 40],
            ['company' => 'Meridian Finance', 'contact' => 'julian@meridian.example', 'title' => 'Legacy data migration', 'value' => 9000, 'stage' => Deal::STAGE_LOST, 'days' => -20],
            ['company' => 'Atlas Logistics', 'contact' => 'daniel@atlas.example', 'title' => 'Dispatch operations board', 'value' => 14500, 'stage' => Deal::STAGE_NEGOTIATION, 'days' => 21],
            ['company' => 'Atlas Logistics', 'contact' => 'grace@atlas.example', 'title' => 'Customer portal sprint', 'value' => 7600, 'stage' => Deal::STAGE_CONTACTED, 'days' => 16],
            ['company' => 'Harbor Foods', 'contact' => 'leo@harbor.example', 'title' => 'Wholesale order tracker', 'value' => 11800, 'stage' => Deal::STAGE_NEW_LEAD, 'days' => 28],
            ['company' => 'Quantum Works', 'contact' => 'iris@quantum.example', 'title' => 'Consulting CRM rollout', 'value' => 27000, 'stage' => Deal::STAGE_WON, 'days' => -2],
        ];

        return collect($deals)
            ->mapWithKeys(fn (array $deal): array => [
                $deal['title'] => Deal::query()->updateOrCreate(
                    ['title' => $deal['title']],
                    [
                        'company_id' => $companies[$deal['company']]->id,
                        'contact_id' => $contacts[$deal['contact']]->id,
                        'value' => $deal['value'],
                        'stage' => $deal['stage'],
                        'expected_close_date' => now()->addDays($deal['days'])->toDateString(),
                        'owner_id' => $owner->id,
                        'notes' => "Demo opportunity for {$deal['company']}.",
                    ],
                ),
            ])
            ->all();
    }

    /**
     * @param  array<string, Company>  $companies
     * @param  array<string, Contact>  $contacts
     * @param  array<string, Deal>  $deals
     */
    private function seedTasks(array $companies, array $contacts, array $deals, User $owner): void
    {
        $tasks = [
            ['title' => 'Send revised Acme proposal', 'company' => 'Acme Studio', 'contact' => 'sarah@acme.example', 'deal' => 'Website redesign', 'priority' => Task::PRIORITY_HIGH, 'status' => Task::STATUS_PENDING, 'days' => -2],
            ['title' => 'Schedule Acme retainer kickoff', 'company' => 'Acme Studio', 'contact' => 'marcus@acme.example', 'deal' => 'Maintenance retainer', 'priority' => Task::PRIORITY_MEDIUM, 'status' => Task::STATUS_COMPLETED, 'days' => -4],
            ['title' => 'Draft Northstar dashboard scope', 'company' => 'Northstar Labs', 'contact' => 'priya@northstar.example', 'deal' => 'Product analytics dashboard', 'priority' => Task::PRIORITY_HIGH, 'status' => Task::STATUS_PENDING, 'days' => 3],
            ['title' => 'Book Northstar API review', 'company' => 'Northstar Labs', 'contact' => 'evan@northstar.example', 'deal' => 'API integration audit', 'priority' => Task::PRIORITY_MEDIUM, 'status' => Task::STATUS_PENDING, 'days' => 5],
            ['title' => 'Prepare Brightline portal handoff', 'company' => 'Brightline Health', 'contact' => 'olivia@brightline.example', 'deal' => 'Patient intake portal', 'priority' => Task::PRIORITY_MEDIUM, 'status' => Task::STATUS_COMPLETED, 'days' => -8],
            ['title' => 'Collect Brightline security documents', 'company' => 'Brightline Health', 'contact' => 'noah@brightline.example', 'deal' => 'Security review', 'priority' => Task::PRIORITY_HIGH, 'status' => Task::STATUS_PENDING, 'days' => -1],
            ['title' => 'Review Meridian compliance requirements', 'company' => 'Meridian Finance', 'contact' => 'amelia@meridian.example', 'deal' => 'Compliance workflow CRM', 'priority' => Task::PRIORITY_HIGH, 'status' => Task::STATUS_PENDING, 'days' => 7],
            ['title' => 'Archive Meridian migration notes', 'company' => 'Meridian Finance', 'contact' => 'julian@meridian.example', 'deal' => 'Legacy data migration', 'priority' => Task::PRIORITY_LOW, 'status' => Task::STATUS_COMPLETED, 'days' => -15],
            ['title' => 'Reconnect with Bluepeak retail team', 'company' => 'Bluepeak Retail', 'contact' => 'maya@bluepeak.example', 'deal' => null, 'priority' => Task::PRIORITY_LOW, 'status' => Task::STATUS_PENDING, 'days' => 14],
            ['title' => 'Map Atlas dispatch workflow', 'company' => 'Atlas Logistics', 'contact' => 'daniel@atlas.example', 'deal' => 'Dispatch operations board', 'priority' => Task::PRIORITY_MEDIUM, 'status' => Task::STATUS_PENDING, 'days' => 4],
            ['title' => 'Send Atlas customer portal estimate', 'company' => 'Atlas Logistics', 'contact' => 'grace@atlas.example', 'deal' => 'Customer portal sprint', 'priority' => Task::PRIORITY_MEDIUM, 'status' => Task::STATUS_PENDING, 'days' => 9],
            ['title' => 'Qualify Harbor order tracker lead', 'company' => 'Harbor Foods', 'contact' => 'leo@harbor.example', 'deal' => 'Wholesale order tracker', 'priority' => Task::PRIORITY_MEDIUM, 'status' => Task::STATUS_PENDING, 'days' => 2],
            ['title' => 'Send Harbor integration checklist', 'company' => 'Harbor Foods', 'contact' => 'emma@harbor.example', 'deal' => null, 'priority' => Task::PRIORITY_LOW, 'status' => Task::STATUS_PENDING, 'days' => 12],
            ['title' => 'Finalize Quantum rollout retro', 'company' => 'Quantum Works', 'contact' => 'iris@quantum.example', 'deal' => 'Consulting CRM rollout', 'priority' => Task::PRIORITY_LOW, 'status' => Task::STATUS_COMPLETED, 'days' => -1],
            ['title' => 'Book Quantum program review', 'company' => 'Quantum Works', 'contact' => 'theo@quantum.example', 'deal' => null, 'priority' => Task::PRIORITY_MEDIUM, 'status' => Task::STATUS_PENDING, 'days' => 10],
            ['title' => 'Update CRM pipeline notes', 'company' => 'Acme Studio', 'contact' => 'sarah@acme.example', 'deal' => 'Website redesign', 'priority' => Task::PRIORITY_LOW, 'status' => Task::STATUS_COMPLETED, 'days' => -3],
            ['title' => 'Prepare weekly deal review', 'company' => 'Northstar Labs', 'contact' => 'priya@northstar.example', 'deal' => 'Product analytics dashboard', 'priority' => Task::PRIORITY_MEDIUM, 'status' => Task::STATUS_PENDING, 'days' => 1],
            ['title' => 'Confirm finance stakeholder list', 'company' => 'Meridian Finance', 'contact' => 'amelia@meridian.example', 'deal' => 'Compliance workflow CRM', 'priority' => Task::PRIORITY_HIGH, 'status' => Task::STATUS_PENDING, 'days' => 6],
            ['title' => 'Clean up stale retail assumptions', 'company' => 'Bluepeak Retail', 'contact' => 'maya@bluepeak.example', 'deal' => null, 'priority' => Task::PRIORITY_LOW, 'status' => Task::STATUS_COMPLETED, 'days' => -6],
            ['title' => 'Review imported lead routing', 'company' => 'Harbor Foods', 'contact' => 'emma@harbor.example', 'deal' => null, 'priority' => Task::PRIORITY_MEDIUM, 'status' => Task::STATUS_PENDING, 'days' => -1],
        ];

        collect($tasks)->each(fn (array $task): Task => Task::query()->updateOrCreate(
            ['title' => $task['title']],
            [
                'company_id' => $companies[$task['company']]->id,
                'contact_id' => $contacts[$task['contact']]->id,
                'deal_id' => $task['deal'] ? $deals[$task['deal']]->id : null,
                'assigned_to' => $owner->id,
                'description' => "Demo task for {$task['company']}.",
                'due_date' => now()->addDays($task['days'])->toDateString(),
                'priority' => $task['priority'],
                'status' => $task['status'],
                'completed_at' => $task['status'] === Task::STATUS_COMPLETED ? now()->subDay() : null,
            ],
        ));
    }

    /**
     * @param  array<string, Company>  $companies
     * @param  array<string, Contact>  $contacts
     * @param  array<string, Deal>  $deals
     */
    private function seedActivities(array $companies, array $contacts, array $deals, User $user): void
    {
        $activities = [
            ['subject' => $companies['Acme Studio'], 'action' => Activity::ACTION_COMPANY_CREATED, 'description' => 'Company Acme Studio was created.', 'metadata' => ['status' => Company::STATUS_CUSTOMER], 'minutes' => 12],
            ['subject' => $contacts['sarah@acme.example'], 'action' => Activity::ACTION_CONTACT_CREATED, 'description' => 'Contact Sarah Lee was created.', 'metadata' => ['company_id' => $companies['Acme Studio']->id], 'minutes' => 18],
            ['subject' => $deals['Website redesign'], 'action' => Activity::ACTION_DEAL_CREATED, 'description' => 'Deal Website redesign was created.', 'metadata' => ['stage' => Deal::STAGE_PROPOSAL_SENT], 'minutes' => 24],
            ['subject' => $deals['Maintenance retainer'], 'action' => Activity::ACTION_DEAL_STAGE_CHANGED, 'description' => 'Deal Maintenance retainer moved from negotiation to won.', 'metadata' => ['from_stage' => Deal::STAGE_NEGOTIATION, 'to_stage' => Deal::STAGE_WON], 'minutes' => 36],
            ['subject' => $contacts['priya@northstar.example'], 'action' => Activity::ACTION_CONTACT_CREATED, 'description' => 'Contact Priya Nair was created.', 'metadata' => ['company_id' => $companies['Northstar Labs']->id], 'minutes' => 48],
            ['subject' => $deals['Product analytics dashboard'], 'action' => Activity::ACTION_DEAL_STAGE_CHANGED, 'description' => 'Deal Product analytics dashboard moved from proposal_sent to negotiation.', 'metadata' => ['from_stage' => Deal::STAGE_PROPOSAL_SENT, 'to_stage' => Deal::STAGE_NEGOTIATION], 'minutes' => 60],
            ['subject' => $deals['Patient intake portal'], 'action' => Activity::ACTION_DEAL_STAGE_CHANGED, 'description' => 'Deal Patient intake portal moved from negotiation to won.', 'metadata' => ['from_stage' => Deal::STAGE_NEGOTIATION, 'to_stage' => Deal::STAGE_WON], 'minutes' => 72],
            ['subject' => $deals['Dispatch operations board'], 'action' => Activity::ACTION_DEAL_CREATED, 'description' => 'Deal Dispatch operations board was created.', 'metadata' => ['stage' => Deal::STAGE_NEGOTIATION], 'minutes' => 84],
            ['subject' => $contacts['leo@harbor.example'], 'action' => Activity::ACTION_LEAD_IMPORTED, 'description' => 'Lead imported for Harbor Foods.', 'metadata' => ['source' => 'website_form', 'company_id' => $companies['Harbor Foods']->id, 'contact_id' => $contacts['leo@harbor.example']->id], 'minutes' => 96],
            ['subject' => $deals['Consulting CRM rollout'], 'action' => Activity::ACTION_DEAL_STAGE_CHANGED, 'description' => 'Deal Consulting CRM rollout moved from negotiation to won.', 'metadata' => ['from_stage' => Deal::STAGE_NEGOTIATION, 'to_stage' => Deal::STAGE_WON], 'minutes' => 108],
        ];

        collect($activities)->each(function (array $activity) use ($user): Activity {
            /** @var Company|Contact|Deal $subject */
            $subject = $activity['subject'];

            return Activity::query()->updateOrCreate(
                [
                    'subject_type' => $subject::class,
                    'subject_id' => $subject->id,
                    'action' => $activity['action'],
                    'description' => $activity['description'],
                ],
                [
                    'user_id' => $activity['action'] === Activity::ACTION_LEAD_IMPORTED ? null : $user->id,
                    'metadata' => $activity['metadata'],
                    'created_at' => now()->subMinutes($activity['minutes']),
                    'updated_at' => now()->subMinutes($activity['minutes']),
                ],
            );
        });
    }
}
