<?php

namespace Platform\Servicepoint\Livewire;

use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Platform\Servicepoint\Models\ServicepointBoard;
use Platform\Servicepoint\Models\ServicepointTicket;

/**
 * Dashboard – Ticket-Kennzahlen und Boards sind echt. SLA-Werte sind noch
 * Platzhalter (eigenes SLA-Modul folgt).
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
        $user = Auth::user();

        $tickets = ServicepointTicket::forTeamOf($user)->with(['priority', 'storyPoint'])->get();
        $boards = ServicepointBoard::forTeamOf($user)->orderBy('order')->orderBy('name')->get(['id', 'name', 'description']);

        return view('servicepoint::livewire.dashboard', [
            'stats' => ServicepointTicket::stats($tickets),
            'boards' => $boards,
        ])->layout('platform::layouts.app');
    }
}
