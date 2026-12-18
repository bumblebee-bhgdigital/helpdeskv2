<?php

namespace Platform\Servicepoint\Livewire;

use Livewire\Attributes\On;
use Livewire\Component;
use Platform\Servicepoint\Models\ServicepointBoard;

/**
 * Servicepoint-Sidebar: Allgemein-Menü, „Board anlegen“ und die Boards des Teams.
 */
class Sidebar extends Component
{
    /** Name der Route, auf der die Seite geöffnet wurde (für die Markierung). */
    public ?string $activeRoute = null;

    /** Geöffnetes Board, falls die Seite ein Board ist. */
    public ?int $activeBoard = null;

    public function mount(): void
    {
        $route = request()->route();
        $this->activeRoute = $route?->getName();
        $board = $route?->parameter('board');
        $this->activeBoard = $board instanceof ServicepointBoard ? $board->id : (is_numeric($board) ? (int) $board : null);
    }

    #[On('servicepoint-boards-changed')]
    public function refreshBoards(): void
    {
        // Neu rendern, damit Namen und Liste aktuell sind.
    }

    public function createBoard()
    {
        $user = auth()->user();
        abort_unless($user?->currentTeam, 403);

        $board = ServicepointBoard::create([
            'name' => 'Neues Servicepoint-Board',
            'user_id' => $user->id,
            'team_id' => $user->currentTeam->id,
            'order' => (int) ServicepointBoard::forTeamOf($user)->max('order') + 1,
        ]);
        $board->slots()->create(['name' => 'In Bearbeitung', 'order' => 1]);

        session()->flash('servicepoint.board-neu', $board->id);

        return $this->redirectRoute('servicepoint.boards.show', $board, navigate: true);
    }

    public function render()
    {
        $user = auth()->user();

        return view('servicepoint::livewire.sidebar', [
            'boards' => $user
                ? ServicepointBoard::forTeamOf($user)->orderBy('order')->orderBy('name')->get(['id', 'name'])
                : collect(),
        ]);
    }
}
