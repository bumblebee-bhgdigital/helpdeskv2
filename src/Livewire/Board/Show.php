<?php

namespace Platform\Servicepoint\Livewire\Board;

use Livewire\Component;
use Platform\Servicepoint\Models\ServicepointBoard;

/**
 * Board-Seite: Spalten „Backlog / Inbox“, eigene Spalten, „Erledigt“.
 * Tickets kommen in der nächsten Stufe dazu.
 */
class Show extends Component
{
    public ServicepointBoard $board;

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
        return view('servicepoint::livewire.board.show', [
            'slots' => $this->board->slots()->get(),
        ])->layout('platform::layouts.app');
    }
}
