{{-- SLA-Verwaltung (nx-Design-System) – Beispieldaten, nur UI --}}
<x-ui-page>
    <x-slot name="navbar">
        <x-ui-page-navbar title="SLA-Verwaltung" icon="heroicon-o-clock" />
    </x-slot>

    <x-slot name="actionbar">
        <x-ui-page-actionbar :breadcrumbs="[
            ['label' => 'Servicepoint', 'icon' => 'lifebuoy', 'route' => 'servicepoint.dashboard'],
            ['label' => 'SLA-Verwaltung'],
        ]">
            <x-nx-button variant="primary" x-on:click="$dispatch('sp-toast', 'Neues SLA anlegen ist noch nur Oberfläche')">
                @svg('heroicon-o-plus', 'w-4 h-4') <span>Neues SLA</span>
            </x-nx-button>
        </x-ui-page-actionbar>
    </x-slot>

    <x-ui-page-container width="contained" spacing="space-y-4">
        <div class="space-y-4" x-data="{ q: '', slas: @js(collect($slas)->map(fn ($s) => ['id' => $s['id'], 'text' => mb_strtolower($s['name'] . ' ' . $s['description'])])->all()),
                get hits() { const q = this.q.trim().toLowerCase(); return this.slas.filter(s => !q || s.text.includes(q)).map(s => s.id) } }">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div class="w-full max-w-xs">
                    <x-nx-input-text name="sla_search" label="Suche" placeholder="SLAs durchsuchen …" x-model="q" />
                </div>
                <span class="text-sm text-[color:var(--nx-muted)]" x-text="hits.length + (hits.length === 1 ? ' SLA' : ' SLAs') + ' gefunden'"></span>
            </div>

            <x-nx-card flush>
                <x-nx-table>
                    <x-nx-table-header>
                        <x-nx-table-header-cell>Name</x-nx-table-header-cell>
                        <x-nx-table-header-cell>Beschreibung</x-nx-table-header-cell>
                        <x-nx-table-header-cell align="right">Reaktionszeit</x-nx-table-header-cell>
                        <x-nx-table-header-cell align="right">Lösungszeit</x-nx-table-header-cell>
                        <x-nx-table-header-cell>Status</x-nx-table-header-cell>
                    </x-nx-table-header>
                    <x-nx-table-body>
                        @foreach($slas as $sla)
                            <x-nx-table-row :href="route('servicepoint.slas.show', $sla['id'])" x-show="hits.includes({{ $sla['id'] }})">
                                <x-nx-table-cell><span class="font-medium">{{ $sla['name'] }}</span></x-nx-table-cell>
                                <x-nx-table-cell><span class="text-[color:var(--nx-muted)]">{{ $sla['description'] ?: '–' }}</span></x-nx-table-cell>
                                <x-nx-table-cell align="right">{{ $sla['response'] ? $sla['response'] . ' Std.' : '–' }}</x-nx-table-cell>
                                <x-nx-table-cell align="right">{{ $sla['resolution'] ? $sla['resolution'] . ' Std.' : '–' }}</x-nx-table-cell>
                                <x-nx-table-cell>
                                    <x-nx-badge :variant="$sla['active'] ? 'success' : 'neutral'" dot>{{ $sla['active'] ? 'Aktiv' : 'Inaktiv' }}</x-nx-badge>
                                </x-nx-table-cell>
                            </x-nx-table-row>
                        @endforeach
                    </x-nx-table-body>
                </x-nx-table>
                <div x-show="!hits.length" x-cloak>
                    <x-nx-empty icon="heroicon-o-magnifying-glass">Kein SLA gefunden.</x-nx-empty>
                </div>
            </x-nx-card>
        </div>
        @include('servicepoint::livewire.partials.toast')
    </x-ui-page-container>

    <x-slot name="sidebar">
        <x-ui-page-sidebar title="Übersicht" width="w-80" :defaultOpen="true">
            <div class="p-5 space-y-3 text-sm">
                <x-nx-stat label="SLAs gesamt" :value="count($slas)" />
                <x-nx-stat label="Aktiv" :value="count(array_filter($slas, fn ($s) => $s['active']))" accent="var(--nx-success)" />
                <p class="text-xs text-[color:var(--nx-faint)]">Beispieldaten, es wird noch nichts gespeichert.</p>
            </div>
        </x-ui-page-sidebar>
    </x-slot>
</x-ui-page>
