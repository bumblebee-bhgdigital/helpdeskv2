<?php

namespace Platform\Servicepoint\Livewire\Board;

use Livewire\Component;
use Platform\Servicepoint\Models\ServicepointBoard;
use Platform\Servicepoint\Models\ServicepointTicket;
use Platform\Servicepoint\Models\ServicepointTicketPriority;
use Platform\Servicepoint\Models\ServicepointTicketStoryPoint;

/**
 * Board-Seite: Spalten „Backlog / Inbox“, eigene Spalten, „Erledigt“.
 * Tickets sind jetzt echt (ServicepointTicket), gruppiert nach Slot.
 */
class Show extends Component
{
    public ServicepointBoard $board;

    /** Spalte „Erledigt“ einblenden (nur Ansicht). */
    public bool $showDone = false;

    // Board-Einstellungen
    public bool $showSettings = false;
    public bool $confirmDelete = false;
    public string $name = '';
    public string $description = '';

    // Spalten-Einstellungen
    public bool $showSlot = false;
    public ?int $slotId = null;
    public string $slotName = '';

    // Neues Ticket
    public bool $showNewTicket = false;
    public ?int $newTicketSlotId = null;
    public string $ticketTitle = '';
    public string $ticketDescription = '';
    public string $ticketContactName = '';
    public string $ticketContactEmail = '';
    public ?int $ticketPriorityId = null;
    public ?int $ticketStoryPointId = null;

    public function mount(ServicepointBoard $board): void
    {
        abort_unless($board->belongsToTeamOf(auth()->user()), 404);

        $this->board = $board;
        $this->fillSettings();
        // Frisch angelegt: gleich den Namen vergeben lassen
        $this->showSettings = session('servicepoint.board-neu') === $board->id;
    }

    protected function fillSettings(): void
    {
        $this->name = $this->board->name;
        $this->description = (string) $this->board->description;
        $this->confirmDelete = false;
        $this->resetValidation();
    }

    public function openSettings(): void
    {
        $this->fillSettings();
        $this->showSettings = true;
    }

