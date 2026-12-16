<?php

namespace Platform\Helpdesk\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Platform\Helpdesk\Contracts\TicketAiContract;
use Platform\Helpdesk\Models\HelpdeskKnowledgeEntry;
use Platform\Helpdesk\Models\HelpdeskTicket;

/**
 * Bei Ticket-Lösung (is_done → true): reale Lösung geerdet synthetisieren und den Wissens-Entwurf
 * finalisieren/veröffentlichen. Zu dünnes Signal (keine belastbare Lösung) → Entwurf bleibt Entwurf
 * (Entscheidung 6). Erfindet keine Lösung.
 */
class FinalizeTicketKnowledgeJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $ticketId)
    {
    }

    public function handle(TicketAiContract $ai): void
    {
        if (! (bool) config('helpdesk.ai.enabled', true)) {
            return;
        }

        $ticket = HelpdeskTicket::find($this->ticketId);
        if (! $ticket) {
            return;
        }

        try {
            $sol = $ai->synthesizeSolution($ticket);
            $entry = HelpdeskKnowledgeEntry::where('source_ticket_id', $ticket->id)
                ->orderByDesc('id')
                ->first();

            // Kein belastbares Lösungssignal → nichts veröffentlichen (Entwurf bleibt, falls vorhanden)
            if (! $sol || trim((string) ($sol['solution'] ?? '')) === '') {
                Log::info('[Helpdesk AI] Finalisierung ohne belastbare Lösung — Entwurf bleibt unveröffentlicht.', [
                    'ticket_id' => $ticket->id,
                ]);
                return;
            }

            if ($entry) {
                $entry->title = $sol['title'] ?: $entry->title;
                $entry->problem = $sol['problem'] ?: $entry->problem;
                $entry->solution = $sol['solution'];
                if (! empty($sol['tags'])) {
                    $entry->tags = $sol['tags'];
                }
                $entry->is_published = true;
                $entry->ai_meta = array_merge((array) $entry->ai_meta, [
                    'stage' => 'finalized',
                    'finalized_model' => config('helpdesk.ai.model'),
                ]);
                $entry->save();
                return;
            }

            // Kein Entwurf vorhanden (z. B. keine Kategorie beim Eingang) → neuen veröffentlichten Eintrag
            if ($ticket->helpdesk_category_id) {
                HelpdeskKnowledgeEntry::create([
                    'helpdesk_category_id' => $ticket->helpdesk_category_id,
                    'helpdesk_board_id'    => $ticket->helpdesk_board_id,
                    'team_id'              => $ticket->team_id,
                    'title'                => $sol['title'] ?: $ticket->title,
                    'problem'              => $sol['problem'] ?: mb_substr((string) $ticket->notes, 0, 5000),
                    'solution'             => $sol['solution'],
                    'tags'                 => $sol['tags'] ?: null,
                    'is_published'         => true,
                    'is_ai_generated'      => true,
                    'source_ticket_id'     => $ticket->id,
                    'ai_meta'              => ['stage' => 'finalized', 'model' => config('helpdesk.ai.model')],
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('[Helpdesk AI] FinalizeTicketKnowledgeJob fehlgeschlagen', [
                'ticket_id' => $this->ticketId,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
