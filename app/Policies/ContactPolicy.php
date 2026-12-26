<?php

namespace App\Policies;

use App\Models\Contact;
use App\Models\User;

class ContactPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Contact $contact): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Contact $contact): bool
    {
        return true;
    }

    public function delete(User $user, Contact $contact): bool
    {
        return $user->isNutritionist();
    }

    /**
     * Convertir un prospecto en paciente crea una ficha clínica.
     */
    public function convert(User $user, Contact $contact): bool
    {
        return $user->isNutritionist() && $contact->canConvertToPatient();
    }
}
