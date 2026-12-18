{{-- Ticket-Seite (nx-Design-System) – nur UI mit Beispieldaten --}}
@php
    $prio = \Platform\Servicepoint\Support\DemoTickets::PRIORITIES[$ticket['priority']] ?? null;
    $sp = \Platform\Servicepoint\Support\DemoTickets::STORY_POINTS[$ticket['sp']] ?? null;
    $done = $ticket['column'] === 'done';
@endphp

<x-ui-page>
    <x-slot name="navbar">
        <x-ui-page-navbar :title="'#' . $ticket['id'] . ' ' . $ticket['title']" icon="heroicon-o-ticket" />
    </x-slot>

    <x-slot name="actionbar">
        <x-ui-page-actionbar :breadcrumbs="[
            ['label' => 'Servicepoint', 'icon' => 'lifebuoy', 'route' => 'servicepoint.dashboard'],
            ['label' => '#' . $ticket['id']],
        ]" />
    </x-slot>

    <x-ui-page-container width="contained" spacing="space-y-4">
            <x-nx-callout variant="info">Beispiel-Ticket: Die Oberfläche steht, gespeichert wird noch nichts.</x-nx-callout>

            <x-nx-card>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-xs text-[color:var(--nx-faint)]">#{{ $ticket['id'] }}</span>
                    @if($done)
                        <x-nx-badge variant="success" dot>Erledigt</x-nx-badge>
                    @else
                        <x-nx-badge variant="warning" dot>Offen</x-nx-badge>
                    @endif
                    @if($ticket['escalated'])
                        <x-nx-badge variant="warning">@svg('heroicon-o-fire', 'w-3 h-3') Eskaliert</x-nx-badge>
                    @endif
                </div>
                <h1 class="mt-2 text-xl font-semibold text-[color:var(--nx-text)]">{{ $ticket['title'] }}</h1>
                <p class="mt-1 text-sm text-[color:var(--nx-muted)]">
                    Angefragt von <span class="text-[color:var(--nx-text)]">{{ $ticket['contact'] }}</span>
                    · <a href="mailto:{{ $ticket['email'] }}" class="hover:underline">{{ $ticket['email'] }}</a>
                    · {{ $ticket['age'] }}
                </p>
                <p class="mt-4 text-sm text-[color:var(--nx-text)] whitespace-pre-line">{{ $ticket['description'] }}</p>
            </x-nx-card>

            <x-nx-card>
                <div class="space-y-0.5">
                    <x-nx-property-row icon="heroicon-o-user-circle" label="Zuständig">
                        <span class="text-sm text-[color:var(--nx-text)]">{{ $ticket['assignee'] ?? 'Nicht zugewiesen' }}</span>
                    </x-nx-property-row>
                    <x-nx-property-row icon="heroicon-o-flag" label="Priorität">
                        @if($prio)<x-nx-badge :variant="$prio['variant']" dot>{{ $prio['label'] }}</x-nx-badge>@endif
                    </x-nx-property-row>
                    <x-nx-property-row icon="heroicon-o-sparkles" label="Story Points">
                        <span class="text-sm text-[color:var(--nx-text)]">{{ $sp ?? '–' }}</span>
                    </x-nx-property-row>
                    <x-nx-property-row icon="heroicon-o-calendar" label="Fällig am">
                        <span class="text-sm text-[color:var(--nx-text)]">{{ $ticket['due'] ?? '–' }}</span>
                    </x-nx-property-row>
                </div>
            </x-nx-card>

            <x-nx-card>
                <x-nx-empty icon="heroicon-o-envelope">Der E-Mail-Verlauf kommt im nächsten Schritt.</x-nx-empty>
            </x-nx-card>
    </x-ui-page-container>
</x-ui-page>
