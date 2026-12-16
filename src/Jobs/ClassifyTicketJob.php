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
use Platform\Helpdesk\Support\AiAnswerDispatcher;

/**
 * Eingangs-Pipeline eines Tickets:
 *  1) Klassifizierung (Kategorie/Komplexität/ki_geeignet/fehlende Infos)
 *  2) DoD aus Wissensvorlage ableiten (nur wenn dod leer) — Grilling-Entscheidung 5 (A1)
 *  3) Wissens-Entwurf anlegen (Problem/Titel, KEINE erfundene Lösung) — Entscheidung 6
 *  4) Verzweigung: Rückfrage / KI-Antwort-Entwurf (Human-in-the-Loop, ADR 0002) / Zuweisung
 *
 * ai_stage ist der Automatik-Zustand NEBEN is_done (ADR 0001). Nebenwirkungsfrei bei fehlender KI.
 */
class ClassifyTicketJob implements ShouldQueue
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
        if (! $ticket || $ticket->ai_analyzed_at) {
            return;
        }

        $notes = trim((string) $ticket->notes);
        if (mb_strlen($notes) < (int) config('helpdesk.ai.min_message_length', 20)) {
            return;
        }

        try {
            // 1) Klassifizierung
            $cls = $ai->classify($ticket);

            $ticket->ai_analyzed_at = now(); // verhindert Doppel-Analyse, auch bei null-Ergebnis
            if (is_array($cls)) {
                $ticket->ai_classification = $cls;
                if (! empty($cls['kategorie_id'])) {
                    $ticket->helpdesk_category_id = $cls['kategorie_id'];
                }
                // Story-Points-Schätzung: XS/S automatisch übernehmen, ab M als Vorschlag zur
                // Sizing-Freigabe (Human-in-the-Loop). Belegtes Feld bleibt unangetastet. Siehe docs/adr/0005.
                $sp = $cls['story_points'] ?? null; // 'xs'..'xxl' oder null
                if ($sp && empty($ticket->story_points)) {
                    $case = \Platform\Helpdesk\Enums\TicketStoryPoints::tryFromWithAlias($sp);
                    if ($case?->isAiAutoApplicable()) {
                        $ticket->story_points = $case->value;
                    } elseif ($case) {
                        $ticket->ai_story_points = $case->value;
                    }
                }
                $ticket->ki_geeignet = $cls['ki_geeignet'] ?? null;
                $ticket->ai_missing_info = ! empty($cls['fehlende_infos']) ? $cls['fehlende_infos'] : null;
                $ticket->ai_stage = 'klassifiziert';
            }
            $ticket->saveQuietly();
            $ticket->load('category');

            // 2) DoD ableiten — nur wenn noch keine (manuelle) DoD vorhanden ist
            if (empty($ticket->dod)) {
                $dod = $ai->deriveDod($ticket);
                if (! empty($dod)) {
                    $ticket->dod = $dod;
                    $ticket->saveQuietly();
                }
            }

            // 3) Wissens-Entwurf (nur Problem/Titel; Lösung bleibt leer bis zur Ticket-Lösung)
            $this->createKnowledgeDraft($ticket);

            // 4) Verzweigung
            $this->route($ticket, $ai);
        } catch (\Throwable $e) {
            Log::warning('[Helpdesk AI] ClassifyTicketJob fehlgeschlagen', [
                'ticket_id' => $this->ticketId,
                'error' => $e->getMessage(),
            ]);
        }
    }

    private function createKnowledgeDraft(HelpdeskTicket $ticket): void
    {
        if (! $ticket->helpdesk_category_id) {
            return;
        }
        if (HelpdeskKnowledgeEntry::where('source_ticket_id', $ticket->id)->exists()) {
            return;
        }

        HelpdeskKnowledgeEntry::create([
            'helpdesk_category_id' => $ticket->helpdesk_category_id,
            'helpdesk_board_id'    => $ticket->helpdesk_board_id,
            'team_id'              => $ticket->team_id,
            'title'                => $ticket->title,
            'problem'              => mb_substr((string) $ticket->notes, 0, 5000),
            'solution'             => '', // bewusst leer: keine erfundene Lösung (Entscheidung 6)
            'tags'                 => null,
            'is_published'         => false, // Entwurf: zählt nicht als Wissen
            'is_ai_generated'      => true,
            'source_ticket_id'     => $ticket->id,
            'ai_meta'              => ['stage' => 'intake', 'model' => config('helpdesk.ai.model')],
        ]);
    }

    private function route(HelpdeskTicket $ticket, TicketAiContract $ai): void
    {
        $category = $ticket->category;
        $missing = (array) ($ticket->ai_missing_info ?? []);

        // (a) Fehlen Infos → Rückfrage-Entwurf (hat Vorrang)
        if (! empty($missing)) {
            $question = $ai->askBack($ticket, $missing);
            if ($question) {
                $ticket->ai_draft_answer = $question;
                $ticket->ai_stage = 'beantwortet';
                if ($category && $category->auto_send && AiAnswerDispatcher::send($ticket, $question)) {
                    $ticket->ai_stage = 'wartet_auf_feedback';
                }
                $ticket->saveQuietly();
            }
            return;
        }

        // (b) KI-geeignet → Antwort-Entwurf (Freigabe-Default; auto_send pro Kategorie)
        if ($ticket->ki_geeignet) {
            $answer = $ai->draftAnswer($ticket);
            if ($answer) {
                $ticket->ai_draft_answer = $answer;
                $ticket->ai_stage = 'beantwortet';
                if ($category && $category->auto_send && AiAnswerDispatcher::send($ticket, $answer)) {
                    $ticket->ai_stage = 'wartet_auf_feedback';
                }
                $ticket->saveQuietly();
            }
            return;
        }

        // (c) Mensch nötig → Zuweisung an Kategorie-Standardbearbeiter (save() → Observer benachrichtigt)
        if ($category && $category->default_assignee_user_id && ! $ticket->user_in_charge_id) {
            $ticket->user_in_charge_id = $category->default_assignee_user_id;
            $ticket->save();
        }
    }
}
