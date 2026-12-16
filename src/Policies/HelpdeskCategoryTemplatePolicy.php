<?php

namespace Platform\Helpdesk\Policies;

use Platform\Core\Models\User;
use Platform\Helpdesk\Models\HelpdeskCategoryTemplate;

class HelpdeskCategoryTemplatePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->currentTeam !== null;
    }

    public function create(User $user): bool
    {
        return $user->currentTeam !== null;
    }

    public function view(User $user, HelpdeskCategoryTemplate $template): bool
    {
        return $this->sameTeam($user, $template);
    }

    public function update(User $user, HelpdeskCategoryTemplate $template): bool
    {
        return $this->sameTeam($user, $template);
    }

    public function delete(User $user, HelpdeskCategoryTemplate $template): bool
    {
        return $this->sameTeam($user, $template);
    }

    private function sameTeam(User $user, HelpdeskCategoryTemplate $template): bool
    {
        // Katalog kann team-neutral sein (team_id null = global sichtbar).
        if ($template->team_id === null) {
            return $user->currentTeam !== null;
        }

        return $user->currentTeam && $template->team_id === $user->currentTeam->id;
    }
}
