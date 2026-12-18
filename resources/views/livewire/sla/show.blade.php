{{-- SLA-Detail (nx-Design-System) – Beispieldaten, nur UI --}}
<x-ui-page>
    <x-slot name="navbar">
        <x-ui-page-navbar :title="$sla['name']" icon="heroicon-o-clock" />
    </x-slot>

    <x-slot name="actionbar">
        <x-ui-page-actionbar :breadcrumbs="[
            ['label' => 'Servicepoint', 'icon' => 'lifebuoy', 'route' => 'servicepoint.dashboard'],
            ['label' => 'SLA-Verwaltung', 'route' => 'servicepoint.slas.index'],
            ['label' => $sla['name']],
        ]">
            <x-nx-button variant="danger" x-on:click="$dispatch('sp-toast', 'Löschen ist noch nur Oberfläche, das SLA bleibt')">
                @svg('heroicon-o-trash', 'w-4 h-4') <span>Löschen</span>
            </x-nx-button>
        </x-ui-page-actionbar>
    </x-slot>

    <x-ui-page-container width="contained" spacing="space-y-6">
        <x-nx-callout variant="info">Beispiel-SLA: Änderungen werden noch nicht gespeichert.</x-nx-callout>

        <x-nx-section icon="heroicon-o-document-text" title="SLA-Details">
            <x-nx-card class="space-y-4">
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-nx-input-text name="sla_name" label="SLA-Name" :value="$sla['name']" />
                    <label class="flex items-center gap-2 self-end pb-2 text-sm">
                        <input type="checkbox" class="rounded border-[color:var(--nx-line-strong)]" @checked($sla['active'])> SLA ist aktiv
                    </label>
                </div>
                <x-nx-input-textarea name="sla_description" label="Beschreibung" rows="3" :value="$sla['description']" />
            </x-nx-card>
        </x-nx-section>

        <x-nx-section icon="heroicon-o-clock" title="Zeitvorgaben">
            <x-nx-card>
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-nx-input-number name="sla_response" label="Reaktionszeit (Stunden)" :value="$sla['response']" />
                    <x-nx-input-number name="sla_resolution" label="Lösungszeit (Stunden)" :value="$sla['resolution']" />
                </div>
            </x-nx-card>
        </x-nx-section>

        <x-nx-section icon="heroicon-o-rectangle-stack" title="Verwendung" description="Boards mit diesem SLA">
            <x-nx-card flush class="divide-y divide-[color:var(--nx-line)]">
                @forelse($sla['boards'] as $name)
                    <x-nx-list-item icon="heroicon-o-rectangle-stack" :title="$name" subtitle="Beispiel-Board" />
                @empty
                    <x-nx-empty icon="heroicon-o-rectangle-stack">Kein Board verwendet dieses SLA.</x-nx-empty>
                @endforelse
            </x-nx-card>
        </x-nx-section>

        @if($tickets)
            <x-nx-section icon="heroicon-o-ticket" title="Letzte Tickets mit diesem SLA">
                <x-nx-card flush class="divide-y divide-[color:var(--nx-line)]">
                    @foreach($tickets as $t)
                        <x-nx-list-item :href="route('servicepoint.tickets.show', $t['id'])" icon="heroicon-o-ticket" :title="$t['title']"
                                        :subtitle="($t['assignee'] ?? 'nicht zugewiesen')" :meta="$t['column'] === 'done' ? 'Erledigt' : 'Offen'" />
                    @endforeach
                </x-nx-card>
            </x-nx-section>
        @endif
        @include('servicepoint::livewire.partials.toast')
    </x-ui-page-container>

    <x-slot name="sidebar">
        <x-ui-page-sidebar title="Übersicht" width="w-80" :defaultOpen="true">
            <div class="p-5 space-y-2 text-sm">
                <div class="text-xs font-medium uppercase tracking-wide text-[color:var(--nx-faint)]">SLA-Info</div>
                <div class="flex justify-between"><span>Status</span><x-nx-badge :variant="$sla['active'] ? 'success' : 'neutral'" dot>{{ $sla['active'] ? 'Aktiv' : 'Inaktiv' }}</x-nx-badge></div>
                <div class="flex justify-between"><span>Reaktionszeit</span><b>{{ $sla['response'] ?? '–' }} Std.</b></div>
                <div class="flex justify-between"><span>Lösungszeit</span><b>{{ $sla['resolution'] ?? '–' }} Std.</b></div>
                <div class="flex justify-between"><span>Boards</span><b>{{ count($sla['boards']) }}</b></div>
            </div>
        </x-ui-page-sidebar>
    </x-slot>
</x-ui-page>
