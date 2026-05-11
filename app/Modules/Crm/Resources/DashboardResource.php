<?php

namespace App\Modules\Crm\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin array<string, mixed>
 */
class DashboardResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'total_companies' => $this->resource['total_companies'],
            'total_contacts' => $this->resource['total_contacts'],
            'open_deals' => $this->resource['open_deals'],
            'won_deals' => $this->resource['won_deals'],
            'total_open_deal_value' => $this->resource['total_open_deal_value'],
            'overdue_tasks' => $this->resource['overdue_tasks'],
            'recent_activities' => ActivityResource::collection($this->resource['recent_activities'])->resolve($request),
        ];
    }
}
