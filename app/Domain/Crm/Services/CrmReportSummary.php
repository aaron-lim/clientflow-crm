<?php

namespace App\Domain\Crm\Services;

use App\Models\Deal;
use App\Models\Task;

class CrmReportSummary
{
    /**
     * @return array<string, mixed>
     */
    public function get(): array
    {
        $stageRows = Deal::query()
            ->selectRaw('stage, count(*) as deal_count, coalesce(sum(value), 0) as total_value')
            ->groupBy('stage')
            ->get()
            ->keyBy('stage');

        $dealsByStage = collect(Deal::stages())->map(function (string $stage) use ($stageRows): array {
            $row = $stageRows->get($stage);

            return [
                'stage' => $stage,
                'label' => $this->label($stage),
                'count' => (int) ($row?->deal_count ?? 0),
                'value' => $this->money($row?->total_value ?? 0),
            ];
        })->values()->all();

        $openStages = array_diff(Deal::stages(), [Deal::STAGE_WON, Deal::STAGE_LOST]);

        return [
            'deals_by_stage' => $dealsByStage,
            'total_open_deal_value' => $this->money(
                Deal::query()->whereIn('stage', $openStages)->sum('value')
            ),
            'total_won_deal_value' => $this->money(
                Deal::query()->where('stage', Deal::STAGE_WON)->sum('value')
            ),
            'completed_tasks' => Task::query()->where('status', Task::STATUS_COMPLETED)->count(),
            'overdue_tasks' => Task::query()
                ->where('status', Task::STATUS_PENDING)
                ->whereDate('due_date', '<', now()->toDateString())
                ->count(),
        ];
    }

    private function label(string $value): string
    {
        return str($value)->replace('_', ' ')->title()->toString();
    }

    private function money(mixed $value): string
    {
        return number_format((float) $value, 2, '.', '');
    }
}
