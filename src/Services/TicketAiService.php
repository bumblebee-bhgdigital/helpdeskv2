<?php

namespace Platform\Helpdesk\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Collection;
use Platform\Helpdesk\Contracts\TicketAiContract;
use Platform\Helpdesk\Enums\TicketStoryPoints;
use Platform\Helpdesk\Models\HelpdeskCategory;
use Platform\Helpdesk\Models\HelpdeskCategoryTemplate;
use Platform\Helpdesk\Models\HelpdeskTicket;

/**
 * KI-Analyse über den Core-OpenAiService (Modell konfigurierbar, Default gpt-5.2).
 *
 * Prinzipien aus dem Grilling:
 *  - Kuratiertes Wissen zuerst: DoD/Antwort aus der Wissensvorlage als Guideline; sonst Research.
 *  - Ungeprüftes wird nie automatisch veröffentlichtes Wissen (synthesizeSolution erfindet nichts).
 *  - Nebenwirkungsfrei: bei Fehler/Deaktivierung → null.
 */
class TicketAiService implements TicketAiContract
{
    private const GUIDELINE_MAX_CHARS = 8000;

    public function classify(HelpdeskTicket $ticket): ?array
    {
        $categories = $this->activeCategories($ticket);

        $catList = $categories->isNotEmpty()
            ? $categories->map(fn (HelpdeskCategory $c) => "{$c->id}: {$c->name}"
                . ($c->ki_geeignet ? ' (KI-geeignet)' : ' (Info sammeln / Mensch)'))->implode("\n")
            : '(keine Kategorien auf diesem Board hinterlegt)';

        $scale = TicketStoryPoints::scaleHint();

        $system = <<<SYS
        Du bist ein IT-Support-Klassifizierer bei BHG Digital. Ordne das Ticket genau EINER
        Kategorie aus der Liste zu (per numerischer ID). Schätze den Aufwand als Story Points
        auf der Skala xs/s/m/l/xl/xxl ({$scale}) und ob die KI das Ticket selbst beantworten kann
        (ki_geeignet). Fehlen für eine Lösung wichtige Infos, liste konkrete, knappe Rückfragen.
        Begründe kurz — die Begründung soll auch die Aufwandsschätzung erklären.
        Antworte AUSSCHLIESSLICH als kompaktes JSON, kein Fließtext.
        SYS;

        $user = <<<USR
        KATEGORIEN (nur aus dieser Liste wählen):
        {$catList}

        TICKET
        Betreff: {$ticket->title}
        Beschreibung:
        {$this->messageText($ticket)}

        Antworte NUR als JSON:
        {
          "kategorie_id": <id aus der Liste oder null>,
          "story_points": "xs|s|m|l|xl|xxl",
          "ki_geeignet": true|false,
          "fehlende_infos": [] | ["...", "..."],
          "begruendung": "kurz"
        }
        USR;

        $data = $this->extractJson($this->chat([
            ['role' => 'system', 'content' => $system],
            ['role' => 'user', 'content' => $user],
        ], 800));

        if (! is_array($data)) {
            return null;
        }

        // kategorie_id gegen aktive Kategorien validieren
        $validIds = $categories->pluck('id')->all();
        $catId = $data['kategorie_id'] ?? null;
        if (! in_array((int) $catId, $validIds, true)) {
            $catId = null;
        }

        return [
            'kategorie_id'   => $catId ? (int) $catId : null,
            'story_points'   => TicketStoryPoints::tryFromWithAlias($data['story_points'] ?? null)?->value,
            'ki_geeignet'    => (bool) ($data['ki_geeignet'] ?? false),
            'fehlende_infos' => array_values(array_filter(array_map('trim', (array) ($data['fehlende_infos'] ?? [])))),
            'begruendung'    => trim((string) ($data['begruendung'] ?? '')),
        ];
    }

