<?php

namespace App\Policies;

use App\Models\AnthropometryLog;
use App\Models\Patient;
use App\Models\User;

class PatientPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Patient $patient): bool
    {
        return true;
    }

    /**
     * Solo nutriólogos y administradores crean o editan fichas clínicas.
     */
    public function create(User $user): bool
    {
        return $user->isNutritionist();
    }

    public function update(User $user, Patient $patient): bool
    {
        return $user->isNutritionist();
    }

    public function delete(User $user, Patient $patient): bool
    {
        return $user->isNutritionist();
    }

    /**
     * El asistente puede registrar mediciones de seguimiento.
     */
    public function recordAnthropometry(User $user, Patient $patient): bool
    {
        return true;
    }

    public function deleteAnthropometry(User $user, Patient $patient, AnthropometryLog $log): bool
    {
        return $user->isNutritionist() || $log->user_id === $user->id;
    }
}
