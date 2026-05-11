<?php

namespace App\Domain\Crm\Actions;

use App\Domain\Crm\Events\DealStageChanged;
use App\Models\Deal;
use App\Models\User;

class UpdateDealStage
{
    public function handle(Deal $deal, string $stage, ?User $user = null): Deal
    {
        $previousStage = $deal->stage;

        $deal->update(['stage' => $stage]);

        if ($previousStage !== $stage) {
            event(new DealStageChanged($deal, $user, $previousStage, $stage));
        }

        return $deal;
    }
}
