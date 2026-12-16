<?php

namespace Platform\Servicepoint\Listeners;

use Illuminate\Support\Facades\Log;
use Platform\Crm\Events\CommsWhatsAppInboundReceived;
use Platform\Crm\Models\CommsChannelContext;
use Platform\Crm\Models\CommsWhatsAppMessage;
use Platform\Crm\Models\CommsWhatsAppThread;
use Platform\Servicepoint\Models\ServicepointBoard;
use Platform\Servicepoint\Models\ServicepointTicket;
use Platform\Servicepoint\Enums\TicketPriority;

class HandleWhatsAppInbound
{
    public function handle(CommsWhatsAppInboundReceived $event): void
    {
        $channel = $event->channel;
        $thread = $event->thread;
        $message = $event->message;

        if (!$event->isNewThread) {
            $this->handleFollowUp($thread, $message);
            return;
        }

        $contexts = CommsChannelContext::query()
            ->where('comms_channel_id', $channel->id)
            ->where('context_model', ServicepointBoard::class)
            ->get();

        foreach ($contexts as $context) {
            $board = ServicepointBoard::find($context->context_model_id);

            if (!$board) {
                continue;
            }

            $title = $message->body
                ? mb_substr($message->body, 0, 100)
                : 'Inbound WhatsApp';

            $ticket = ServicepointTicket::create([
                'title' => $title,
                'notes' => $message->body ? mb_substr($message->body, 0, 5000) : null,
                'servicepoint_board_id' => $board->id,
                'team_id' => $board->team_id,
                'user_id' => $board->user_id,
                'priority' => TicketPriority::Normal,
            ]);

            $thread->addContext($ticket->getMorphClass(), $ticket->id, 'servicepoint_inbound');

            $this->attachWhatsAppFilesToTicket($message, $thread, $ticket);
        }
    }

    private function handleFollowUp(CommsWhatsAppThread $thread, CommsWhatsAppMessage $message): void
    {
        // Find the ticket context from the pivot table
        $ticketMorphClass = (new ServicepointTicket)->getMorphClass();
        $ticketContext = $thread->contexts()
            ->where('context_model', $ticketMorphClass)
            ->first();

        if (!$ticketContext) {
            return;
        }

        $ticket = ServicepointTicket::find($ticketContext->context_model_id);

        if (!$ticket) {
            return;
        }

        $this->attachWhatsAppFilesToTicket($message, $thread, $ticket);
    }

    private function attachWhatsAppFilesToTicket(
        CommsWhatsAppMessage $message,
        CommsWhatsAppThread $thread,
        ServicepointTicket $ticket,
    ): void {
        if (!method_exists($message, 'getFileReferencesArray')) {
            return;
        }

        try {
            $fileRefs = $message->getFileReferencesArray();
            if (empty($fileRefs)) {
                return;
            }

            foreach ($fileRefs as $fileRef) {
                $contextFileId = $fileRef['context_file_id'] ?? $fileRef['id'] ?? null;
                if (!$contextFileId) {
                    continue;
                }

                $ticket->addFileReference($contextFileId, [
                    'title' => $fileRef['title'] ?? 'Anhang',
                    'source' => 'servicepoint_inbound_whatsapp',
                    'whatsapp_message_id' => $message->id,
                    'thread_id' => $thread->id,
                ]);
            }

            Log::info('[Servicepoint] WhatsApp attachments linked to ticket', [
                'ticket_id' => $ticket->id,
                'file_count' => count($fileRefs),
            ]);
        } catch (\Throwable $e) {
            Log::warning('[Servicepoint] Failed to attach WhatsApp files to ticket', [
                'ticket_id' => $ticket->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
