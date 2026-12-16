<?php

namespace Platform\Helpdesk\Support;

use Illuminate\Support\Facades\Log;
use Platform\Helpdesk\Models\HelpdeskTicket;

/**
 * Versand einer (KI-)Antwort an den Kunden über den CRM-Comms-Thread des Tickets.
 *
 * SPIKE / SICHERHEIT: Der programmatische Versand über `Platform\Crm` (CommsEmailThread) ist noch
 * nicht verifiziert. Bis dahin wird bewusst NICHT real gesendet — send() protokolliert nur und gibt
 * false zurück. Dadurch bleibt jede Antwort ein Entwurf zur manuellen Freigabe (Human-in-the-Loop,
 * docs/adr/0002), selbst wenn eine Kategorie auto_send=true hat. Kein Risiko ungeprüfter Kundenmails.
 */
class AiAnswerDispatcher
{
    public static function send(HelpdeskTicket $ticket, string $message): bool
    {
        Log::info('[Helpdesk AI] auto_send angefragt, aber Versand noch nicht implementiert — Antwort bleibt Entwurf.', [
            'ticket_id' => $ticket->id,
            'length' => mb_strlen($message),
        ]);

        // TODO(spike): Versand über CRM-Thread (CommsEmailThread::forContext(...) + Reply-API),
        // sobald die CRM-Versand-Schnittstelle bestätigt ist.
        return false;
    }
}
