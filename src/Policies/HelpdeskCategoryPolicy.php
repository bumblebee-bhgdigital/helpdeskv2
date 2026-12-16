<?php

namespace Platform\Helpdesk\Policies;

use Platform\Core\Models\User;
use Platform\Helpdesk\Models\HelpdeskCategory;

class HelpdeskCategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->currentTeam !== null;
    }

    public function create(User $user): bool
    {
        return $user->currentTeam !== null;
    }

    public function view(User $user, HelpdeskCategory $category): bool
    {
        return $this->sameTeam($user, $category);
    }

    public function update(User $user, HelpdeskCategory $category): bool
    {
        return $this->sameTeam($user, $category);
    }

    public function delete(User $user, HelpdeskCategory $category): bool
    {
        return $this->sameTeam($user, $category);
    }

    private function sameTeam(User $user, HelpdeskCategory $category): bool
    {
        return $category->team_id
            && $user->currentTeam
            && $category->team_id === $user->currentTeam->id;
    }
}