    public function saveSettings(): void
    {
        $data = $this->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:5000',
        ], [], ['name' => 'Board-Name', 'description' => 'Beschreibung']);

        $this->board->update([
            'name' => trim($data['name']),
            'description' => trim((string) $data['description']) ?: null,
        ]);
        $this->showSettings = false;
        $this->dispatch('servicepoint-boards-changed');
    }

    public function deleteBoard()
    {
        $this->board->delete();

        return $this->redirectRoute('servicepoint.dashboard', navigate: true);
    }

    public function addSlot(): void
    {
        $slot = $this->board->slots()->create([
            'name' => 'Neue Spalte',
            'order' => (int) $this->board->slots()->max('order') + 1,
        ]);
        $this->openSlot($slot->id);
    }

    public function openSlot(int $id): void
    {
        $slot = $this->board->slots()->findOrFail($id);
        $this->slotId = $slot->id;
        $this->slotName = $slot->name;
        $this->resetValidation();
        $this->showSlot = true;
    }

    public function saveSlot(): void
    {
        $this->validate(['slotName' => 'required|string|max:255'], [], ['slotName' => 'Name']);
        $this->board->slots()->findOrFail($this->slotId)->update(['name' => trim($this->slotName)]);
        $this->showSlot = false;
    }

    public function deleteSlot(): void
    {
        $this->board->slots()->findOrFail($this->slotId)->delete();
        $this->showSlot = false;
    }

    // ── Neues Ticket ──────────────────────────────────────────

    /** Öffnet das Anlegen-Fenster für eine Spalte (null = Backlog). */
    public function openNewTicket(?int $slotId = null): void
    {
        // Slot gehört zu diesem Board? (null = Backlog ist immer ok)
        if ($slotId !== null) {
            abort_unless($this->board->slots()->whereKey($slotId)->exists(), 404);
        }

        $this->reset(['ticketTitle', 'ticketDescription', 'ticketContactName', 'ticketContactEmail', 'ticketPriorityId', 'ticketStoryPointId']);
        $this->newTicketSlotId = $slotId;
        $this->ticketPriorityId = $this->defaultPriorityId();
        $this->resetValidation();
        $this->showNewTicket = true;
    }

    public function createTicket(): void
    {
        $data = $this->validate([
            'ticketTitle' => 'required|string|max:255',
            'ticketDescription' => 'nullable|string|max:10000',
            'ticketContactName' => 'nullable|string|max:255',
            'ticketContactEmail' => 'nullable|email|max:255',
            'ticketPriorityId' => 'nullable|integer',
            'ticketStoryPointId' => 'nullable|integer',
        ], [], [
            'ticketTitle' => 'Titel',
            'ticketContactEmail' => 'Absender-E-Mail',
        ]);

        ServicepointTicket::create([
            'servicepoint_board_id' => $this->board->id,
            'servicepoint_board_slot_id' => $this->newTicketSlotId,
            'servicepoint_ticket_priority_id' => $data['ticketPriorityId'] ?: null,
            'servicepoint_ticket_story_point_id' => $data['ticketStoryPointId'] ?: null,
            'title' => trim($data['ticketTitle']),
            'description' => trim((string) $data['ticketDescription']) ?: null,
            'contact_name' => trim((string) $data['ticketContactName']) ?: null,
            'contact_email' => trim((string) $data['ticketContactEmail']) ?: null,
            'order' => (int) ServicepointTicket::where('servicepoint_board_id', $this->board->id)->max('order') + 1,
        ]);

        $this->showNewTicket = false;
    }

    protected function defaultPriorityId(): ?int
    {
        $teamId = auth()->user()?->currentTeam?->id;

        return ServicepointTicketPriority::where('team_id', $teamId)
            ->orderByDesc('is_default')->orderBy('sort_order')->value('id');
    }

    public function render()
    {
        $slots = $this->board->slots()->get();

        // Slot-ID → Position (Reihenfolge wie in der Ansicht)
        $slotIndex = $slots->values()->mapWithKeys(fn ($slot, $i) => [$slot->id => $i]);

        $tickets = ServicepointTicket::where('servicepoint_board_id', $this->board->id)
            ->with(['priority', 'storyPoint', 'userInCharge'])
            ->orderBy('slot_order')->orderBy('order')->orderByDesc('id')
            ->get();

        $columns = ['backlog' => collect(), 'slots' => [], 'done' => collect()];
        foreach ($slots as $i => $slot) {
            $columns['slots'][$i] = collect();
        }

        foreach ($tickets as $ticket) {
            if ($ticket->is_done) {
                $columns['done']->push($ticket);
            } elseif ($ticket->servicepoint_board_slot_id !== null && $slotIndex->has($ticket->servicepoint_board_slot_id)) {
                $columns['slots'][$slotIndex[$ticket->servicepoint_board_slot_id]]->push($ticket);
            } else {
                $columns['backlog']->push($ticket);
            }
        }

        $open = $tickets->where('is_done', false);
        $teamId = auth()->user()?->currentTeam?->id;

        return view('servicepoint::livewire.board.show', [
            'slots' => $slots->values(),
            'columns' => $columns,
            'stats' => [
                'Offen' => $open->count(),
                'Erledigt' => $tickets->count() - $open->count(),
                'SP offen' => $open->sum(fn ($t) => $t->storyPoint?->points ?? 0),
                'Eskaliert' => $open->where('is_escalated', true)->count(),
            ],
            'priorities' => ServicepointTicketPriority::where('team_id', $teamId)->where('is_active', true)->orderBy('sort_order')->get(),
            'storyPoints' => ServicepointTicketStoryPoint::where('team_id', $teamId)->where('is_active', true)->orderBy('sort_order')->get(),
        ])->layout('platform::layouts.app');
    }
}
