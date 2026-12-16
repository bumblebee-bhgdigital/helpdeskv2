<?php

namespace Platform\Helpdesk\Observers;

use Illuminate\Support\Facades\Auth;
use Platform\Core\Models\User;
use Platform\Helpdesk\Models\HelpdeskTicket;
use Platform\Notifications\NotificationDispatcher;

class HelpdeskTicketObserver
{
    /**
     * Sobald story_points einen Wert bekommt (Freigabe-Button, Select, API), ist ein offener
     * KI-Sizing-Vorschlag erledigt — kein Doppelzustand „bestätigt + Vorschlag". Siehe docs/adr/0005.
     */
    public function saving(HelpdeskTicket $ticket): void
    {
        if ($ticket->isDirty('story_points') && filled($ticket->story_points)) {
            $ticket->ai_story_points = null;
        }
    }

    /**
     * Neues Ticket erstellt — alle Team-Mitglieder benachrichtigen.
     */
    public function created(HelpdeskTicket $ticket): void
    {
        // KI-Eingangs-Pipeline anstoßen (alle Erstellungswege). Läuft unabhängig von den
        // Benachrichtigungen und ist selbst gegen fehlende KI/Config abgesichert.
        $this->maybeDispatchAiAnalysis($ticket);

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
            'helpdesk.ticket.created',
            [
                'title'          => 'Neues Ticket',
                'message'        => "Neues Ticket: \"{$ticket->title}\"",
                'noticable_type' => HelpdeskTicket::class,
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
    public function updated(HelpdeskTicket $ticket): void
    {
        // Ticket erledigt → Wissens-Finalisierung anstoßen (Entwurf → veröffentlicht, wenn belastbar)
        if ($ticket->wasChanged('is_done') && $ticket->is_done) {
            try {
                if ((bool) config('helpdesk.ai.enabled', true)) {
                    \Platform\Helpdesk\Jobs\FinalizeTicketKnowledgeJob::dispatch($ticket->id);
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('[Helpdesk AI] Finalisierung nicht angestoßen', [
                    'ticket_id' => $ticket->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        // Ticket wurde jemandem zugewiesen
        if ($ticket->wasChanged('user_in_charge_id') && $ticket->user_in_charge_id) {
            if ($ticket->user_in_charge_id !== Auth::id()) {
                $recipient = $ticket->userInCharge;

                if ($recipient) {
                    app(NotificationDispatcher::class)->dispatch(
                        'helpdesk.ticket.assigned',
                        [
                            'title'          => 'Ticket zugewiesen',
                            'message'        => "Dir wurde das Ticket \"{$ticket->title}\" zugewiesen.",
                            'noticable_type' => HelpdeskTicket::class,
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
     * Stößt die KI-Eingangs-Analyse an, sofern aktiviert und die Nachricht substanziell genug ist.
     */
    private function maybeDispatchAiAnalysis(HelpdeskTicket $ticket): void
    {
        try {
            if (! (bool) config('helpdesk.ai.enabled', true)) {
                return;
            }
            if ($ticket->ai_analyzed_at) {
                return;
            }
            $notes = trim((string) $ticket->notes);
            if (mb_strlen($notes) < (int) config('helpdesk.ai.min_message_length', 20)) {
                return;
            }

            \Platform\Helpdesk\Jobs\ClassifyTicketJob::dispatch($ticket->id);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('[Helpdesk AI] Konnte KI-Analyse nicht anstoßen', [
                'ticket_id' => $ticket->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * URL zum Ticket — route() funktioniert nicht in non-web Kontexten (z.B. Inbound-Webhook).
     */
    private function ticketUrl(HelpdeskTicket $ticket): string
    {
        try {
            return route('helpdesk.tickets.show', $ticket->id);
        } catch (\Throwable) {
            return rtrim(config('app.url'), '/') . '/helpdesk/tickets/' . $ticket->id;
        }
    }
}
