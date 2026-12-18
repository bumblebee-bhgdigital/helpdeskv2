<?php

namespace Platform\Servicepoint\Livewire\Sla;

use Livewire\Component;

/**
 * SLA-Verwaltung – Platzhalter, bis die Seite in einer späteren Stufe gebaut wird.
 */
class Index extends Component
{
    public function render()
    {
        return view('servicepoint::livewire.placeholder', [
            'title' => 'SLA-Verwaltung',
            'icon' => 'clock',
            'text' => 'Hier werden bald Reaktions- und Lösungszeiten für die Boards gepflegt.',
        ])->layout('platform::layouts.app');
    }
}
