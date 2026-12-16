<x-ui-page>
    <x-slot name="navbar">
        <x-ui-page-navbar :title="'Kategorien — ' . $board->name" icon="heroicon-o-squares-2x2" />
    </x-slot>

    <x-slot name="actionbar">
        <x-ui-page-actionbar :breadcrumbs="[
            ['label' => 'Helpdesk', 'href' => route('helpdesk.dashboard'), 'icon' => 'home'],
            ['label' => $board->name, 'href' => route('helpdesk.boards.show', $board)],
            ['label' => 'Kategorien'],
        ]" />
    </x-slot>

<div class="flex-1 min-h-0 overflow-y-auto">
<div class="max-w-5xl mx-auto px-4 py-6">
    <div class="mb-6">
        <a href="{{ route('helpdesk.boards.show', $board) }}" wire:navigate class="text-[12px] text-gray-400 hover:text-[#049b5c] inline-flex items-center gap-1">
            @svg('heroicon-o-arrow-left','w-3.5 h-3.5') zurück zum Board
        </a>
        <h1 class="text-xl font-semibold text-gray-900 mt-1">Kategorien — {{ $board->name }}</h1>
        <p class="text-[13px] text-gray-500 mt-1">
            Die KI ordnet eingehende Tickets in diese Kategorien ein und leitet daraus DoD &amp; Antwort ab.
            <strong>auto_send</strong> schaltet die Vollautomatik pro Kategorie scharf (Default: Entwurf mit Freigabe).
        </p>
    </div>

    {{-- Aktive Kategorien --}}
    <div class="bg-white rounded-lg border border-gray-200 mb-6">
        <div class="px-4 py-3 border-b border-gray-200 text-[13px] font-semibold text-gray-900">Aktive Kategorien ({{ $categories->count() }})</div>
        @forelse($categories as $c)
            <div wire:key="cat-{{ $c->id }}" class="px-4 py-3 border-b border-gray-100 last:border-0 flex items-center gap-4 flex-wrap">
                <div class="min-w-[180px] flex-1">
                    <div class="text-[14px] font-medium text-gray-900">{{ $c->name }}</div>
                    <div class="text-[11px] text-gray-400">
                        {{ $c->komplexitaet_default ?: '—' }}
                        @if($c->template_key) · aus Katalog @else · eigene @endif
                    </div>
                </div>

                {{-- Toggles --}}
                <div class="flex items-center gap-3 text-[12px]">
                    @foreach(['ki_geeignet' => 'KI-geeignet', 'auto_send' => 'auto_send', 'web_search_enabled' => 'Web-Suche'] as $field => $label)
                        <button wire:click="toggle({{ $c->id }}, '{{ $field }}')"
                                class="inline-flex items-center gap-1.5 px-2 py-1 rounded-md border {{ $c->{$field} ? 'border-[#049b5c] bg-emerald-50 text-[#049b5c]' : 'border-gray-200 text-gray-400' }}">
                            <span class="w-2 h-2 rounded-full {{ $c->{$field} ? 'bg-[#049b5c]' : 'bg-gray-300' }}"></span>
                            {{ $label }}
                        </button>
                    @endforeach
                </div>

                {{-- Standardbearbeiter --}}
                <select wire:change="setAssignee({{ $c->id }}, $event.target.value)" class="text-[12px] rounded-md border border-gray-300 py-1.5 px-2">
                    <option value="">— unzugewiesen —</option>
                    @foreach($teamUsers as $u)
                        <option value="{{ $u->id }}" @selected($c->default_assignee_user_id === $u->id)>{{ $u->name }}</option>
                    @endforeach
                </select>

                <button wire:click="deleteCategory({{ $c->id }})" wire:confirm="Kategorie entfernen? (Wissensvorlagen der Kategorie bleiben erhalten.)" class="text-[12px] text-red-600 hover:bg-red-50 rounded-md px-2 py-1">Entfernen</button>
            </div>
        @empty
            <div class="px-4 py-8 text-center text-[13px] text-gray-400">Noch keine Kategorien. Übernimm welche aus dem Katalog ↓</div>
        @endforelse
    </div>

    {{-- Eigene Kategorie --}}
    <div class="bg-white rounded-lg border border-gray-200 mb-6 p-4">
        <div class="text-[13px] font-semibold text-gray-900 mb-2">Eigene Kategorie anlegen</div>
        <div class="flex gap-2">
            <input type="text" wire:model="newName" wire:keydown.enter="createCustom" placeholder="Name der Kategorie…"
                   class="flex-1 px-3 py-2 text-[13px] rounded-md border border-gray-300 focus:border-[#049b5c] focus:ring-2 focus:ring-[#049b5c]/20">
            <button wire:click="createCustom" class="px-3 py-2 rounded-md bg-[#049b5c] text-white text-[13px] hover:bg-[#038a52]">Anlegen</button>
        </div>
    </div>

    {{-- Katalog --}}
    <div class="bg-white rounded-lg border border-gray-200 p-4">
        <div class="text-[13px] font-semibold text-gray-900 mb-1">Aus Katalog übernehmen</div>
        <p class="text-[12px] text-gray-400 mb-3">Standard-Kategorien inkl. kuratierter Wissensvorlage. Nur die für dieses Unternehmen relevanten übernehmen.</p>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2">
            @forelse($available as $tpl)
                <div wire:key="tpl-{{ $tpl->id }}" class="border border-gray-200 rounded-md p-2.5 flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <div class="text-[13px] font-medium text-gray-800 truncate">{{ $tpl->name }}</div>
                        <div class="text-[10px] text-gray-400">{{ $tpl->komplexitaet_default }} · {{ $tpl->ki_geeignet_default ? 'KI-geeignet' : 'Mensch' }}</div>
                    </div>
                    <button wire:click="adoptTemplate({{ $tpl->id }})" class="flex-shrink-0 text-[11px] px-2 py-1 rounded-md border border-[#049b5c] text-[#049b5c] hover:bg-emerald-50">+ übernehmen</button>
                </div>
            @empty
                <div class="col-span-full text-[13px] text-gray-400 text-center py-4">Alle Katalog-Kategorien sind bereits übernommen.</div>
            @endforelse
        </div>
    </div>
</div>
</div>
</x-ui-page>
