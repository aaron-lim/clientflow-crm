<?php

namespace App\Domain\Crm\Validation;

use Illuminate\Database\Query\Builder;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

class CrmRelationRules
{
    public static function contactBelongsToCompany(mixed $companyId): Exists
    {
        return Rule::exists('contacts', 'id')->where(
            fn (Builder $query): Builder => $query->where('company_id', $companyId)
        );
    }

    public static function optionalContactBelongsToCompany(mixed $companyId): Exists
    {
        return Rule::exists('contacts', 'id')->where(function (Builder $query) use ($companyId): void {
            if ($companyId) {
                $query->where('company_id', $companyId);
            }
        });
    }

    public static function optionalDealMatchesSubjects(mixed $companyId, mixed $contactId): Exists
    {
        return Rule::exists('deals', 'id')->where(function (Builder $query) use ($companyId, $contactId): void {
            if ($companyId) {
                $query->where('company_id', $companyId);
            }

            if ($contactId) {
                $query->where('contact_id', $contactId);
            }
        });
    }
}