    public function deriveDod(HelpdeskTicket $ticket): ?array
    {
        $category = $ticket->category;
        $guideline = $category ? $this->guidelineContent($category) : null;

        $system = <<<SYS
        Du bist ein erfahrener IT-Supporter bei BHG Digital. Erzeuge eine knappe, umsetzbare
        "Definition of Done"-Checkliste (3–8 Schritte), wie dieses Ticket konkret zu lösen ist.
        Liegt eine WISSENSVORLAGE vor, leite die Schritte daraus als Guideline ab. Liegt keine vor,
        nutze dein IT-Fachwissen (Research). Formuliere jeden Schritt als kurze, überprüfbare Aktion.
        Antworte AUSSCHLIESSLICH als JSON-Array von Schritt-Strings, z. B. ["...", "..."].
        SYS;

        $guidelineBlock = $guideline
            ? "WISSENSVORLAGE (Guideline):\n" . $this->truncate($guideline)
            : ($category && $category->web_search_enabled
                ? '(Keine Vorlage. Ziehe allgemein bekannte, aktuelle IT-Best-Practices heran.)'
                : '(Keine Vorlage. Nutze allgemeines IT-Fachwissen.)');

        $user = <<<USR
        {$guidelineBlock}

        TICKET
        Betreff: {$ticket->title}
        Beschreibung:
        {$this->messageText($ticket)}

        Antworte NUR als JSON-Array kurzer Schritt-Strings.
        USR;

        $data = $this->extractJson($this->chat([
            ['role' => 'system', 'content' => $system],
            ['role' => 'user', 'content' => $user],
        ], 900));

        if (! is_array($data)) {
            return null;
        }

        // Array von Strings ODER {text} → direkt in DoD-Format [{text, checked:false}] normalisieren.
        // (Nicht CreateTicketTool::parseDod nutzen — das erwartet Objekte/Zeilen-String, kein String-Array.)
        $items = [];
        foreach ($data as $item) {
            $text = is_string($item)
                ? $item
                : (is_array($item) ? (string) ($item['text'] ?? '') : '');
            $text = trim($text);
            if ($text !== '') {
                $items[] = ['text' => $text, 'checked' => false];
            }
        }

        return ! empty($items) ? $items : null;
    }

    public function draftAnswer(HelpdeskTicket $ticket): ?string
    {
        $category = $ticket->category;
        $guideline = $category ? $this->guidelineContent($category) : null;

        $system = <<<SYS
        Du bist ein freundlicher IT-Support-Mitarbeiter bei BHG Digital. Schreibe eine hilfreiche
        Antwort auf das Ticket. Regeln:
        - Deutsch, freundlich, direkt, Du-Form.
        - Konkrete Schritte, keine allgemeinen Floskeln.
        - Schließe mit: "Falls das nicht hilft, melde dich kurz — dann schauen wir uns das direkt an."
        - Schreibe NICHT, dass du eine KI bist.
        Gib nur den Antworttext aus (kein JSON, keine Anrede-Platzhalter wie [Name]).
        SYS;

        $guidelineBlock = $guideline ? "WISSENSVORLAGE FÜR DIESE KATEGORIE:\n" . $this->truncate($guideline) : '';

        $user = <<<USR
        {$guidelineBlock}

        TICKET
        Betreff: {$ticket->title}
        Beschreibung:
        {$this->messageText($ticket)}

        Deine Antwort:
        USR;

        return $this->chat([
            ['role' => 'system', 'content' => $system],
            ['role' => 'user', 'content' => $user],
        ], 1200);
    }

    public function askBack(HelpdeskTicket $ticket, array $missingInfo): ?string
    {
        $infos = implode(', ', array_filter(array_map('trim', $missingInfo)));
        if ($infos === '') {
            return null;
        }

        $system = 'Du bist IT-Support bei BHG Digital. Formuliere GENAU EINE kurze, freundliche '
            . 'Rückfrage (max. 3 Sätze, Du-Form), die alle fehlenden Infos abdeckt. Nur den Text ausgeben.';

        $user = "FEHLENDE INFOS: {$infos}\nTICKET: {$ticket->title} — {$this->messageText($ticket)}\n\nDeine Rückfrage:";

        return $this->chat([
            ['role' => 'system', 'content' => $system],
            ['role' => 'user', 'content' => $user],
        ], 400);
    }

