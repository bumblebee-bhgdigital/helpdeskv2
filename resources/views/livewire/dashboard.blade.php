{{--
    Servicepoint-Dashboard (nx-Design-System).
    Ticket-Kennzahlen und Boards sind echt; SLA-Werte sind noch Platzhalter.
--}}
<x-ui-page>
    <x-slot name="navbar">
        <x-ui-page-navbar title="Servicepoint" icon="heroicon-o-lifebuoy" />
    </x-slot>

    <x-slot name="actionbar">
        <x-ui-page-actionbar :breadcrumbs="[
            ['label' => 'Servicepoint', 'icon' => 'lifebuoy'],
        ]" />
    </x-slot>

    <x-ui-page-container width="contained" spacing="space-y-6">
        <x-nx-callout variant="info">Ticket-Kennzahlen und Boards sind echt. Die SLA-Werte sind noch Platzhalter – dafür kommt ein eigenes Modul.</x-nx-callout>

        <x-nx-stat-grid :cols="4">
            <x-nx-stat label="Offene Tickets" :value="$stats['open']" icon="heroicon-o-clock" accent="var(--nx-warning)" :href="route('servicepoint.my-tickets')" />
            <x-nx-stat label="Eskalationen" :value="$stats['escalated']" icon="heroicon-o-fire" accent="var(--nx-danger)" />
            <x-nx-stat label="Aktive Boards" :value="$boards->count()" icon="heroicon-o-rectangle-stack" />
            <x-nx-stat label="SLA überfällig" :value="$stats['escalated']" icon="heroicon-o-exclamation-triangle" accent="var(--nx-danger)" :href="route('servicepoint.slas.index')" />
        </x-nx-stat-grid>

        <x-nx-stat-grid :cols="4">
            <x-nx-stat label="SLA gefährdet" value="1" icon="heroicon-o-shield-exclamation" accent="var(--nx-warning)" />
            <x-nx-stat label="Erledigt (Monat)" :value="$stats['done']" icon="heroicon-o-check-circle" accent="var(--nx-success)" />
            <x-nx-stat label="Überfällig" :value="$stats['late']" icon="heroicon-o-calendar" accent="var(--nx-danger)" />
            <x-nx-stat label="Tickets gesamt" :value="$stats['total']" icon="heroicon-o-ticket" />
        </x-nx-stat-grid>

        @if($stats['escalated'])
            <x-nx-section icon="heroicon-o-fire" title="Eskalierte Tickets" :hint="$stats['escalated']" description="Tickets, die dringend Aufmerksamkeit brauchen">
                <x-nx-stat-grid :cols="4">
                    <x-nx-stat label="Warnung" value="0" accent="var(--nx-warning)" />
                    <x-nx-stat label="Eskaliert" :value="$stats['escalated']" accent="var(--nx-warning)" />
                    <x-nx-stat label="Kritisch" value="0" accent="var(--nx-danger)" />
                    <x-nx-stat label="Dringend" value="0" accent="var(--nx-danger)" />
                </x-nx-stat-grid>
            </x-nx-section>
        @endif

        <div class="grid gap-6 lg:grid-cols-2">
            <x-nx-section icon="heroicon-o-ticket" title="Ticket-Übersicht">
                <x-nx-stat-grid :cols="2">
                    <x-nx-stat label="Hohe Priorität" :value="$stats['high']" accent="var(--nx-danger)" />
                    <x-nx-stat label="Erstellt (Monat)" :value="$stats['total']" />
                </x-nx-stat-grid>
            </x-nx-section>
            <x-nx-section icon="heroicon-o-clock" title="SLA-Performance">
                <x-nx-stat-grid :cols="2">
                    <x-nx-stat label="Überschritten" :value="$stats['escalated']" accent="var(--nx-danger)" />
                    <x-nx-stat label="Erledigt" :value="$stats['done']" accent="var(--nx-success)" />
                </x-nx-stat-grid>
            </x-nx-section>
        </div>

        <x-nx-section icon="heroicon-o-rectangle-stack" title="Meine aktiven Servicepoint-Boards" description="Die ersten fünf Boards deines Teams">
            @if($boards->isEmpty())
                <x-nx-card>
                    <x-nx-empty icon="heroicon-o-rectangle-stack">Noch keine Boards. Lege links in der Sidebar das erste an.</x-nx-empty>
                </x-nx-card>
            @else
                <x-nx-card flush class="divide-y divide-[color:var(--nx-line)]">
                    @foreach($boards->take(5) as $board)
                        <x-nx-list-item :href="route('servicepoint.boards.show', $board)" icon="heroicon-o-rectangle-stack"
                                        :title="$board->name" :subtitle="$board->description ?: 'Keine Beschreibung'" meta="Öffnen" />
                    @endforeach
                </x-nx-card>
            @endif
        </x-nx-section>
    </x-ui-page-container>

    <x-slot name="sidebar">
        <x-ui-page-sidebar title="Schnellzugriff" width="w-80" :defaultOpen="true">
            <div class="p-5 space-y-3">
                <div class="text-xs font-medium uppercase tracking-wide text-[color:var(--nx-faint)]">Schnellstatistiken</div>
                <x-nx-stat label="Aktive Boards" :value="$boards->count()" />
                <x-nx-stat label="Offene Tickets" :value="$stats['open']" />
                <x-nx-stat label="Eskalationen" :value="$stats['escalated']" />
            </div>
        </x-ui-page-sidebar>
    </x-slot>
</x-ui-page>
