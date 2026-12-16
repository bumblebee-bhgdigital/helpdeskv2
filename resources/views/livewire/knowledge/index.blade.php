<x-ui-page>
    <x-slot name="navbar">
        <x-ui-page-navbar title="Wissensbank" icon="heroicon-o-book-open" />
    </x-slot>

    <x-slot name="actionbar">
        <x-ui-page-actionbar :breadcrumbs="[
            ['label' => 'Helpdesk', 'href' => route('helpdesk.dashboard'), 'icon' => 'home'],
            ['label' => 'Wissensbank'],
        ]" />
    </x-slot>

<div class="flex-1 min-h-0 overflow-y-auto">
<div class="max-w-6xl mx-auto px-4 py-6">
    {{-- Header --}}
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 class="text-xl font-semibold text-gray-900 flex items-center gap-2">
                @svg('heroicon-o-book-open', 'w-6 h-6 text-[#049b5c]')
                Wissensbank
            </h1>
            <p class="text-[13px] text-gray-500 mt-1">
                Wiederverwendbares Lösungswissen, geordnet nach Board → Kategorie.
                Entwürfe zählen nicht als Wissen, bis sie veröffentlicht sind.
            </p>
        </div>
        <div class="flex items-center gap-2 text-[13px]">
            <span class="px-2.5 py-1 rounded-full bg-gray-100 text-gray-700">{{ $counts['total'] }} gesamt</span>
            <span class="px-2.5 py-1 rounded-full bg-emerald-50 text-[#049b5c]">{{ $counts['published'] }} veröffentlicht</span>
            <span class="px-2.5 py-1 rounded-full bg-amber-50 text-amber-700">{{ $counts['drafts'] }} Entwürfe</span>
        </div>
    </div>

    {{-- Filterleiste --}}
    <div class="bg-white rounded-lg border border-gray-200 p-3 mb-5 flex flex-wrap items-center gap-3">
        <div class="relative flex-1 min-w-[220px]">
            @svg('heroicon-o-magnifying-glass', 'w-4 h-4 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2')
            <input type="text" wire:model.live.debounce.400ms="search" placeholder="Suche in Titel, Problem, Lösung…"
                   class="w-full pl-9 pr-3 py-2 text-[13px] rounded-md border border-gray-300 focus:outline-none focus:ring-2 focus:ring-[#049b5c]/20 focus:border-[#049b5c]">
        </div>

        <select wire:model.live="boardFilter" class="text-[13px] rounded-md border border-gray-300 py-2 px-2 focus:border-[#049b5c] focus:ring-[#049b5c]/20">
            <option value="">Alle Boards</option>
            @foreach($boards as $b)
                <option value="{{ $b->id }}">{{ $b->name }}</option>
            @endforeach
        </select>

        <select wire:model.live="categoryFilter" @disabled($categories->isEmpty()) class="text-[13px] rounded-md border border-gray-300 py-2 px-2 focus:border-[#049b5c] focus:ring-[#049b5c]/20 disabled:opacity-50">
            <option value="">Alle Kategorien</option>
            @foreach($categories as $c)
                <option value="{{ $c->id }}">{{ $c->name }}</option>
            @endforeach
        </select>

        <select wire:model.live="statusFilter" class="text-[13px] rounded-md border border-gray-300 py-2 px-2 focus:border-[#049b5c] focus:ring-[#049b5c]/20">
            <option value="all">Alle Status</option>
            <option value="published">Veröffentlicht</option>
            <option value="draft">Entwürfe</option>
        </select>

        @if($boardFilter)
            <a href="{{ route('helpdesk.boards.categories', $boardFilter) }}" wire:navigate
               class="text-[12px] px-3 py-2 rounded-md border border-[#049b5c] text-[#049b5c] hover:bg-emerald-50 inline-flex items-center gap-1.5">
                @svg('heroicon-o-squares-2x2', 'w-4 h-4') Kategorien verwalten
            </a>
        @endif

        @if($boardFilter && $categoryFilter)
            <button wire:click="startCreate" class="text-[12px] px-3 py-2 rounded-md bg-[#049b5c] text-white hover:bg-[#038a52] inline-flex items-center gap-1.5">
                @svg('heroicon-o-plus', 'w-4 h-4') Neuer Eintrag
            </button>
        @endif
    </div>

    {{-- Liste --}}
    <div class="space-y-3">
        @forelse($entries as $entry)
            <div wire:key="entry-{{ $entry->id }}"
                 class="bg-white rounded-lg border {{ $entry->is_published ? 'border-gray-200' : 'border-amber-200 bg-amber-50/30' }} p-4">
                <div class="flex items-start justify-between gap-4">
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2 flex-wrap mb-1">
                            <h3 class="text-[15px] font-semibold text-gray-900 truncate">{{ $entry->title }}</h3>
                            @if($entry->is_published)
                                <span class="text-[10px] font-medium px-1.5 py-0.5 rounded bg-emerald-50 text-[#049b5c] uppercase tracking-wide">Veröffentlicht</span>
                            @else
                                <span class="text-[10px] font-medium px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 uppercase tracking-wide">Entwurf</span>
                            @endif
                            @if($entry->is_ai_generated)
                                <span class="text-[10px] font-medium px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700">✨ KI</span>
                            @endif
                        </div>
                        <div class="flex items-center gap-2 text-[11px] text-gray-400 mb-2 flex-wrap">
                            @if($entry->helpdeskBoard)
                                <span class="inline-flex items-center gap-1">@svg('heroicon-o-rectangle-stack','w-3.5 h-3.5'){{ $entry->helpdeskBoard->name }}</span>
                            @endif
                            @if($entry->category)
                                <span class="text-gray-300">·</span>
                                <span>{{ $entry->category->name }}</span>
                            @endif
                            @if($entry->sourceTicket)
                                <span class="text-gray-300">·</span>
                                <a href="{{ route('helpdesk.tickets.show', $entry->sourceTicket->id) }}" wire:navigate class="hover:text-[#049b5c]">aus Ticket #{{ $entry->sourceTicket->id }}</a>
                            @endif
                        </div>
                        @if($entry->problem)
                            <p class="text-[13px] text-gray-600 line-clamp-2"><span class="font-medium text-gray-500">Problem:</span> {{ \Illuminate\Support\Str::limit(strip_tags($entry->problem), 180) }}</p>
                        @endif
                        @if($entry->solution)
                            <p class="text-[13px] text-gray-600 line-clamp-2 mt-0.5"><span class="font-medium text-gray-500">Lösung:</span> {{ \Illuminate\Support\Str::limit(strip_tags($entry->solution), 180) }}</p>
                        @endif
                        @if(is_array($entry->tags) && count($entry->tags))
                            <div class="flex flex-wrap gap-1 mt-2">
                                @foreach(array_slice($entry->tags, 0, 8) as $tag)
                                    <span class="text-[10px] px-1.5 py-0.5 rounded bg-gray-100 text-gray-500">{{ $tag }}</span>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div class="flex flex-col items-end gap-1.5 flex-shrink-0">
                        <button wire:click="startEdit({{ $entry->id }})" class="text-[12px] px-2.5 py-1 rounded-md border border-gray-300 text-gray-700 hover:bg-gray-50">Bearbeiten</button>
                        @if($entry->is_published)
                            <button wire:click="unpublish({{ $entry->id }})" class="text-[12px] px-2.5 py-1 rounded-md text-amber-700 hover:bg-amber-50">Zurückziehen</button>
                        @else
                            <button wire:click="publish({{ $entry->id }})" class="text-[12px] px-2.5 py-1 rounded-md bg-[#049b5c] text-white hover:bg-[#038a52]">Veröffentlichen</button>
                        @endif
                        <button wire:click="deleteEntry({{ $entry->id }})" wire:confirm="Diesen Wissenseintrag wirklich löschen?" class="text-[12px] px-2.5 py-1 rounded-md text-red-600 hover:bg-red-50">Löschen</button>
                    </div>
                </div>
            </div>
        @empty
            <div class="text-center py-16 bg-white rounded-lg border border-dashed border-gray-300">
                @svg('heroicon-o-book-open', 'w-10 h-10 text-gray-300 mx-auto mb-3')
                <p class="text-[14px] text-gray-500">Noch keine Wissenseinträge für diesen Filter.</p>
                <p class="text-[12px] text-gray-400 mt-1">Wissen entsteht automatisch aus gelösten Tickets oder wird pro Board-Kategorie kuratiert.</p>
            </div>
        @endforelse
    </div>

    <div class="mt-5">
        {{ $entries->links() }}
    </div>

    {{-- Edit-/Erstell-Modal --}}
    @if($editingId || $creating)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" wire:key="edit-modal">
            <div class="bg-white rounded-xl shadow-xl w-full max-w-2xl max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between p-4 border-b border-gray-200">
                    <h2 class="text-[15px] font-semibold text-gray-900">{{ $creating ? 'Neuer Wissenseintrag' : 'Wissenseintrag bearbeiten' }}</h2>
                    <button wire:click="cancelEdit" class="text-gray-400 hover:text-gray-700">@svg('heroicon-o-x-mark','w-5 h-5')</button>
                </div>
                <div class="p-4 space-y-4">
                    <div>
                        <label class="block text-[12px] font-medium text-gray-600 mb-1">Titel</label>
                        <input type="text" wire:model="fTitle" class="w-full px-3 py-2 text-[13px] rounded-md border border-gray-300 focus:border-[#049b5c] focus:ring-2 focus:ring-[#049b5c]/20">
                        @error('fTitle') <span class="text-[11px] text-red-600">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-[12px] font-medium text-gray-600 mb-1">Problem</label>
                        <textarea wire:model="fProblem" rows="2" class="w-full px-3 py-2 text-[13px] rounded-md border border-gray-300 focus:border-[#049b5c] focus:ring-2 focus:ring-[#049b5c]/20"></textarea>
                    </div>
                    <div>
                        <label class="block text-[12px] font-medium text-gray-600 mb-1">Lösung</label>
                        <textarea wire:model="fSolution" rows="3" class="w-full px-3 py-2 text-[13px] rounded-md border border-gray-300 focus:border-[#049b5c] focus:ring-2 focus:ring-[#049b5c]/20"></textarea>
                    </div>
                    <div>
                        <label class="block text-[12px] font-medium text-gray-600 mb-1">Inhalt / Lösungsweg (Markdown)</label>
                        <textarea wire:model="fContent" rows="6" class="w-full px-3 py-2 text-[13px] font-mono rounded-md border border-gray-300 focus:border-[#049b5c] focus:ring-2 focus:ring-[#049b5c]/20"></textarea>
                    </div>
                    <div>
                        <label class="block text-[12px] font-medium text-gray-600 mb-1">Schlagwörter (kommagetrennt)</label>
                        <input type="text" wire:model="fTags" class="w-full px-3 py-2 text-[13px] rounded-md border border-gray-300 focus:border-[#049b5c] focus:ring-2 focus:ring-[#049b5c]/20">
                    </div>
                    <label class="flex items-center gap-2 text-[13px] text-gray-700">
                        <input type="checkbox" wire:model="fPublished" class="rounded border-gray-300 text-[#049b5c] focus:ring-[#049b5c]/20">
                        Veröffentlicht (zählt als belastbares Wissen)
                    </label>
                </div>
                <div class="flex items-center justify-end gap-2 p-4 border-t border-gray-200">
                    <button wire:click="cancelEdit" class="text-[13px] px-3 py-2 rounded-md border border-gray-300 text-gray-700 hover:bg-gray-50">Abbrechen</button>
                    <button wire:click="saveEdit" class="text-[13px] px-3 py-2 rounded-md bg-[#049b5c] text-white hover:bg-[#038a52]">Speichern</button>
                </div>
            </div>
        </div>
    @endif
</div>
</div>
</x-ui-page>
