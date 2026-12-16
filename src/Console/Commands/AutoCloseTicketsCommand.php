<?php

namespace Platform\Helpdesk\Console\Commands;

use Illuminate\Console\Command;
use Platform\Helpdesk\Models\HelpdeskTicket;

/**
 * Auto-Close: Tickets, die seit auto_close_hours auf Kundenfeedback warten, werden erledigt.
 * "Auto-geschlossen" ist KEIN eigener Status, sondern is_done=true + ai_stage=auto_geschlossen
 * als Herkunftsvermerk (docs/adr/0001). save() (nicht quiet) stößt die Wissens-Finalisierung an.
 */
class AutoCloseTicketsCommand extends Command
{
    protected $signature = 'helpdesk:auto-close-tickets {--dry : Nur anzeigen, nicht schließen}';

    protected $description = 'Schließt Tickets automatisch, die zu lange auf Kundenfeedback warten.';

    public function handle(): int
    {
        if (! (bool) config('helpdesk.ai.enabled', true)) {
            $this->info('KI deaktiviert — nichts zu tun.');
            return self::SUCCESS;
        }

        $hours = (int) config('helpdesk.ai.auto_close_hours', 48);
        $cutoff = now()->subHours($hours);

        // "Letzte Aktivität" = Kundenrückmeldung, sonst Zeitpunkt der KI-Antwort (updated_at als Proxy)
        $tickets = HelpdeskTicket::query()
            ->where('ai_stage', 'wartet_auf_feedback')
            ->where('is_done', false)
            ->where(function ($q) use ($cutoff) {
                $q->where(function ($qq) use ($cutoff) {
                    $qq->whereNotNull('last_customer_reply_at')->where('last_customer_reply_at', '<', $cutoff);
                })->orWhere(function ($qq) use ($cutoff) {
                    $qq->whereNull('last_customer_reply_at')->where('updated_at', '<', $cutoff);
                });
            })
            ->get();

        if ($tickets->isEmpty()) {
            $this->info("Keine Tickets zum Auto-Close (Grenze: {$hours}h).");
            return self::SUCCESS;
        }

        $count = 0;
        foreach ($tickets as $ticket) {
            $this->line("#{$ticket->id} — {$ticket->title}");
            if ($this->option('dry')) {
                continue;
            }
            $ticket->ai_stage = 'auto_geschlossen';
            $ticket->is_done = true;
            $ticket->save();
            $count++;
        }

        $this->info($this->option('dry')
            ? "{$tickets->count()} Kandidat(en) (dry-run)."
            : "{$count} Ticket(s) automatisch geschlossen.");

        return self::SUCCESS;
    }
}
