<?php

namespace Platform\Servicepoint\Livewire\Settings;

use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Platform\Servicepoint\Models\ServicepointTicketEscalationLevel;
use Platform\Servicepoint\Models\ServicepointTicketPriority;
use Platform\Servicepoint\Models\ServicepointTicketStoryPoint;

/**
 * Servicepoint-Einstellungen: pflegt die Lookups (Prioritäten, Story Points,
 * Eskalationsstufen), die früher harte Enums waren. Team-bezogen; beim ersten
 * Öffnen werden die Standardwerte angelegt.
 */
class Index extends Component
{
    public string $section = 'overview';

    /** Formularzustand (anlegen & bearbeiten). */
    public ?int $editingId = null;
    public string $code = '';
    public string $label = '';
    public string $variant = 'neutral';   // nur Prioritäten
    public ?int $points = null;           // nur Story Points
    public string $color = 'faint';       // nur Eskalationsstufen
    public ?int $threshold = null;        // nur Eskalationsstufen

    public const SECTIONS = ['overview', 'priorities', 'story-points', 'escalation-levels'];

    /** Standardwerte pro Lookup (beim ersten Öffnen, danach frei änderbar). */
    public const DEFAULTS = [
        'priorities' => [
            ['code' => 'low', 'label' => 'Niedrig', 'variant' => 'neutral', 'is_default' => false],
            ['code' => 'normal', 'label' => 'Normal', 'variant' => 'info', 'is_default' => true],
            ['code' => 'high', 'label' => 'Hoch', 'variant' => 'danger', 'is_default' => false],
        ],
        'story-points' => [
            ['code' => 'xs', 'label' => 'XS', 'points' => 1, 'is_default' => false],
            ['code' => 's', 'label' => 'S', 'points' => 2, 'is_default' => false],
            ['code' => 'm', 'label' => 'M', 'points' => 3, 'is_default' => true],
            ['code' => 'l', 'label' => 'L', 'points' => 5, 'is_default' => false],
            ['code' => 'xl', 'label' => 'XL', 'points' => 8, 'is_default' => false],
            ['code' => 'xxl', 'label' => 'XXL', 'points' => 13, 'is_default' => false],
        ],
        'escalation-levels' => [
            ['code' => 'none', 'label' => 'Keine', 'color' => 'faint', 'threshold_percent' => null, 'is_default' => true],
            ['code' => 'warning', 'label' => 'Warnung', 'color' => 'warning', 'threshold_percent' => 80, 'is_default' => false],
            ['code' => 'escalated', 'label' => 'Eskaliert', 'color' => 'danger', 'threshold_percent' => 100, 'is_default' => false],
            ['code' => 'critical', 'label' => 'Kritisch', 'color' => 'danger', 'threshold_percent' => 200, 'is_default' => false],
            ['code' => 'urgent', 'label' => 'Dringend', 'color' => 'danger', 'threshold_percent' => 300, 'is_default' => false],
        ],
    ];

    public function mount(?string $section = null): void
    {
        $this->section = in_array($section, self::SECTIONS, true) ? $section : 'overview';
        $this->seedDefaults();
    }

    protected function teamId(): ?int
    {
        return Auth::user()?->currentTeam?->id;
    }

    /** Modellklasse zur aktuellen (oder gegebenen) Sektion. */
    protected function modelFor(string $section): ?string
    {
        return match ($section) {
            'priorities' => ServicepointTicketPriority::class,
            'story-points' => ServicepointTicketStoryPoint::class,
            'escalation-levels' => ServicepointTicketEscalationLevel::class,
            default => null,
        };
    }

    /** Legt die Standardwerte an, wenn das Team für ein Lookup noch keine eigenen hat. */
    protected function seedDefaults(): void
    {
        $teamId = $this->teamId();
        if (! $teamId) {
            return;
        }

        foreach (self::DEFAULTS as $section => $rows) {
            $model = $this->modelFor($section);
            if ($model::where('team_id', $teamId)->exists()) {
                continue;
            }
            foreach ($rows as $i => $row) {
                $model::create(array_merge($row, [
                    'team_id' => $teamId,
                    'sort_order' => ($i + 1) * 10,
                    'is_active' => true,
                ]));
            }
        }
    }

    // ── CRUD ──────────────────────────────────────────────────

    public function startNew(): void
    {
        $this->resetForm();
    }

    public function edit(int $id): void
    {
        $row = $this->modelFor($this->section)::where('team_id', $this->teamId())->findOrFail($id);

        $this->editingId = $row->id;
        $this->code = $row->code;
        $this->label = $row->label;
        $this->variant = $row->variant ?? 'neutral';
        $this->points = $row->points ?? null;
        $this->color = $row->color ?? 'faint';
        $this->threshold = $row->threshold_percent ?? null;
        $this->resetValidation();
    }

