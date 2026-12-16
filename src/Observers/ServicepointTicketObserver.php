<?php

namespace Platform\Servicepoint\Observers;

use Illuminate\Support\Facades\Auth;
use Platform\Core\Models\User;
use Platform\Servicepoint\Models\ServicepointTicket;
use Platform\Notifications\NotificationDispatcher;

class ServicepointTicketObserver
{
    /**
     * Neues Ticket erstellt — alle Team-Mitglieder benachrichtigen.
     */
    public function created(ServicepointTicket $ticket): void
    {
        if (! $ticket->team_id) {
            return;
        }

        $query = User::whereHas('teams', fn ($q) => $q->where('teams.id', $ticket->team_id));

        if (Auth::id()) {
            $query->where('id', '!=', Auth::id());
        }

        $recipients = $query->get();

        if ($recipients->isEmpty()) {
            return;
        }

        app(NotificationDispatcher::class)->dispatch(
            'servicepoint.ticket.created',
            [
                'title'          => 'Neues Ticket',
                'message'        => "Neues Ticket: \"{$ticket->title}\"",
                'noticable_type' => ServicepointTicket::class,
                'noticable_id'   => $ticket->id,
                'team_id'        => $ticket->team_id,
                'metadata'       => ['url' => $this->ticketUrl($ticket)],
            ],
            $recipients
        );
    }

    /**
     * Ticket aktualisiert — bei Zuweisung den Verantwortlichen benachrichtigen.
     */
    public function updated(ServicepointTicket $ticket): void
    {
        // Ticket wurde jemandem zugewiesen
        if ($ticket->wasChanged('user_in_charge_id') && $ticket->user_in_charge_id) {
            if ($ticket->user_in_charge_id !== Auth::id()) {
                $recipient = $ticket->userInCharge;

                if ($recipient) {
                    app(NotificationDispatcher::class)->dispatch(
                        'servicepoint.ticket.assigned',
                        [
                            'title'          => 'Ticket zugewiesen',
                            'message'        => "Dir wurde das Ticket \"{$ticket->title}\" zugewiesen.",
                            'noticable_type' => ServicepointTicket::class,
                            'noticable_id'   => $ticket->id,
                            'team_id'        => $ticket->team_id,
                            'metadata'       => ['url' => $this->ticketUrl($ticket)],
                        ],
                        [$recipient]
                    );
                }
            }
        }
    }

    /**
     * URL zum Ticket — route() funktioniert nicht in non-web Kontexten (z.B. Inbound-Webhook).
     */
    private function ticketUrl(ServicepointTicket $ticket): string
    {
        try {
            return route('servicepoint.tickets.show', $ticket->id);
        } catch (\Throwable) {
            return rtrim(config('app.url'), '/') . '/servicepoint/tickets/' . $ticket->id;
        }
    }
}
