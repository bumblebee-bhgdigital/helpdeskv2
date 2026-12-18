<?php

namespace Platform\Servicepoint\Livewire\Ticket;

use Livewire\Component;
use Platform\Servicepoint\Support\DemoTickets;

/**
 * Ticket-Seite – vorerst nur Oberfläche mit Beispieldaten.
 * Knöpfe und E-Mail-Verlauf folgen in den nächsten Stücken.
 */
class Show extends Component
{
    public int $ticketId;

    public function mount(int $ticket): void
    {
        abort_unless(DemoTickets::find($ticket), 404);
        $this->ticketId = $ticket;
    }

    public function render()
    {
        return view('servicepoint::livewire.ticket.show', [
            'ticket' => DemoTickets::find($this->ticketId),
        ])->layout('platform::layouts.app');
    }
}
