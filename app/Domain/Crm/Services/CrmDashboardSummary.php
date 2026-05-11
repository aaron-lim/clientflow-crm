<?php

namespace App\Domain\Crm\Services;

use App\Models\Activity;
use App\Models\Company;
use App\Models\Contact;
use App\Models\Deal;
use App\Models\Task;
use Illuminate\Database\Eloquent\Collection;

class CrmDashboardSummary
{
    /**
     * @return array<string, mixed>
     */
    public function get(): array
    {
        $openStages = array_diff(Deal::stages(), [Deal::STAGE_WON, Deal::STAGE_LOST]);

        return [
            'total_companies' => Company::query()->count(),
            'total_contacts' => Contact::query()->count(),
            'open_deals' => Deal::query()->whereIn('stage', $openStages)->count(),
            'won_deals' => Deal::query()->where('stage', Deal::STAGE_WON)->count(),
            'total_open_deal_value' => $this->money(
                Deal::query()->whereIn('stage', $openStages)->sum('value')
            ),
            'overdue_tasks' => Task::query()
                ->where('status', Task::STATUS_PENDING)
                ->whereDate('due_date', '<', now()->toDateString())
                ->count(),
            'recent_activities' => $this->recentActivities(),
        ];
    }

    /**
     * @return Collection<int, Activity>
     */
    private function recentActivities(): Collection
    {
        return Activity::query()
            ->with(['user', 'subject'])
            ->latest()
            ->limit(5)
            ->get();
    }

    private function money(mixed $value): string
    {
        return number_format((float) $value, 2, '.', '');
    }
}
