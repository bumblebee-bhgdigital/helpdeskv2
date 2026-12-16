<?php

namespace Platform\Servicepoint\Livewire;

use Livewire\Component;
use Platform\Servicepoint\Models\ServicepointBoard;
use Platform\Servicepoint\Models\ServicepointTicket;
use Platform\Servicepoint\Models\ServicepointBoardSlot;
use Platform\Servicepoint\Models\ServicepointTicketGroup;
use Platform\Notifications\Models\NotificationsNotice;
use Illuminate\Support\Facades\Auth;

class Board extends Component
{
    public ServicepointBoard $servicepointBoard;
    public $groups;
    public bool $showDone = false;

    public function mount(ServicepointBoard $servicepointBoard)
    {
        $this->servicepointBoard = $servicepointBoard;

        // Staleness-Tracking
        $this->servicepointBoard->recordView();

        $this->loadGroups();
    }

    public function rendered()
    {
        // Extra-Fields-Kontext setzen (für Modal-Definitionen)
        $this->dispatch('extrafields', [
            'context_type' => get_class($this->servicepointBoard),
            'context_id' => $this->servicepointBoard->id,
        ]);

        // Comms-Kontext setzen - ermöglicht Kommunikation im Board-Kontext
        $this->dispatch('comms', [
            'model' => get_class($this->servicepointBoard),
            'modelId' => $this->servicepointBoard->id,
            'subject' => $this->servicepointBoard->name,
            'description' => $this->servicepointBoard->description ?? '',
            'url' => route('servicepoint.boards.show', $this->servicepointBoard),
            'source' => 'servicepoint.board.view',
            'recipients' => [],
            'capabilities' => [
                'manage_channels' => true,
                'threads' => true,
            ],
            'meta' => [
                'ticket_count' => $this->servicepointBoard->tickets()->count(),
            ],
        ]);

        // Organization-Kontext setzen - beides erlauben: Zeiten + Entity-Verknüpfung (analog zu Project)
        $this->dispatch('organization', [
            'context_type' => get_class($this->servicepointBoard),
            'context_id' => $this->servicepointBoard->id,
            'allow_time_entry' => true,
            'allow_entities' => true,
            'allow_dimensions' => true,
            // Verfügbare Relations für Children-Cascade (z.B. Tickets mit/ohne Slots)
            'include_children_relations' => ['tickets', 'slots.tickets'],
        ]);
    }

    public function loadGroups()
    {
        $this->groups = collect();
        $eagerLoad = ['userInCharge', 'team', 'servicepointBoard'];

        // Backlog/Inbox (Tickets ohne Slot, nicht erledigt)
        $backlog = new ServicepointBoardSlot();
        $backlog->id = 'backlog';
        $backlog->name = 'BACKLOG';
        $backlog->label = 'BACKLOG / Inbox';
        $backlog->isBacklog = true;
        $backlog->tasks = $this->servicepointBoard->tickets()
            ->with($eagerLoad)
            ->whereNull('servicepoint_board_slot_id')
            ->where('is_done', false)
            ->orderBy('created_at', 'desc')
            ->get();
        $this->groups->push($backlog);

        // Lade alle Slots des Boards
        $slots = $this->servicepointBoard->slots()->orderBy('order')->get();

        // Erstelle Gruppen für jedes Slot
        $slots->each(function ($slot) use ($eagerLoad) {
            $slot->label = $slot->name;
            $slot->isBacklog = false;
            $slot->tasks = $slot->tickets()
                ->with($eagerLoad)
                ->where('is_done', false)
                ->orderBy('created_at', 'desc')
                ->get();
            $this->groups->push($slot);
        });

        // Füge eine "Erledigt" Gruppe hinzu
        $doneGroup = new ServicepointBoardSlot();
        $doneGroup->id = 'done';
        $doneGroup->name = 'ERLEDIGT';
        $doneGroup->label = 'ERLEDIGT';
        $doneGroup->isDoneGroup = true;
        $doneGroup->tasks = $this->servicepointBoard->tickets()
            ->with($eagerLoad)
            ->where('is_done', true)
            ->orderBy('done_at', 'desc')
            ->get();

        $this->groups->push($doneGroup);
    }

