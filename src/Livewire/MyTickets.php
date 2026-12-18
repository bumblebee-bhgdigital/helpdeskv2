<?php

namespace Platform\Servicepoint\Livewire;

use Livewire\Component;
use Platform\Servicepoint\Support\DemoTickets;

/**
 * Meine Tickets – Kanban der mir zugewiesenen Tickets.
 * Vorerst Beispieldaten (nur UI), gezeigt aus Sicht von DemoTickets::ME.
 */
class MyTickets extends Component
{
    public function render()
    {
        $mine = array_values(array_filter(DemoTickets::all(), fn ($t) => $t['assignee'] === DemoTickets::ME));
        $in = fn ($c) => array_values(array_filter($mine, fn ($t) => $t['column'] === $c));

        $columns = [['title' => 'Posteingang', 'tone' => 'slate', 'muted' => true, 'tickets' => $in('backlog')]];
        foreach (DemoTickets::SLOT_NAMES as $i => $name) {
            $columns[] = ['title' => $name, 'tone' => 'indigo', 'muted' => false, 'tickets' => $in($i)];
        }
        $columns[] = ['title' => 'Erledigt', 'tone' => 'emerald', 'muted' => true, 'tickets' => $in('done')];

        $stats = DemoTickets::stats($mine);

        return view('servicepoint::livewire.my-tickets', [
            'columns' => $columns,
            'stats' => $stats,
            'me' => DemoTickets::ME,
        ])->layout('platform::layouts.app');
    }
}