    public function classifyFollowUp(HelpdeskTicket $ticket, string $followUp): ?array
    {
        $system = 'Ein Nutzer hat auf eine IT-Support-Antwort geantwortet. Bestimme, ob das Problem '
            . 'gelöst ist oder weiterer Support nötig ist. Antworte NUR als JSON.';

        $user = <<<USR
        URSPRÜNGLICHES TICKET: {$ticket->title}
        UNSERE ANTWORT: {$this->truncate((string) $ticket->ai_draft_answer, 2000)}
        ANTWORT DES NUTZERS: {$this->truncate($followUp, 2000)}

        Antworte NUR als JSON:
        { "geloest": true|false, "eskalieren": true|false, "begruendung": "kurz" }
        USR;

        $data = $this->extractJson($this->chat([
            ['role' => 'system', 'content' => $system],
            ['role' => 'user', 'content' => $user],
        ], 300));

        if (! is_array($data)) {
            return null;
        }

        return [
            'geloest'     => (bool) ($data['geloest'] ?? false),
            'eskalieren'  => (bool) ($data['eskalieren'] ?? false),
            'begruendung' => trim((string) ($data['begruendung'] ?? '')),
        ];
    }

    public function synthesizeSolution(HelpdeskTicket $ticket): ?array
    {
        $doneSteps = collect($ticket->dod ?? [])
            ->filter(fn ($i) => ($i['checked'] ?? false))
            ->map(fn ($i) => '- ' . ($i['text'] ?? ''))
            ->implode("\n");

        $system = <<<SYS
        Fasse die TATSÄCHLICHE Lösung dieses gelösten Tickets zusammen — ausschließlich aus den
        bereitgestellten realen Artefakten (Problem + erledigte Schritte). ERFINDE NICHTS. Liegt zu
        wenig belastbares Material vor, gib "solution" als leeren String zurück.
        Antworte AUSSCHLIESSLICH als JSON.
        SYS;

        $user = <<<USR
        TITEL: {$ticket->title}
        PROBLEM (Kundennachricht):
        {$this->messageText($ticket)}

        ERLEDIGTE SCHRITTE (abgehakte DoD):
        {$doneSteps}

        Antworte NUR als JSON:
        { "title": "...", "problem": "...", "solution": "...", "tags": ["...", "..."] }
        USR;

        $data = $this->extractJson($this->chat([
            ['role' => 'system', 'content' => $system],
            ['role' => 'user', 'content' => $user],
        ], 900));

        if (! is_array($data)) {
            return null;
        }

        return [
            'title'    => trim((string) ($data['title'] ?? $ticket->title)),
            'problem'  => trim((string) ($data['problem'] ?? '')),
            'solution' => trim((string) ($data['solution'] ?? '')),
            'tags'     => array_values(array_filter(array_map('trim', (array) ($data['tags'] ?? [])))),
        ];
    }

    // ── Helpers ───────────────────────────────────────────────────────────

    private function activeCategories(HelpdeskTicket $ticket): Collection
    {
        return $ticket->helpdeskBoard
            ? $ticket->helpdeskBoard->categories()->orderBy('order')->get()
            : collect();
    }

    /**
     * Guideline-Content einer Kategorie: als Basis der kuratierte, reiche Vorlagen-Inhalt (`content`
     * der veröffentlichten Wissensvorlage, sonst Katalog-Template). Ergänzt um bis zu drei bewährte
     * Lösungen aus früher gelösten Tickets. So verdeckt ein dünner Ticket-Eintrag nie die Vorlage.
     */
    private function guidelineContent(HelpdeskCategory $category): ?string
    {
        // 1) Kuratierte Vorlage (veröffentlichter Eintrag MIT content)
        $curated = $category->wissensvorlagen()
            ->where('is_published', true)
            ->whereNotNull('content')->where('content', '!=', '')
            ->orderByDesc('updated_at')
            ->first();

        $base = $curated?->content;

        // 2) Fallback: Katalog-Template
        if (! filled($base) && $category->template_key) {
            $tpl = HelpdeskCategoryTemplate::query()
                ->where('key', $category->template_key)
                ->when($category->team_id, fn ($q) => $q->where(fn ($qq) => $qq->where('team_id', $category->team_id)->orWhereNull('team_id')))
                ->orderByRaw('team_id is null')
                ->first();
            if ($tpl && filled($tpl->default_content)) {
                $base = $tpl->default_content;
            }
        }

        // 3) Bewährte Lösungen aus früheren Tickets (veröffentlicht, mit Lösung)
        $cases = $category->wissensvorlagen()
            ->where('is_published', true)
            ->whereNotNull('solution')->where('solution', '!=', '')
            ->orderByDesc('updated_at')
            ->limit(3)
            ->get(['title', 'solution']);

        $caseText = $cases
            ->map(fn ($e) => '- ' . $e->title . ': ' . mb_substr((string) $e->solution, 0, 400))
            ->implode("\n");

        $parts = array_filter([
            filled($base) ? trim($base) : null,
            $caseText !== '' ? "Bewährte Lösungen aus früheren Tickets:\n" . $caseText : null,
        ]);

        return ! empty($parts) ? trim(implode("\n\n", $parts)) : null;
    }

