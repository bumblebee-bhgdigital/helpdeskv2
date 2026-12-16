<?php

namespace Platform\Helpdesk\Livewire\Knowledge;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\WithPagination;
use Platform\Helpdesk\Models\HelpdeskBoard;
use Platform\Helpdesk\Models\HelpdeskCategory;
use Platform\Helpdesk\Models\HelpdeskKnowledgeEntry;

/**
 * Globale Wissensbank ("Segment") — team-weit, geordnet nach Board → Kategorie.
 * Entwürfe sind sichtbar, aber klar abgesetzt; sie zählen nicht als Wissen (KI-Retrieval nutzt nur
 * veröffentlichte Einträge, siehe TicketAiService::guidelineContent()).
 */
class Index extends Component
{
    use WithPagination;

    public ?int $boardFilter = null;
    public ?int $categoryFilter = null;
    public string $statusFilter = 'all'; // all|published|draft
    public string $search = '';

    // Edit-Modal
    public ?int $editingId = null;
    public bool $creating = false;
    public string $fTitle = '';
    public string $fProblem = '';
    public string $fSolution = '';
    public string $fTags = '';
    public string $fContent = '';
    public bool $fPublished = true;

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatedBoardFilter(): void
    {
        $this->categoryFilter = null;
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedCategoryFilter(): void
    {
        $this->resetPage();
    }

    public function startCreate(): void
    {
        if (! $this->boardFilter || ! $this->categoryFilter) {
            return; // neue Einträge brauchen Board + Kategorie
        }
        $this->reset(['editingId', 'fTitle', 'fProblem', 'fSolution', 'fTags', 'fContent']);
        $this->creating = true;
        $this->fPublished = true;
    }

    public function startEdit(int $id): void
    {
        $entry = HelpdeskKnowledgeEntry::findOrFail($id);
        Gate::authorize('view', $entry);

        $this->editingId = $entry->id;
        $this->fTitle = (string) $entry->title;
        $this->fProblem = (string) $entry->problem;
        $this->fSolution = (string) $entry->solution;
        $this->fTags = is_array($entry->tags) ? implode(', ', $entry->tags) : '';
        $this->fContent = (string) $entry->content;
        $this->fPublished = (bool) $entry->is_published;
    }

    public function saveEdit(): void
    {
        $this->validate([
            'fTitle' => 'required|string|max:255',
            'fProblem' => 'nullable|string',
            'fSolution' => 'nullable|string',
            'fContent' => 'nullable|string',
        ]);

        $payload = [
            'title' => trim($this->fTitle),
            'problem' => $this->fProblem,
            'solution' => $this->fSolution,
            'content' => $this->fContent,
            'tags' => $this->parseTags($this->fTags),
            'is_published' => $this->fPublished,
        ];

        if ($this->creating) {
            if (! $this->boardFilter || ! $this->categoryFilter) {
                return;
            }
            Gate::authorize('create', HelpdeskKnowledgeEntry::class);
            $team = Auth::user()?->currentTeam;
            HelpdeskKnowledgeEntry::create(array_merge($payload, [
                'helpdesk_board_id' => $this->boardFilter,
                'helpdesk_category_id' => $this->categoryFilter,
                'team_id' => $team?->id,
                'is_ai_generated' => false,
            ]));
        } elseif ($this->editingId) {
            $entry = HelpdeskKnowledgeEntry::findOrFail($this->editingId);
            Gate::authorize('update', $entry);
            $entry->update($payload);
        } else {
            return;
        }

        $this->cancelEdit();
        $this->dispatch('knowledge-saved');
    }

    public function cancelEdit(): void
    {
        $this->reset(['editingId', 'creating', 'fTitle', 'fProblem', 'fSolution', 'fTags', 'fContent', 'fPublished']);
        $this->fPublished = true;
    }

    public function publish(int $id): void
    {
        $entry = HelpdeskKnowledgeEntry::findOrFail($id);
        Gate::authorize('update', $entry);
        $entry->update(['is_published' => true]);
    }

    public function unpublish(int $id): void
    {
        $entry = HelpdeskKnowledgeEntry::findOrFail($id);
        Gate::authorize('update', $entry);
        $entry->update(['is_published' => false]);
    }

    public function deleteEntry(int $id): void
    {
        $entry = HelpdeskKnowledgeEntry::findOrFail($id);
        Gate::authorize('delete', $entry);
        $entry->delete();
    }

    private function parseTags(string $raw): ?array
    {
        $tags = array_values(array_filter(array_map('trim', explode(',', $raw)), fn ($t) => $t !== ''));
        return $tags ?: null;
    }

    public function render()
    {
        $team = Auth::user()?->currentTeam;
        $teamId = $team?->id;

        $boards = HelpdeskBoard::where('team_id', $teamId)->orderBy('name')->get(['id', 'name']);
        $categories = $this->boardFilter
            ? HelpdeskCategory::where('helpdesk_board_id', $this->boardFilter)->orderBy('order')->get(['id', 'name'])
            : collect();

        $query = HelpdeskKnowledgeEntry::query()
            ->with(['helpdeskBoard:id,name', 'category:id,name', 'sourceTicket:id,title'])
            ->where('team_id', $teamId);

        if ($this->boardFilter) {
            $query->where('helpdesk_board_id', $this->boardFilter);
        }
        if ($this->categoryFilter) {
            $query->where('helpdesk_category_id', $this->categoryFilter);
        }
        if ($this->statusFilter === 'published') {
            $query->where('is_published', true);
        } elseif ($this->statusFilter === 'draft') {
            $query->where('is_published', false);
        }
        if (trim($this->search) !== '') {
            $s = '%' . trim($this->search) . '%';
            $query->where(function ($q) use ($s) {
                $q->where('title', 'LIKE', $s)
                    ->orWhere('problem', 'LIKE', $s)
                    ->orWhere('solution', 'LIKE', $s)
                    ->orWhere('content', 'LIKE', $s);
            });
        }

        $entries = $query->orderByDesc('updated_at')->paginate(12);

        $counts = [
            'total' => HelpdeskKnowledgeEntry::where('team_id', $teamId)->count(),
            'published' => HelpdeskKnowledgeEntry::where('team_id', $teamId)->where('is_published', true)->count(),
            'drafts' => HelpdeskKnowledgeEntry::where('team_id', $teamId)->where('is_published', false)->count(),
        ];

        return view('helpdesk::livewire.knowledge.index', [
            'entries' => $entries,
            'boards' => $boards,
            'categories' => $categories,
            'counts' => $counts,
        ])->layout('platform::layouts.app');
    }
}
