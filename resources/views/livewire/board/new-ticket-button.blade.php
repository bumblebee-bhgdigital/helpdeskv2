{{-- „Neues Ticket“ in einer Spalte – vorerst nur Oberfläche, ohne Funktion --}}
<button type="button"
        class="text-[color:var(--nx-faint)] hover:text-[color:var(--nx-text)] transition-colors"
        title="Neues Ticket" aria-label="Neues Ticket in {{ $column }}">
    @svg('heroicon-o-plus-circle', 'w-4 h-4')
</button>
