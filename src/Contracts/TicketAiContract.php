<?php

namespace Platform\Helpdesk\Contracts;

use Platform\Helpdesk\Models\HelpdeskTicket;

/**
 * KI-Analyse eines Tickets: Klassifizierung, DoD-Ableitung, Antwort-/Rückfrage-Entwurf,
 * Follow-up-Bewertung und Lösungs-Synthese. Alle Methoden geben bei Fehler/Deaktivierung null
 * zurück (nebenwirkungsfrei) — der Aufrufer (Job) muss das tolerieren.
 */
interface TicketAiContract
{
    /**
     * Prompt A — Klassifizierung.
     * @return array|null {kategorie_id, story_points, ki_geeignet, fehlende_infos[], begruendung}
     */
    public function classify(HelpdeskTicket $ticket): ?array;

    /**
     * Leitet DoD-Schritte ab — bevorzugt aus der Wissensvorlage (Guideline), sonst Research-Fallback.
     * @return array<int, array{text:string, checked:bool}>|null
     */
    public function deriveDod(HelpdeskTicket $ticket): ?array;

    /**
     * Prompt B — Kundenantwort-Entwurf (Du-Form, konkret).
     */
    public function draftAnswer(HelpdeskTicket $ticket): ?string;

    /**
     * Prompt C — eine kurze Rückfrage, die die fehlenden Infos abdeckt.
     */
    public function askBack(HelpdeskTicket $ticket, array $missingInfo): ?string;

    /**
     * Prompt D — Follow-up bewerten.
     * @return array|null {geloest:bool, eskalieren:bool, begruendung:string}
     */
    public function classifyFollowUp(HelpdeskTicket $ticket, string $followUp): ?array;

    /**
     * Synthetisiert die reale Lösung bei Ticket-Abschluss (geerdet aus abgehakter DoD + Kontext).
     * @return array|null {title, problem, solution, tags[]}
     */
    public function synthesizeSolution(HelpdeskTicket $ticket): ?array;
}
