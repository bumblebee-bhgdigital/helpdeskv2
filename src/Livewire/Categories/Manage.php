<?php

namespace Platform\Helpdesk\Livewire\Categories;

use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Platform\Core\Models\User;
use Platform\Helpdesk\Models\HelpdeskBoard;
use Platform\Helpdesk\Models\HelpdeskCategory;
use Platform\Helpdesk\Models\HelpdeskCategoryTemplate;
use Platform\Helpdesk\Models\HelpdeskKnowledgeEntry;

/**
 * Kategorie-Verwaltung eines Boards: gezielte Übernahme aus dem Katalog (kopierend, ADR 0003),
 * eigene Kategorien, und die Schalter auto_send (ADR 0002), web_search_enabled, ki_geeignet +
 * Standardbearbeiter.
 */
class Manage extends Component
{
    public HelpdeskBoard $board;
    public string $newName = '';

    public function mount(HelpdeskBoard $helpdeskBoard): void
    {
        $team = Auth::user()?->currentTeam;
        abort_unless($team && $helpdeskBoard->team_id === $team->id, 403);
        $this->board = $helpdeskBoard;
    }

    public function adoptTemplate(int $templateId): void
    {
        $tpl = HelpdeskCategoryTemplate::findOrFail($templateId);

        // Bereits übernommen? (per template_key auf diesem Board)
        $exists = HelpdeskCategory::where('helpdesk_board_id', $this->board->id)
            ->where('template_key', $tpl->key)
            ->exists();
        if ($exists) {
            return;
        }

        $category = HelpdeskCategory::create([
            'helpdesk_board_id' => $this->board->id,
            'team_id' => $this->board->team_id,
            'template_key' => $tpl->key,
            'name' => $tpl->name,
            'description' => $tpl->description,
            'keywords' => $tpl->keywords,
            'komplexitaet_default' => $tpl->komplexitaet_default,
            'ki_geeignet' => (bool) $tpl->ki_geeignet_default,
            'order' => $tpl->order,
        ]);

        // Kuratierte Wissensvorlage als veröffentlichte Startkopie übernehmen
        if (filled($tpl->default_content)) {
            HelpdeskKnowledgeEntry::create([
                'helpdesk_category_id' => $category->id,
                'helpdesk_board_id' => $this->board->id,
                'team_id' => $this->board->team_id,
                'title' => $tpl->name,
                'problem' => 'Kuratierte Wissensvorlage: ' . $tpl->name,
                'solution' => '',
                'content' => $tpl->default_content,
                'is_published' => true,
                'is_ai_generated' => false,
            ]);
        }
    }

    public function createCustom(): void
    {
        $name = trim($this->newName);
        if ($name === '') {
            return;
        }
        HelpdeskCategory::create([
            'helpdesk_board_id' => $this->board->id,
            'team_id' => $this->board->team_id,
            'name' => $name,
            'ki_geeignet' => false,
            'order' => 99,
        ]);
        $this->newName = '';
    }

    public function toggle(int $categoryId, string $field): void
    {
        if (! in_array($field, ['ki_geeignet', 'auto_send', 'web_search_enabled'], true)) {
            return;
        }
        $category = $this->boardCategory($categoryId);
        $category->update([$field => ! $category->{$field}]);
    }

    public function setAssignee(int $categoryId, ?string $userId): void
    {
        $category = $this->boardCategory($categoryId);
        $category->update(['default_assignee_user_id' => $userId ? (int) $userId : null]);
    }

    public function deleteCategory(int $categoryId): void
    {
        $this->boardCategory($categoryId)->delete();
    }

    private function boardCategory(int $categoryId): HelpdeskCategory
    {
        return HelpdeskCategory::where('helpdesk_board_id', $this->board->id)->findOrFail($categoryId);
    }

    public function render()
    {
        $categories = HelpdeskCategory::where('helpdesk_board_id', $this->board->id)
            ->with('defaultAssignee:id,name')
            ->orderBy('order')->orderBy('name')
            ->get();

        $adoptedKeys = $categories->pluck('template_key')->filter()->all();

        $available = HelpdeskCategoryTemplate::query()
            ->when($this->board->team_id, fn ($q) => $q->where(fn ($qq) => $qq->where('team_id', $this->board->team_id)->orWhereNull('team_id')))
            ->whereNotIn('key', $adoptedKeys)
            ->orderBy('order')
            ->get();

        $teamUsers = User::whereHas('teams', fn ($q) => $q->where('teams.id', $this->board->team_id))
            ->orderBy('name')->get(['id', 'name']);

        return view('helpdesk::livewire.categories.manage', [
            'categories' => $categories,
            'available' => $available,
            'teamUsers' => $teamUsers,
        ])->layout('platform::layouts.app');
    }
}