    private function messageText(HelpdeskTicket $ticket): string
    {
        $text = trim((string) ($ticket->notes ?? ''));
        return $text !== '' ? $this->truncate($text, 5000) : '(keine Beschreibung)';
    }

    private function truncate(string $text, int $max = self::GUIDELINE_MAX_CHARS): string
    {
        return mb_strlen($text) > $max ? mb_substr($text, 0, $max) . '…' : $text;
    }

    /**
     * Ruft den konfigurierten LLM-Provider über die Core-LLM-Registry auf
     * (config('helpdesk.ai.provider') = openai | anthropic | gemini). Bei Fehler/Deaktivierung null.
     */
    private function chat(array $messages, ?int $maxTokens = null): ?string
    {
        if (! (bool) config('helpdesk.ai.enabled', true)) {
            return null;
        }

        try {
            $registry = app(\Platform\Core\Services\LLMProviderRegistry::class);
        } catch (\Throwable $e) {
            Log::warning('[Helpdesk AI] LLM-Registry nicht verfügbar', ['error' => $e->getMessage()]);
            return null;
        }

        $providerName = (string) config('helpdesk.ai.provider', 'openai');
        $provider = $registry->get($providerName) ?: $registry->getDefaultProvider();

        if (! $provider) {
            Log::warning('[Helpdesk AI] Kein LLM-Provider verfügbar — ist ein API-Key gesetzt?', [
                'gewünscht' => $providerName,
            ]);
            return null;
        }

        try {
            $options = [
                'temperature'  => (float) config('helpdesk.ai.temperature', 0.3),
                'max_tokens'   => $maxTokens ?? (int) config('helpdesk.ai.max_tokens', 2000),
                'tools'        => false,
                'with_context' => false,
            ];
            $model = (string) config('helpdesk.ai.model', '');
            if ($model !== '') {
                $options['model'] = $model;
            }

            $resp = $provider->chat($messages, $options);
            $content = is_array($resp) ? trim((string) ($resp['content'] ?? '')) : '';

            return $content !== '' ? $content : null;
        } catch (\Throwable $e) {
            Log::warning('[Helpdesk AI] chat() fehlgeschlagen', [
                'provider' => $provider->getName(),
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    private function extractJson(?string $content): ?array
    {
        if (! is_string($content) || trim($content) === '') {
            return null;
        }

        $s = trim($content);

        // ```json … ``` entfernen
        if (str_contains($s, '```') && preg_match('/```(?:json)?\s*(.+?)```/is', $s, $m)) {
            $s = trim($m[1]);
        }

        $decoded = json_decode($s, true);
        if (is_array($decoded)) {
            return $decoded;
        }

        // Erstes {...} oder [...] herausschneiden
        foreach (['{' => '}', '[' => ']'] as $open => $close) {
            $start = strpos($s, $open);
            $end = strrpos($s, $close);
            if ($start !== false && $end !== false && $end > $start) {
                $decoded = json_decode(substr($s, $start, $end - $start + 1), true);
                if (is_array($decoded)) {
                    return $decoded;
                }
            }
        }

        return null;
    }
}
