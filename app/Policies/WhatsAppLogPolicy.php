<?php

namespace App\Policies;

use App\Models\User;
use App\Models\WhatsAppLog;

class WhatsAppLogPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, WhatsAppLog $whatsAppLog): bool
    {
        return true;
    }

    public function retry(User $user, WhatsAppLog $whatsAppLog): bool
    {
        return $user->isNutritionist() && $whatsAppLog->status === 'failed';
    }
}
