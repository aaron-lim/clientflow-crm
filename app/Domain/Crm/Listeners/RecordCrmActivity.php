<?php

namespace App\Domain\Crm\Listeners;

use App\Domain\Crm\Events\CompanyCreated;
use App\Domain\Crm\Events\ContactCreated;
use App\Domain\Crm\Events\DealCreated;
use App\Domain\Crm\Events\DealStageChanged;
use App\Domain\Crm\Events\LeadImported;
use App\Domain\Crm\Events\TaskCompleted;
use App\Domain\Crm\Services\ActivityLogger;
use App\Models\Activity;

class RecordCrmActivity
{
    public function __construct(private readonly ActivityLogger $activities) {}

    public function handle(
        CompanyCreated|ContactCreated|DealCreated|DealStageChanged|TaskCompleted|LeadImported $event
    ): void {
        if ($event instanceof CompanyCreated) {
            $this->activities->record(
                $event->user,
                $event->company,
                Activity::ACTION_COMPANY_CREATED,
                "Company {$event->company->name} was created.",
                ['status' => $event->company->status],
            );

            return;
        }

        if ($event instanceof ContactCreated) {
            $contactName = trim("{$event->contact->first_name} {$event->contact->last_name}");

            $this->activities->record(
                $event->user,
                $event->contact,
                Activity::ACTION_CONTACT_CREATED,
                "Contact {$contactName} was created.",
                ['company_id' => $event->contact->company_id],
            );

            return;
        }

        if ($event instanceof DealCreated) {
            $this->activities->record(
                $event->user,
                $event->deal,
                Activity::ACTION_DEAL_CREATED,
                "Deal {$event->deal->title} was created.",
                [
                    'company_id' => $event->deal->company_id,
                    'stage' => $event->deal->stage,
                    'value' => $event->deal->value,
                ],
            );

            return;
        }

        if ($event instanceof DealStageChanged) {
            $this->activities->record(
                $event->user,
                $event->deal,
                Activity::ACTION_DEAL_STAGE_CHANGED,
                "Deal {$event->deal->title} moved from {$event->fromStage} to {$event->toStage}.",
                [
                    'from_stage' => $event->fromStage,
                    'to_stage' => $event->toStage,
                ],
            );

            return;
        }

        if ($event instanceof TaskCompleted) {
            $this->activities->record(
                $event->user,
                $event->task,
                Activity::ACTION_TASK_COMPLETED,
                "Task {$event->task->title} was completed.",
                [
                    'completed_at' => $event->task->completed_at?->toISOString(),
                ],
            );

            return;
        }

        $this->activities->record(
            $event->user,
            $event->deal,
            Activity::ACTION_LEAD_IMPORTED,
            "Lead imported for {$event->company->name}.",
            [
                ...$event->metadata,
                'company_id' => $event->company->id,
                'contact_id' => $event->contact->id,
                'deal_id' => $event->deal->id,
            ],
        );
    }
}
