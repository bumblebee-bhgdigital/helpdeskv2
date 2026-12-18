<?php

namespace Platform\Servicepoint\Livewire;

use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Platform\Servicepoint\Models\ServicepointBoard;
use Platform\Servicepoint\Support\DemoTickets;

/**
 * Dashboard – Kennzahlen vorerst aus Beispieldaten (nur UI), die Boards sind echt.
 */
class Dashboard extends Component
{
    public function rendered()
    {
        $this->dispatch('comms', [
            'model' => null,
            'modelId' => null,
            'subject' => 'Servicepoint Dashboard',
            'description' => 'Übersicht des Servicepoints',
            'url' => route('servicepoint.dashboard'),
            'source' => 'servicepoint.dashboard',
            'recipients' => [],
            'meta' => ['view_type' => 'dashboard'],
        ]);
    }

    public function render()
    {
        $boards = ServicepointBoard::forTeamOf(Auth::user())->orderBy('order')->orderBy('name')->get(['id', 'name', 'description']);

        return view('servicepoint::livewire.dashboard', [
            'stats' => DemoTickets::stats(),
            'boards' => $boards,
        ])->layout('platform::layouts.app');
    }
}
