<?php

namespace App\Providers;

use App\Domain\Crm\Events\CompanyCreated;
use App\Domain\Crm\Events\ContactCreated;
use App\Domain\Crm\Events\DealCreated;
use App\Domain\Crm\Events\DealStageChanged;
use App\Domain\Crm\Events\LeadImported;
use App\Domain\Crm\Events\TaskCompleted;
use App\Domain\Crm\Listeners\RecordCrmActivity;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Event::listen(CompanyCreated::class, RecordCrmActivity::class);
        Event::listen(ContactCreated::class, RecordCrmActivity::class);
        Event::listen(DealCreated::class, RecordCrmActivity::class);
        Event::listen(DealStageChanged::class, RecordCrmActivity::class);
        Event::listen(TaskCompleted::class, RecordCrmActivity::class);
        Event::listen(LeadImported::class, RecordCrmActivity::class);
    }
}
