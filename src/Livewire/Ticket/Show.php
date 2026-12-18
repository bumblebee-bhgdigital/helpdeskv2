<?php

namespace Platform\Servicepoint\Livewire\Ticket;

use Livewire\Component;
use Platform\Servicepoint\Support\DemoTickets;

/**
 * Ticket-Seite – nur Oberfläche mit Beispieldaten (es wird nichts gespeichert).
 * Antworten, Weiterleiten, Zusammenführen usw. laufen rein im Browser (Alpine).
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
        $ticket = DemoTickets::find($this->ticketId);
        $others = array_values(array_filter(DemoTickets::all(), fn ($t) => $t['id'] !== $ticket['id']));

        return view('servicepoint::livewire.ticket.show', [
            'ticket' => $ticket,
            'messages' => DemoTickets::messages($ticket),
            'dod' => DemoTickets::dod($ticket),
            // Kandidaten fürs Zusammenführen: gleicher Kontakt zuerst, Erledigte zuletzt
            'mergeCandidates' => collect($others)
                ->sortBy(fn ($t) => [$t['column'] === 'done' ? 1 : 0, $t['email'] === $ticket['email'] ? 0 : 1])
                ->map(fn ($t) => [
                    'id' => $t['id'],
                    'title' => $t['title'],
                    'contact' => $t['contact'],
                    'mails' => count(DemoTickets::messages($t)),
                    'same' => $t['email'] === $ticket['email'],
                    'done' => $t['column'] === 'done',
                ])->values()->all(),
            'addressBook' => [
                ['Mira Kaya', 'mira.kaya@example.com'],
                ['Felix Braun', 'felix.braun@example.com'],
                ['Kassen-Hersteller Service', 'service@hersteller.example.com'],
                ['Einkauf', 'einkauf@example.com'],
            ],
        ])->layout('platform::layouts.app');
    }
}
