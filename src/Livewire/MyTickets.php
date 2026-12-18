<?php

namespace Platform\Servicepoint\Livewire;

use Livewire\Component;
use Platform\Servicepoint\Models\ServicepointTicket;

/**
 * Meine Tickets – die mir (user_in_charge) zugewiesenen Tickets des Teams,
 * grob nach Zustand gruppiert: Posteingang (ohne Spalte), in Bearbeitung, erledigt.
 */
class MyTickets extends Component
{
    public function render()
    {
        $user = auth()->user();

        $mine = ServicepointTicket::forTeamOf($user)
            ->where('user_in_charge_id', $user?->id)
            ->with(['priority', 'storyPoint', 'userInCharge'])
            ->orderByDesc('id')
            ->get();

        $open = $mine->where('is_done', false);

        $columns = [
            ['title' => 'Posteingang', 'tone' => 'slate', 'muted' => true,
                'tickets' => $open->whereNull('servicepoint_board_slot_id')->values()],
            ['title' => 'In Bearbeitung', 'tone' => 'indigo', 'muted' => false,
                'tickets' => $open->whereNotNull('servicepoint_board_slot_id')->values()],
            ['title' => 'Erledigt', 'tone' => 'emerald', 'muted' => true,
                'tickets' => $mine->where('is_done', true)->values()],
        ];

        return view('servicepoint::livewire.my-tickets', [
            'columns' => $columns,
            'stats' => ServicepointTicket::stats($mine),
            'me' => $user?->fullname ?? $user?->name ?? 'dir',
        ])->layout('platform::layouts.app');
    }
}
