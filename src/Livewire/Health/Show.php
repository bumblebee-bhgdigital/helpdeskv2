<?php

namespace Platform\Servicepoint\Livewire\Health;

use Livewire\Component;
use Platform\Servicepoint\Support\DemoHealth;
use Platform\Servicepoint\Support\DemoTickets;

/**
 * Health eines Boards – vorerst Beispieldaten (nur UI).
 */
class Show extends Component
{
    public int $boardId;

    public function mount(int $board): void
    {
        abort_unless(DemoHealth::find($board), 404);
        $this->boardId = $board;
    }

    public function render()
    {
        $board = DemoHealth::find($this->boardId);
        $open = array_values(array_filter(DemoTickets::all(), fn ($t) => $t['column'] !== 'done'));
        usort($open, fn ($a, $b) => [$b['escalated'], $b['priority'] === 'high'] <=> [$a['escalated'], $a['priority'] === 'high']);

        return view('servicepoint::livewire.health.show', [
            'board' => $board,
            'tickets' => $board['open'] ? array_slice($open, 0, 3) : [],
            'workload' => $board['open'] ? ['Mira Kaya' => 3, 'Felix Braun' => 2, 'Nicht zugewiesen' => 1] : [],
        ])->layout('platform::layouts.app');
    }
}
