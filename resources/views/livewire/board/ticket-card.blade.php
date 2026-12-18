{{-- Ticket-Karte (echtes ServicepointTicket). Erwartet geladene Relationen priority/storyPoint/userInCharge. --}}
@php
    $done = $ticket->is_done;
    $assignee = $ticket->assignee_name;
@endphp
<x-nx-kanban-card wire:key="sp-ticket-{{ $ticket->id }}" :href="route('servicepoint.tickets.show', $ticket->id)" @class(['opacity-70' => $done])>
    <div class="flex items-center justify-between gap-2">
        <span class="text-xs text-[color:var(--nx-faint)]">#{{ $ticket->id }}</span>
        @if($ticket->priority)
            <x-nx-badge :variant="$ticket->priority->variant" dot>{{ $ticket->priority->label }}</x-nx-badge>
        @endif
    </div>

    @if($ticket->is_escalated || $ticket->storyPoint)
        <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
            @if($ticket->is_escalated)
                <x-nx-badge variant="warning">@svg('heroicon-o-fire', 'w-3 h-3') Eskaliert</x-nx-badge>
            @endif
            @if($ticket->storyPoint)
                <x-nx-badge>SP {{ $ticket->storyPoint->points }}</x-nx-badge>
            @endif
        </div>
    @endif

    <h4 class="mt-1.5 text-sm font-medium text-[color:var(--nx-text)] {{ $done ? 'line-through' : '' }}">{{ $ticket->title }}</h4>
    @if($ticket->description)
        <p class="mt-1 text-xs text-[color:var(--nx-muted)] line-clamp-2">{{ $ticket->description }}</p>
    @endif
    @if($ticket->contact_name)
        <div class="mt-2 flex items-center gap-1.5 text-xs text-[color:var(--nx-muted)]">
            @svg('heroicon-o-user', 'w-3.5 h-3.5 shrink-0')
            <span class="truncate">{{ $ticket->contact_name }}</span>
        </div>
    @endif

    <x-slot name="footer">
        @if($assignee)
            <span class="flex items-center gap-1.5 min-w-0">
                <span class="inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-[color:var(--nx-accent-soft)] text-[10px] font-medium text-[color:var(--nx-text)]">{{ mb_substr($assignee, 0, 1) }}</span>
                <span class="truncate">{{ $assignee }}</span>
            </span>
        @else
            <span>Nicht zugewiesen</span>
        @endif
        <span class="flex items-center gap-1 shrink-0">
            @svg('heroicon-o-clock', 'w-3.5 h-3.5')
            {{ $ticket->age }}
        </span>
    </x-slot>
</x-nx-kanban-card>
