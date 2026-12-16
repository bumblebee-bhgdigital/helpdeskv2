<?php

namespace Platform\Servicepoint\Listeners;

use Illuminate\Support\Facades\Log;
use Platform\Crm\Events\CommsInboundReceived;
use Platform\Crm\Models\CommsChannelContext;
use Platform\Crm\Models\CommsEmailInboundMail;
use Platform\Servicepoint\Models\ServicepointBoard;
use Platform\Servicepoint\Models\ServicepointTicket;
use Platform\Servicepoint\Enums\TicketPriority;
use Platform\Notifications\Models\NotificationsNotice;

class HandleCommsInbound
{
    public function handle(CommsInboundReceived $event): void
    {
        try {
            if (!$event->isNewThread) {
                $this->handleFollowUp($event);
                return;
            }

            $contexts = CommsChannelContext::query()
                ->where('comms_channel_id', $event->channel->id)
                ->where('context_model', ServicepointBoard::class)
                ->get();

            foreach ($contexts as $context) {
                $board = ServicepointBoard::find($context->context_model_id);

                if (!$board) {
                    continue;
                }

                $ticket = ServicepointTicket::create([
                    'title' => $event->mail->subject ?: 'Inbound E-Mail',
                    'notes' => $event->mail->text_body ? mb_substr($event->mail->text_body, 0, 5000) : null,
                    'servicepoint_board_id' => $board->id,
                    'team_id' => $board->team_id,
                    'user_id' => $board->user_id,
                    'priority' => TicketPriority::Normal,
                ]);

                // Notify the responsible user (board owner) about the new ticket
                $this->notifyNewTicket($ticket, $board, $event->mail->from);

                $event->thread->addContext($ticket->getMorphClass(), $ticket->id, 'servicepoint_inbound');

                // Stamp ticket marker [#ID] on thread + inbound mail subject immediately,
                // so that the conversation is tagged from the very first inbound message
                // (not only after the first outbound reply).
                $marker = "[#{$ticket->id}]";
                $threadSubject = (string) ($event->thread->subject ?? '');
                if (!preg_match('/\[#\d+\]/', $threadSubject)) {
                    $event->thread->updateQuietly([
                        'subject' => trim($marker . ' ' . $threadSubject),
                    ]);
                }
                $mailSubject = (string) ($event->mail->subject ?? '');
                if (!preg_match('/\[#\d+\]/', $mailSubject)) {
                    $event->mail->updateQuietly([
                        'subject' => trim($marker . ' ' . $mailSubject),
                    ]);
                }

                // Attach email attachments (incl. CID inline images) to the ticket
                $this->attachEmailFilesToTicket($event->mail, $event->thread, $ticket);
            }
        } catch (\Throwable $e) {
            Log::error('[Servicepoint] Failed to process email inbound', [
                'channel_id' => $event->channel->id,
                'mail_id' => $event->mail->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    private function handleFollowUp(CommsInboundReceived $event): void
    {
        try {
            $thread = $event->thread;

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

            $this->attachEmailFilesToTicket($event->mail, $thread, $ticket);

            // Notify the responsible user about the follow-up
            $notifyUserId = $ticket->user_in_charge_id ?: $ticket->user_id;
            if ($notifyUserId) {
                $this->createNotice(
                    $ticket,
                    $notifyUserId,
                    $ticket->team_id,
                    'Neue Antwort: ' . ($ticket->title ?: 'Ticket #' . $ticket->id),
                    $event->mail->from,
                );
            }
        } catch (\Throwable $e) {
            Log::error('[Servicepoint] Failed to process email follow-up', [
                'channel_id' => $event->channel->id,
                'mail_id' => $event->mail->id,
                'thread_id' => $event->thread->id ?? null,
                'error' => $e->getMessage(),
            ]);
        }
    }

    private function notifyNewTicket(ServicepointTicket $ticket, ServicepointBoard $board, ?string $from): void
    {
        $notifyUserId = $ticket->user_in_charge_id ?: $board->user_id;
        if (!$notifyUserId) {
            return;
        }

        $this->createNotice(
            $ticket,
            $notifyUserId,
            $board->team_id,
            $ticket->title ?: 'Neues Ticket',
            $from,
        );
    }

    private function createNotice(ServicepointTicket $ticket, int $userId, ?int $teamId, string $message, ?string $from): void
    {
        try {
            if (!class_exists(NotificationsNotice::class)) {
                return;
            }

            NotificationsNotice::create([
                'notice_type' => 'servicepoint_ticket',
                'title' => 'Neues Servicepoint Ticket',
                'message' => $message,
                'user_id' => $userId,
                'team_id' => $teamId,
                'noticable_type' => $ticket->getMorphClass(),
                'noticable_id' => $ticket->id,
                'metadata' => [
                    'source' => 'inbound_email',
                    'from' => $from,
                ],
            ]);
        } catch (\Throwable $e) {
            Log::warning('[Servicepoint] Failed to create ticket notification', [
                'ticket_id' => $ticket->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Attach email attachments to the ticket as ContextFiles.
     * Pattern analog zu HandleCommsInboundForRecruiting::attachEmailFilesToApplicant()
     */
    private function attachEmailFilesToTicket(
        CommsEmailInboundMail $mail,
        $thread,
        ServicepointTicket $ticket,
    ): void {
        if (!method_exists($mail, 'getFileReferencesArray')) {
            return;
        }

        try {
            $fileRefs = $mail->getFileReferencesArray();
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
                    'source' => 'servicepoint_inbound_mail',
                    'inbound_mail_id' => $mail->id,
                    'thread_id' => $thread->id,
                ]);
            }

            Log::info('[Servicepoint] Email attachments linked to ticket', [
                'ticket_id' => $ticket->id,
                'file_count' => count($fileRefs),
            ]);
        } catch (\Throwable $e) {
            Log::warning('[Servicepoint] Failed to attach email files to ticket', [
                'ticket_id' => $ticket->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
