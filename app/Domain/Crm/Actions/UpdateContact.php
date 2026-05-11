<?php

namespace App\Domain\Crm\Actions;

use App\Models\Contact;

class UpdateContact
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(Contact $contact, array $data): Contact
    {
        $contact->update($data);

        return $contact;
    }
}
