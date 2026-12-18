<?php

namespace Platform\Servicepoint\Livewire\Health;

use Livewire\Component;

/**
 * Health-Index – Platzhalter, bis die Seite in einer späteren Stufe gebaut wird.
 */
class Index extends Component
{
    public function render()
    {
        return view('servicepoint::livewire.placeholder', [
            'title' => 'Health-Index',
            'icon' => 'heart',
            'text' => 'Hier erscheint bald der Zustand aller Servicepoint-Boards.',
        ])->layout('platform::layouts.app');
    }
}
