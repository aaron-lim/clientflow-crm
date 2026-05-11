<?php

namespace App\Domain\Crm\Actions;

use App\Domain\Crm\Events\ContactCreated;
use App\Models\Contact;
use App\Models\User;

class CreateContact
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(array $data, User $owner): Contact
    {
        $data['owner_id'] ??= $owner->id;

        $contact = Contact::query()->create($data);

        event(new ContactCreated($contact, $owner));

        return $contact;
    }
}
