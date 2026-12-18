<?php

namespace Platform\Servicepoint\Livewire\Ticket;

use Illuminate\Support\Carbon;
use Livewire\Component;
use Platform\Servicepoint\Models\ServicepointTicket;
use Platform\Servicepoint\Models\ServicepointTicketPriority;
use Platform\Servicepoint\Models\ServicepointTicketStoryPoint;

/**
 * Ticket-Seite.
 *
 * Echt (persistiert): Eigenschaften (Titel, Priorität, Story Points, Bearbeiter,
 * Fälligkeit), Status (offen/erledigt), Löschen und die Definition of Done.
 *
 * Shell (nur Oberfläche): der E-Mail-Verlauf samt Antworten / Weiterleiten /
 * Zusammenführen – dafür fehlt noch ein Posteingang/Inbound-Mail-Backend
 * (eigenes Thema, CRM-Comms). Es wird dort nichts gespeichert oder gesendet.
 */
class Show extends Component
{
    public ServicepointTicket $ticket;

    // Editierbare Eigenschaften
    public string $title = '';
    public ?int $priorityId = null;
    public ?int $storyPointId = null;
    public ?int $assigneeId = null;
    public ?string $dueDate = null;

    /** Definition of Done: Liste aus ['label' => string, 'checked' => bool]. */
    public array $dod = [];
    public string $dodInput = '';

    public bool $confirmDelete = false;

    public function mount(int $ticket): void
    {
        $model = ServicepointTicket::with(['priority', 'storyPoint', 'userInCharge'])->findOrFail($ticket);
        abort_unless($model->team_id === auth()->user()?->currentTeam?->id, 404);

        $this->ticket = $model;
        $this->fill([
            'title' => $model->title,
            'priorityId' => $model->servicepoint_ticket_priority_id,
            'storyPointId' => $model->servicepoint_ticket_story_point_id,
            'assigneeId' => $model->user_in_charge_id,
            'dueDate' => $model->due_date?->format('Y-m-d'),
        ]);
        $this->dod = $this->normalizeDod($model->dod ?? []);
    }

    /** Alte/neue DoD-Form auf ['label'=>, 'checked'=>] bringen. */
    protected function normalizeDod(array $items): array
    {
        return collect($items)->map(function ($item) {
            if (isset($item['label'])) {
                return ['label' => (string) $item['label'], 'checked' => (bool) ($item['checked'] ?? false)];
            }
            // Altformat [label, bool]
            return ['label' => (string) ($item[0] ?? ''), 'checked' => (bool) ($item[1] ?? false)];
        })->filter(fn ($i) => $i['label'] !== '')->values()->all();
    }

    public function save(): void
    {
        $data = $this->validate([
            'title' => 'required|string|max:255',
            'priorityId' => 'nullable|integer',
            'storyPointId' => 'nullable|integer',
            'assigneeId' => 'nullable|integer',
            'dueDate' => 'nullable|date',
        ], [], ['title' => 'Ticket-Titel', 'dueDate' => 'Fälligkeitsdatum']);

        $this->ticket->update([
            'title' => trim($data['title']),
            'servicepoint_ticket_priority_id' => $data['priorityId'] ?: null,
            'servicepoint_ticket_story_point_id' => $data['storyPointId'] ?: null,
            'user_in_charge_id' => $data['assigneeId'] ?: null,
            'due_date' => $data['dueDate'] ?: null,
        ]);
        $this->ticket->refresh()->load(['priority', 'storyPoint', 'userInCharge']);

        $this->dispatch('sp-saved');
    }

    public function toggleDone(): void
    {
        $this->ticket->update([
            'is_done' => ! $this->ticket->is_done,
            'done_at' => ! $this->ticket->is_done ? now() : null,
        ]);
        $this->ticket->refresh();
    }

    public function deleteTicket()
    {
        $boardId = $this->ticket->servicepoint_board_id;
        $this->ticket->delete();

        return $boardId
            ? $this->redirectRoute('servicepoint.boards.show', $boardId, navigate: true)
            : $this->redirectRoute('servicepoint.my-tickets', navigate: true);
    }

    // ── Definition of Done (persistiert) ──────────────────────

    public function addDod(): void
    {
        $label = trim($this->dodInput);
        if ($label === '') {
            return;
        }
        $this->dod[] = ['label' => $label, 'checked' => false];
        $this->dodInput = '';
        $this->persistDod();
    }

    public function toggleDod(int $index): void
    {
        if (isset($this->dod[$index])) {
            $this->dod[$index]['checked'] = ! $this->dod[$index]['checked'];
            $this->persistDod();
        }
    }

    public function removeDod(int $index): void
    {
        if (isset($this->dod[$index])) {
            array_splice($this->dod, $index, 1);
            $this->persistDod();
        }
    }

    protected function persistDod(): void
    {
        $this->ticket->update(['dod' => array_values($this->dod)]);
    }

    public function render()
    {
        $teamId = auth()->user()?->currentTeam?->id;

        $created = $this->ticket->created_at?->translatedFormat('d.m.Y, H:i');
        $updated = $this->ticket->updated_at?->translatedFormat('d.m.Y, H:i');

        // Synthetische erste Nachricht aus Beschreibung + Absender (Shell, kein Posteingang).
        $messages = [[
            'in' => true,
            'day' => $this->ticket->created_at?->translatedFormat('l, j. F') ?? 'Heute',
            'time' => $created ?? '–',
            'from' => $this->ticket->contact_email ?: 'unbekannt',
            'to' => 'support',
            'subject' => $this->ticket->title,
            'body' => $this->ticket->description ?: '(keine Beschreibung)',
            'image' => null,
            'after' => null,
            'files' => [],
            'signature' => $this->ticket->contact_name,
            'sigBig' => false,
            'quote' => null,
        ]];

        // Zusammenführen-Kandidaten: andere echte Tickets des Teams.
        $others = ServicepointTicket::forTeamOf(auth()->user())
            ->where('id', '!=', $this->ticket->id)
            ->orderByDesc('id')->limit(20)->get();

        $mergeCandidates = $others->map(fn ($t) => [
            'id' => $t->id,
            'title' => $t->title,
            'contact' => $t->contact_name ?: '—',
            'mails' => 1,
            'same' => $t->contact_email && $t->contact_email === $this->ticket->contact_email,
            'done' => (bool) $t->is_done,
        ])->values()->all();

        $teamUsers = auth()->user()?->currentTeam?->users()->orderBy('name')->get() ?? collect();

        return view('servicepoint::livewire.ticket.show', [
            'messages' => $messages,
            'mergeCandidates' => $mergeCandidates,
            'addressBook' => $others->filter(fn ($t) => $t->contact_email)
                ->map(fn ($t) => [$t->contact_name ?: $t->contact_email, $t->contact_email])
                ->unique(fn ($row) => $row[1])->values()->all(),
            'priorities' => ServicepointTicketPriority::where('team_id', $teamId)->where('is_active', true)->orderBy('sort_order')->get(),
            'storyPoints' => ServicepointTicketStoryPoint::where('team_id', $teamId)->where('is_active', true)->orderBy('sort_order')->get(),
            'teamUsers' => $teamUsers,
            'created' => $created,
            'updated' => $updated,
        ])->layout('platform::layouts.app');
    }
}
