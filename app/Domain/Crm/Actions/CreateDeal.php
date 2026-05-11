<?php

namespace App\Domain\Crm\Actions;

use App\Domain\Crm\Events\DealCreated;
use App\Models\Deal;
use App\Models\User;

class CreateDeal
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(array $data, User $owner): Deal
    {
        $data['owner_id'] ??= $owner->id;

        $deal = Deal::query()->create($data);

        event(new DealCreated($deal, $owner));

        return $deal;
    }
}
