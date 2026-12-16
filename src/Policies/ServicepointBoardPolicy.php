<?php

namespace Platform\Servicepoint\Policies;

use Platform\Core\Models\User;
use Platform\Servicepoint\Models\ServicepointBoard;

class ServicepointBoardPolicy
{
    /**
     * Darf der User Boards listen?
     */
    public function viewAny(User $user): bool
    {
        return $user->currentTeam !== null;
    }

    /**
     * Darf der User ein Board erstellen?
     */
    public function create(User $user): bool
    {
        return $user->currentTeam !== null;
    }

    /**
     * Darf der User dieses Servicepoint Board sehen?
     */
    public function view(User $user, ServicepointBoard $board): bool
    {
        // Persönliches Board (Owner)
        if ($board->user_id === $user->id) {
            return true;
        }

        // Team-Board: User ist im aktuellen Team
        if (
            $board->team_id &&
            $user->currentTeam &&
            $board->team_id === $user->currentTeam->id
        ) {
            return true;
        }

        // Kein Zugriff
        return false;
    }

    /**
     * Darf der User dieses Servicepoint Board bearbeiten?
     */
    public function update(User $user, ServicepointBoard $board): bool
    {
        // Persönliches Board (Owner)
        if ($board->user_id === $user->id) {
            return true;
        }

        // Team-Board: User ist im aktuellen Team
        if (
            $board->team_id &&
            $user->currentTeam &&
            $board->team_id === $user->currentTeam->id
        ) {
            return true;
        }

        // Kein Zugriff
        return false;
    }

    /**
     * Darf der User dieses Servicepoint Board löschen?
     */
    public function delete(User $user, ServicepointBoard $board): bool
    {
        // Nur der Ersteller darf löschen!
        return $board->user_id === $user->id;
    }

    // Weitere Methoden nach Bedarf (create, assign, invite, ...)
}
