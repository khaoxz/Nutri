<?php

namespace App\Policies;

use App\Models\MealPlan;
use App\Models\User;

class MealPlanPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * El asistente tiene vista limitada de los planes (solo consulta).
     */
    public function view(User $user, MealPlan $mealPlan): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->isNutritionist();
    }

    public function update(User $user, MealPlan $mealPlan): bool
    {
        return $user->isNutritionist();
    }

    public function delete(User $user, MealPlan $mealPlan): bool
    {
        return $user->isNutritionist();
    }

    public function generatePdf(User $user, MealPlan $mealPlan): bool
    {
        return $user->isNutritionist();
    }

    public function sendWhatsApp(User $user, MealPlan $mealPlan): bool
    {
        return $user->isNutritionist();
    }
}
