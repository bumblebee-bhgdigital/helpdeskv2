{{-- „Neues Ticket“ in einer Spalte. $slotId = Slot-ID oder null (Backlog). --}}
<button type="button" wire:click="openNewTicket({{ $slotId ?? 'null' }})"
        class="text-[color:var(--nx-faint)] hover:text-[color:var(--nx-text)] transition-colors"
        title="Neues Ticket" aria-label="Neues Ticket">
    @svg('heroicon-o-plus-circle', 'w-4 h-4')
</button>
