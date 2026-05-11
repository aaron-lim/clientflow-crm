<?php

namespace App\Domain\Crm\Actions;

use App\Models\Deal;

class UpdateDeal
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(Deal $deal, array $data): Deal
    {
        $deal->update($data);

        return $deal;
    }
}
