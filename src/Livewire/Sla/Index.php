<?php

namespace Platform\Servicepoint\Livewire\Sla;

use Livewire\Component;
use Platform\Servicepoint\Support\DemoSlas;

/**
 * SLA-Verwaltung – Liste, vorerst Beispieldaten (nur UI).
 */
class Index extends Component
{
    public function render()
    {
        return view('servicepoint::livewire.sla.index', [
            'slas' => DemoSlas::all(),
        ])->layout('platform::layouts.app');
    }
}