    public function createTicket($slotId = null)
    {
        $ticket = new ServicepointTicket();
        $ticket->servicepoint_board_id = $this->servicepointBoard->id;
        $ticket->servicepoint_board_slot_id = $slotId;
        $ticket->user_id = Auth::id();
        $ticket->team_id = $this->servicepointBoard->team_id;
        $ticket->title = 'Neues Ticket';
        $ticket->priority = null;
        $ticket->story_points = null;
        
        $ticket->is_done = false;
        $ticket->order = 0;
        $ticket->slot_order = 0;
        $ticket->save();

        $this->loadGroups();
        $this->dispatch('ticket-created', ticketId: $ticket->id);
    }

    public function createBoardSlot()
    {
        $slot = new ServicepointBoardSlot();
        $slot->servicepoint_board_id = $this->servicepointBoard->id;
        $slot->name = 'Neue Spalte';
        $slot->order = $this->servicepointBoard->slots()->count();
        $slot->save();

        $this->loadGroups();
        $this->dispatch('slot-created', slotId: $slot->id);
    }

    public function updateTicketOrder($groups)
    {
        foreach ($groups as $group) {
            $slotId = ($group['value'] === 'null' || (int) $group['value'] === 0)
                ? null
                : (int) $group['value'];

            foreach ($group['items'] as $item) {
                $ticket = ServicepointTicket::find($item['value']);

                if (!$ticket) {
                    continue;
                }

                // Bestimme das neue Slot basierend auf der Gruppe
                $newSlotId = null;
                if ($slotId !== 'done') {
                    $slot = $this->servicepointBoard->slots()->find($slotId);
                    if ($slot) {
                        $newSlotId = $slot->id;
                    }
                }

                // Update Ticket - nur Position ändern, NICHT den Erledigt-Status
                // is_done und done_at werden bewusst nicht geändert, da Sortierung
                // nur slot und order beeinflussen soll (siehe Ticket #119)
                $ticket->servicepoint_board_slot_id = $newSlotId;
                $ticket->slot_order = $item['order'];
                $ticket->order = $item['order'];
                $ticket->save();
            }
        }

        // Nach Update State refresh
        $this->loadGroups();
    }

    /**
     * Aktualisiert Reihenfolge der Slots nach Drag&Drop.
     */
    public function updateTicketGroupOrder($groups)
    {
        foreach ($groups as $slotGroup) {
            $slotDb = ServicepointBoardSlot::find($slotGroup['value']);
            if ($slotDb) {
                $slotDb->order = $slotGroup['order'];
                $slotDb->save();
            }
        }

        // Nach Update State refresh
        $this->loadGroups();
    }

    public function deleteTicket($ticketId)
    {
        $ticket = ServicepointTicket::findOrFail($ticketId);
        $this->authorize('delete', $ticket);
        $ticket->delete();
        $this->loadGroups();
    }

    public function toggleShowDone()
    {
        $this->showDone = !$this->showDone;
    }

    public function render()
    {
        $unreadCount = 0;
        if (class_exists(NotificationsNotice::class)) {
            $unreadCount = NotificationsNotice::unread()
                ->where('user_id', Auth::id())
                ->where('notice_type', 'servicepoint_ticket')
                ->where('noticable_type', (new ServicepointTicket)->getMorphClass())
                ->whereIn('noticable_id', $this->servicepointBoard->tickets()->pluck('id'))
                ->count();
        }

        return view('servicepoint::livewire.board', [
            'unreadCount' => $unreadCount,
            'latestSnapshot' => \Platform\Servicepoint\Models\ServicepointBoardSnapshot::where('servicepoint_board_id', $this->servicepointBoard->id)
                ->orderByDesc('taken_on')
                ->first(),
        ])->layout('platform::layouts.app');
    }
}
