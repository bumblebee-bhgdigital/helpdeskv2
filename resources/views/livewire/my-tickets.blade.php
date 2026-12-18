{{-- Meine Tickets (nx-Design-System) – Beispieldaten, nur UI --}}
@php
    $empty = fn () => '<div class="flex flex-col items-center justify-center py-8 text-[color:var(--nx-muted)]">'
        . svg('heroicon-o-inbox', 'w-8 h-8 mb-2 opacity-40')->toHtml()
        . '<span class="text-xs">Keine Tickets</span></div>';
    $score = $stats['sp_all'] ? round($stats['sp_done'] / $stats['sp_all'] * 100) . ' %' : '–';
@endphp

<x-ui-page>
    <x-slot name="navbar">
        <x-ui-page-navbar title="Meine Tickets" icon="heroicon-o-home" />
    </x-slot>

    <x-slot name="actionbar">
        <x-ui-page-actionbar :breadcrumbs="[
            ['label' => 'Servicepoint', 'icon' => 'lifebuoy', 'route' => 'servicepoint.dashboard'],
            ['label' => 'Meine Tickets'],
        ]">
            <x-nx-button variant="primary" x-on:click="$dispatch('sp-hint')">
                @svg('heroicon-o-plus', 'w-4 h-4')
                <span>Ticket</span>
            </x-nx-button>
        </x-ui-page-actionbar>
    </x-slot>

    <div class="sp-board flex-1 min-h-0 min-w-0 overflow-hidden flex bg-[color:var(--nx-surface)]"
         x-data="{ hint: false }" x-on:sp-hint.window="hint = true; setTimeout(() => hint = false, 3000)">
        <style>
            .sp-board .kanban-column > div { border-radius: 16px; }
            .sp-board .overflow-x-auto { scrollbar-width: thin; scrollbar-color: var(--nx-line-strong) transparent; }
        </style>
        <x-nx-kanban-container>
            @foreach($columns as $column)
                <x-nx-kanban-column :title="$column['title']" :tone="$column['tone']" :muted="$column['muted']" :count="count($column['tickets'])">
                    @forelse($column['tickets'] as $ticket)
                        @include('servicepoint::livewire.board.ticket-card')
                    @empty
                        {!! $empty() !!}
                    @endforelse
                </x-nx-kanban-column>
            @endforeach
        </x-nx-kanban-container>
        <div x-show="hint" x-cloak x-transition.opacity role="status"
             class="fixed bottom-6 left-1/2 z-50 -translate-x-1/2 rounded-[8px] bg-[color:var(--nx-text)] px-4 py-2 text-sm text-[color:var(--nx-surface)]">
            Tickets werden direkt auf einem Board angelegt.
        </div>
    </div>

    <x-slot name="sidebar">
        <x-ui-page-sidebar title="Übersicht" width="w-80" :defaultOpen="true">
            <div class="p-5 space-y-6 text-sm">
                <p class="text-[color:var(--nx-muted)]">Übersicht der dir zugewiesenen Tickets.</p>
                <div class="space-y-2">
                    <div class="text-xs font-medium uppercase tracking-wide text-[color:var(--nx-faint)]">Monatliche Performance</div>
                    <x-nx-card class="space-y-2">
                        <div class="flex justify-between"><span>Erstellt</span><b class="text-[color:var(--nx-warning)]">{{ $stats['sp_all'] }} SP</b></div>
                        <div class="flex justify-between"><span>Erledigt</span><b class="text-[color:var(--nx-success)]">{{ $stats['sp_done'] }} SP</b></div>
                        <div class="flex justify-between border-t border-[color:var(--nx-line)] pt-2"><span>Performance-Score</span><b>{{ $score }}</b></div>
                    </x-nx-card>
                </div>
                <div class="space-y-2">
                    <div class="text-xs font-medium uppercase tracking-wide text-[color:var(--nx-faint)]">Statistiken</div>
                    <div class="grid grid-cols-2 gap-2">
                        @foreach(['SP offen' => $stats['sp_open'], 'SP erledigt' => $stats['sp_done'], 'Offen' => $stats['open'], 'Gesamt' => $stats['total'], 'Erledigt' => $stats['done'], 'Ohne Fälligkeit' => $stats['without_due'], 'Überfällig' => $stats['late'], 'Eskaliert' => $stats['escalated']] as $label => $value)
                            <div class="rounded-[8px] border border-[color:var(--nx-line)] px-2.5 py-2">
                                <div class="text-[10px] uppercase tracking-wide text-[color:var(--nx-faint)]">{{ $label }}</div>
                                <div class="text-base font-semibold tabular-nums">{{ $value }}</div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </x-ui-page-sidebar>
    </x-slot>
</x-ui-page>
