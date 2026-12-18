{{-- Board-Seite (nx-Design-System). Tickets folgen in der nächsten Stufe. --}}
@php
    $empty = fn () => '<div class="flex flex-col items-center justify-center py-8 text-[color:var(--nx-muted)]">'
        . svg('heroicon-o-inbox', 'w-8 h-8 mb-2 opacity-40')->toHtml()
        . '<span class="text-xs">Keine Tickets</span></div>';
@endphp

<x-ui-page>
    <x-slot name="navbar">
        <x-ui-page-navbar :title="$board->name" icon="heroicon-o-rectangle-stack" />
    </x-slot>

    <x-slot name="actionbar">
        <x-ui-page-actionbar :breadcrumbs="[
            ['label' => 'Servicepoint', 'icon' => 'lifebuoy', 'route' => 'servicepoint.dashboard'],
            ['label' => $board->name],
        ]">
            <x-slot name="left">
                <x-nx-button variant="ghost" wire:click="openSettings">
                    @svg('heroicon-o-cog-6-tooth', 'w-4 h-4')
                    <span>Einstellungen</span>
                </x-nx-button>
            </x-slot>
            <x-nx-button wire:click="addSlot">
                @svg('heroicon-o-square-2-stack', 'w-4 h-4')
                <span>Spalte</span>
            </x-nx-button>
        </x-ui-page-actionbar>
    </x-slot>

    {{-- min-w-0 + overflow-hidden: sonst wächst die Fläche mit den Spalten mit
         und wird abgeschnitten, statt seitlich zu scrollen. --}}
    <div class="sp-board flex-1 min-h-0 min-w-0 overflow-hidden flex bg-[color:var(--nx-surface)]"
         x-data
         @wheel="
            if ($event.shiftKey || Math.abs($event.deltaX) > Math.abs($event.deltaY)) return;
            const col = $event.target.closest('.overflow-y-auto');
            if (col && col.scrollHeight > col.clientHeight) return;
            const s = $el.querySelector('.overflow-x-auto');
            if (s && s.offsetParent && s.scrollWidth > s.clientWidth) { s.scrollLeft += $event.deltaY; $event.preventDefault(); }
         ">
        <style>
            /* Spalten etwas runder als der nx-Standard (10px) */
            .sp-board .kanban-column > div { border-radius: 16px; }
            /* Dezente Scrollleiste für das seitliche Scrollen */
            .sp-board .overflow-x-auto { scrollbar-width: thin; scrollbar-color: var(--nx-line-strong) transparent; }
        </style>
        <x-nx-kanban-container>
            <x-nx-kanban-column title="Backlog / Inbox" :muted="true" tone="slate" :count="0">
                {!! $empty() !!}
            </x-nx-kanban-column>

            @foreach($slots as $slot)
                <x-nx-kanban-column wire:key="sp-slot-{{ $slot->id }}" :title="$slot->name" tone="indigo" :count="0">
                    <x-slot name="headerActions">
                        <button type="button" wire:click="openSlot({{ $slot->id }})"
                                class="text-[color:var(--nx-faint)] hover:text-[color:var(--nx-text)] transition-colors"
                                title="Spalte einstellen" aria-label="Spalte {{ $slot->name }} einstellen">
                            @svg('heroicon-o-cog-6-tooth', 'w-4 h-4')
                        </button>
                    </x-slot>
                    {!! $empty() !!}
                </x-nx-kanban-column>
            @endforeach

            <x-nx-kanban-column title="Erledigt" :muted="true" tone="emerald" :count="0">
                {!! $empty() !!}
            </x-nx-kanban-column>
        </x-nx-kanban-container>
    </div>

    {{-- Linke Seiten-Sidebar --}}
    <x-slot name="sidebar">
        <x-ui-page-sidebar title="Board-Übersicht" width="w-80" :defaultOpen="true">
            <div class="p-6 space-y-3">
                <h3 class="text-sm font-semibold text-[color:var(--nx-text)]">{{ $board->name }}</h3>
                <p class="text-sm text-[color:var(--nx-muted)] whitespace-pre-line">{{ $board->description ?: 'Keine Beschreibung' }}</p>
            </div>
        </x-ui-page-sidebar>
    </x-slot>

    {{-- Board-Einstellungen --}}
    <x-nx-modal wire:model="showSettings" size="md">
        <x-slot name="header">Board-Einstellungen</x-slot>
        <form id="sp-board-settings" wire:submit="saveSettings" class="space-y-4">
            <x-nx-input-text name="name" label="Board-Name" wire:model="name" required />
            <x-nx-input-textarea name="description" label="Beschreibung" wire:model="description" rows="3" />
            <div class="pt-2 border-t border-[color:var(--nx-line)]">
                @if($confirmDelete)
                    <div class="flex flex-wrap items-center gap-3">
                        <span class="text-sm text-[color:var(--nx-danger)]">„{{ $board->name }}“ wirklich löschen?</span>
                        <x-nx-button variant="danger" type="button" wire:click="deleteBoard">Ja, löschen</x-nx-button>
                        <x-nx-button variant="ghost" type="button" wire:click="$set('confirmDelete', false)">Nein</x-nx-button>
                    </div>
                @else
                    <x-nx-button variant="danger" type="button" wire:click="$set('confirmDelete', true)">
                        @svg('heroicon-o-trash', 'w-4 h-4')
                        <span>Board löschen</span>
                    </x-nx-button>
                @endif
            </div>
        </form>
        <x-slot name="footer">
            <div class="flex justify-end gap-3">
                <x-nx-button variant="ghost" type="button" wire:click="$set('showSettings', false)">Abbrechen</x-nx-button>
                <x-nx-button variant="primary" type="submit" form="sp-board-settings">Speichern</x-nx-button>
            </div>
        </x-slot>
    </x-nx-modal>

    {{-- Spalten-Einstellungen --}}
    <x-nx-modal wire:model="showSlot" size="sm">
        <x-slot name="header">Spalten-Einstellungen</x-slot>
        <form id="sp-slot-settings" wire:submit="saveSlot">
            <x-nx-input-text name="slotName" label="Name" wire:model="slotName" required />
        </form>
        <x-slot name="footer">
            <div class="flex items-center gap-3">
                <x-nx-button variant="danger" type="button" wire:click="deleteSlot" class="mr-auto">
                    @svg('heroicon-o-trash', 'w-4 h-4')
                    <span>Spalte löschen</span>
                </x-nx-button>
                <x-nx-button variant="ghost" type="button" wire:click="$set('showSlot', false)">Abbrechen</x-nx-button>
                <x-nx-button variant="primary" type="submit" form="sp-slot-settings">Speichern</x-nx-button>
            </div>
        </x-slot>
    </x-nx-modal>
</x-ui-page>
