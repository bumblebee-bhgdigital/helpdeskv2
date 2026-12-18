<?php

namespace Platform\Servicepoint\Livewire\Health;

use Livewire\Component;
use Platform\Servicepoint\Support\DemoHealth;

/**
 * Health-Index – teamweite Sicht über alle Boards, vorerst Beispieldaten (nur UI).
 */
class Index extends Component
{
    public function render()
    {
        return view('servicepoint::livewire.health.index', [
            'boards' => DemoHealth::all(),
        ])->layout('platform::layouts.app');
    }
}
