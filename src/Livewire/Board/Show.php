<?php

namespace Platform\Servicepoint\Livewire\Board;

use Livewire\Component;
use Platform\Servicepoint\Models\ServicepointBoard;
use Platform\Servicepoint\Support\DemoTickets;

/**
 * Board-Seite: Spalten „Backlog / Inbox“, eigene Spalten, „Erledigt“.
 * Tickets sind vorerst Beispieldaten (nur UI, siehe DemoTickets).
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

    public function render()
    {
        $slots = $this->board->slots()->get();
        $columns = DemoTickets::forColumns($slots->count());
        $all = DemoTickets::all();
        $open = array_filter($all, fn ($t) => $t['column'] !== 'done');

        return view('servicepoint::livewire.board.show', [
            'slots' => $slots->values(),
            'columns' => $columns,
            'stats' => [
                'Offen' => count($open),
                'Erledigt' => count($all) - count($open),
                'SP offen' => array_sum(array_map(fn ($t) => DemoTickets::STORY_POINTS[$t['sp']] ?? 0, $open)),
                'Eskaliert' => count(array_filter($open, fn ($t) => $t['escalated'])),
            ],
        ])->layout('platform::layouts.app');
    }
}
