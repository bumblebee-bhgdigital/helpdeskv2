<?php

namespace Platform\Servicepoint\Livewire;

use Livewire\Component;

/**
 * Meine Tickets – Platzhalter, bis die Seite in einer späteren Stufe gebaut wird.
 */
class MyTickets extends Component
{
    public function render()
    {
        return view('servicepoint::livewire.placeholder', [
            'title' => 'Meine Tickets',
            'icon' => 'home',
            'text' => 'Hier erscheinen bald die Tickets, die dir zugewiesen sind.',
        ])->layout('platform::layouts.app');
    }
}
