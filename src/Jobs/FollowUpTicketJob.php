<?php

namespace Platform\Helpdesk\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Platform\Helpdesk\Contracts\TicketAiContract;
use Platform\Helpdesk\Models\HelpdeskTicket;

/**
 * Bewertet eine Kundenrückmeldung auf eine (KI-)Antwort (Prompt D) und handelt:
 *  - gelöst   → Ticket erledigen (is_done=true → FinalizeTicketKnowledgeJob via Observer)
 *  - eskalieren→ ai_stage=eskaliert + Zuweisung an Kategorie-Standardbearbeiter
 * Greift nur, wenn das Ticket auf Feedback wartet.
 */
class FollowUpTicketJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $ticketId, public string $followUp)
    {
    }

    public function handle(TicketAiContract $ai): void
    {
        if (! (bool) config('helpdesk.ai.enabled', true)) {
            return;
        }

        $ticket = HelpdeskTicket::find($this->ticketId);
        if (! $ticket || $ticket->ai_stage !== 'wartet_auf_feedback') {
            return;
        }

        try {
            $res = $ai->classifyFollowUp($ticket, $this->followUp);
            if (! $res) {
                return;
            }

            if (! empty($res['geloest'])) {
                $ticket->ai_stage = 'auto_geschlossen';
                $ticket->is_done = true; // save() (nicht quiet) → Observer::updated stößt Finalisierung an
                $ticket->save();
                return;
            }

            if (! empty($res['eskalieren'])) {
                $ticket->ai_stage = 'eskaliert';
                $category = $ticket->category;
                if ($category && $category->default_assignee_user_id && ! $ticket->user_in_charge_id) {
                    $ticket->user_in_charge_id = $category->default_assignee_user_id;
                }
                $ticket->save();
            }
        } catch (\Throwable $e) {
            Log::warning('[Helpdesk AI] FollowUpTicketJob fehlgeschlagen', [
                'ticket_id' => $this->ticketId,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