    public function save(): void
    {
        $model = $this->modelFor($this->section);
        abort_if(! $model || ! $this->teamId(), 403);

        $data = $this->validate($this->rules(), [], $this->attributes());

        $payload = [
            'code' => trim($this->code),
            'label' => trim($this->label),
        ];
        if ($this->section === 'priorities') {
            $payload['variant'] = $this->variant;
        } elseif ($this->section === 'story-points') {
            $payload['points'] = (int) $this->points;
        } elseif ($this->section === 'escalation-levels') {
            $payload['color'] = $this->color;
            $payload['threshold_percent'] = $this->threshold !== null && $this->threshold !== '' ? (int) $this->threshold : null;
        }

        if ($this->editingId) {
            $model::where('team_id', $this->teamId())->whereKey($this->editingId)->first()?->update($payload);
        } else {
            $payload['team_id'] = $this->teamId();
            $payload['sort_order'] = ((int) $model::where('team_id', $this->teamId())->max('sort_order')) + 10;
            $payload['is_active'] = true;
            $model::create($payload);
        }

        $this->resetForm();
    }

    public function toggleActive(int $id): void
    {
        $row = $this->modelFor($this->section)::where('team_id', $this->teamId())->find($id);
        $row?->update(['is_active' => ! $row->is_active]);
    }

    public function delete(int $id): void
    {
        // Tickets behalten ihren Wert nicht zwingend: FK ist nullOnDelete → Feld wird NULL.
        $this->modelFor($this->section)::where('team_id', $this->teamId())->whereKey($id)->delete();
        if ($this->editingId === $id) {
            $this->resetForm();
        }
    }

    public function moveUp(int $id): void
    {
        $this->swap($id, 'up');
    }

    public function moveDown(int $id): void
    {
        $this->swap($id, 'down');
    }

    protected function swap(int $id, string $direction): void
    {
        $rows = $this->modelFor($this->section)::where('team_id', $this->teamId())
            ->orderBy('sort_order')->orderBy('id')->get();
        $index = $rows->search(fn ($r) => $r->id === $id);
        if ($index === false) {
            return;
        }
        $neighbour = $direction === 'up' ? $index - 1 : $index + 1;
        if ($neighbour < 0 || $neighbour >= $rows->count()) {
            return;
        }

        $a = $rows[$index];
        $b = $rows[$neighbour];
        $ao = $a->sort_order;
        $bo = $b->sort_order;
        if ($ao === $bo) {
            $bo = $direction === 'up' ? $ao - 1 : $ao + 1;
        }
        $a->update(['sort_order' => $bo]);
        $b->update(['sort_order' => $ao]);
    }

    protected function resetForm(): void
    {
        $this->editingId = null;
        $this->code = '';
        $this->label = '';
        $this->variant = 'neutral';
        $this->points = null;
        $this->color = 'faint';
        $this->threshold = null;
        $this->resetValidation();
    }

    protected function rules(): array
    {
        $rules = [
            'code' => 'required|string|max:64',
            'label' => 'required|string|max:255',
        ];
        if ($this->section === 'priorities') {
            $rules['variant'] = 'required|string|max:32';
        } elseif ($this->section === 'story-points') {
            $rules['points'] = 'required|integer|min:0|max:999';
        } elseif ($this->section === 'escalation-levels') {
            $rules['color'] = 'required|string|max:32';
            $rules['threshold'] = 'nullable|integer|min:0|max:1000';
        }

        return $rules;
    }

    protected function attributes(): array
    {
        return [
            'code' => 'Code',
            'label' => 'Bezeichnung',
            'variant' => 'Badge-Variante',
            'points' => 'Punkte',
            'color' => 'Farbe',
            'threshold' => 'Schwelle (%)',
        ];
    }

    public function render()
    {
        $teamId = $this->teamId();
        $data = ['section' => $this->section];

        if ($model = $this->modelFor($this->section)) {
            $data['rows'] = $model::where('team_id', $teamId)->orderBy('sort_order')->orderBy('id')->get();
        }

        $data['counts'] = [
            'priorities' => ServicepointTicketPriority::where('team_id', $teamId)->count(),
            'story-points' => ServicepointTicketStoryPoint::where('team_id', $teamId)->count(),
            'escalation-levels' => ServicepointTicketEscalationLevel::where('team_id', $teamId)->count(),
        ];

        return view('servicepoint::livewire.settings.index', $data)->layout('platform::layouts.app');
    }
}
