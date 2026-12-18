<?php

namespace Platform\Servicepoint\Livewire\Sla;

use Livewire\Component;
use Platform\Servicepoint\Support\DemoSlas;
use Platform\Servicepoint\Support\DemoTickets;

/**
 * SLA-Detail – vorerst Beispieldaten (nur UI), nichts wird gespeichert.
 */
class Show extends Component
{
    public int $slaId;

    public function mount(int $sla): void
    {
        abort_unless(DemoSlas::find($sla), 404);
        $this->slaId = $sla;
    }

    public function render()
    {
        $sla = DemoSlas::find($this->slaId);

        return view('servicepoint::livewire.sla.show', [
            'sla' => $sla,
            // Beispiel: die letzten Tickets der Boards mit diesem SLA
            'tickets' => $sla['boards'] ? array_slice(DemoTickets::all(), 0, 4) : [],
        ])->layout('platform::layouts.app');
    }
}
