{{-- Servicepoint-Einstellungen: pflegbare Lookups (Prioritäten, Story Points, Eskalationsstufen). --}}
@php
    $sections = [
        'overview' => ['label' => 'Übersicht', 'icon' => 'heroicon-o-squares-2x2'],
        'priorities' => ['label' => 'Prioritäten', 'icon' => 'heroicon-o-flag'],
        'story-points' => ['label' => 'Story Points', 'icon' => 'heroicon-o-calculator'],
        'escalation-levels' => ['label' => 'Eskalationsstufen', 'icon' => 'heroicon-o-fire'],
    ];
    $variantOptions = collect(['neutral', 'info', 'success', 'warning', 'danger', 'accent'])
        ->map(fn ($v) => ['value' => $v, 'label' => $v])->all();
    $colorOptions = collect(['faint', 'muted', 'info', 'success', 'warning', 'danger', 'accent'])
        ->map(fn ($v) => ['value' => $v, 'label' => $v])->all();
    $editing = $editingId !== null;
@endphp

<x-ui-page>
    <x-slot name="navbar">
        <x-ui-page-navbar title="Einstellungen" icon="heroicon-o-cog-6-tooth" />
    </x-slot>

    <x-slot name="actionbar">
        <x-ui-page-actionbar :breadcrumbs="[
            ['label' => 'Servicepoint', 'icon' => 'lifebuoy', 'route' => 'servicepoint.dashboard'],
            ['label' => 'Einstellungen'],
        ]" />
    </x-slot>

    <x-ui-page-container width="contained" spacing="space-y-6">
        {{-- Sektions-Navigation --}}
        <div class="border-b border-[color:var(--nx-line)]">
            <nav class="-mb-px flex flex-wrap gap-1">
                @foreach($sections as $key => $s)
                    <a href="{{ route('servicepoint.settings', $key === 'overview' ? [] : ['section' => $key]) }}" wire:navigate
                       @class([
                           'border-b-2 px-4 py-2 text-sm font-medium transition-colors inline-flex items-center gap-1.5',
                           'border-[color:var(--nx-accent)] text-[color:var(--nx-text)]' => $section === $key,
                           'border-transparent text-[color:var(--nx-muted)] hover:text-[color:var(--nx-text)]' => $section !== $key,
                       ])>
                        @svg($s['icon'], 'w-4 h-4')
                        <span>{{ $s['label'] }}</span>
                    </a>
                @endforeach
            </nav>
        </div>

        @if($section === 'overview')
            <x-nx-callout variant="info">
                Hier pflegst du die Vokabulare der Tickets. Beim ersten Öffnen werden Standardwerte angelegt; du kannst sie frei ändern, sortieren und deaktivieren.
            </x-nx-callout>
            <x-nx-stat-grid :cols="3">
                <x-nx-stat label="Prioritäten" :value="$counts['priorities']" icon="heroicon-o-flag" :href="route('servicepoint.settings', ['section' => 'priorities'])" />
                <x-nx-stat label="Story Points" :value="$counts['story-points']" icon="heroicon-o-calculator" :href="route('servicepoint.settings', ['section' => 'story-points'])" />
                <x-nx-stat label="Eskalationsstufen" :value="$counts['escalation-levels']" icon="heroicon-o-fire" :href="route('servicepoint.settings', ['section' => 'escalation-levels'])" />
            </x-nx-stat-grid>
        @else
            <div class="grid gap-6 lg:grid-cols-3">
                {{-- Liste --}}
                <div class="lg:col-span-2">
                    <x-nx-section :title="$sections[$section]['label']" :icon="$sections[$section]['icon']" :hint="count($rows)">
                        @if(count($rows) === 0)
                            <x-nx-card>
                                <x-nx-empty :icon="$sections[$section]['icon']">Noch keine Einträge.</x-nx-empty>
                            </x-nx-card>
                        @else
                            <x-nx-card flush>
                                <x-nx-table>
                                    <x-nx-table-header>
                                        <x-nx-table-header-cell>Bezeichnung</x-nx-table-header-cell>
                                        <x-nx-table-header-cell>Code</x-nx-table-header-cell>
                                        @if($section === 'priorities')
                                            <x-nx-table-header-cell>Badge</x-nx-table-header-cell>
                                        @elseif($section === 'story-points')
                                            <x-nx-table-header-cell align="right">Punkte</x-nx-table-header-cell>
                                        @elseif($section === 'escalation-levels')
                                            <x-nx-table-header-cell>Farbe</x-nx-table-header-cell>
                                            <x-nx-table-header-cell align="right">Schwelle</x-nx-table-header-cell>
                                        @endif
                                        <x-nx-table-header-cell>Status</x-nx-table-header-cell>
                                        <x-nx-table-header-cell align="right">Aktionen</x-nx-table-header-cell>
                                    </x-nx-table-header>
                                    <x-nx-table-body>
                                        @foreach($rows as $row)
                                            <x-nx-table-row wire:key="sp-lookup-{{ $row->id }}" @class(['opacity-50' => ! $row->is_active])>
                                                <x-nx-table-cell>
                                                    <span class="font-medium">{{ $row->label }}</span>
                                                    @if($row->is_default)
                                                        <x-nx-badge variant="info">Standard</x-nx-badge>
                                                    @endif
                                                </x-nx-table-cell>
                                                <x-nx-table-cell><code class="text-xs text-[color:var(--nx-muted)]">{{ $row->code }}</code></x-nx-table-cell>
                                                @if($section === 'priorities')
                                                    <x-nx-table-cell><x-nx-badge :variant="$row->variant" dot>{{ $row->label }}</x-nx-badge></x-nx-table-cell>
                                                @elseif($section === 'story-points')
                                                    <x-nx-table-cell align="right" class="tabular-nums">{{ $row->points }}</x-nx-table-cell>
                                                @elseif($section === 'escalation-levels')
                                                    <x-nx-table-cell>
                                                        <span class="inline-flex items-center gap-1.5">
                                                            <span class="inline-block h-2.5 w-2.5 rounded-full" style="background: var(--nx-{{ $row->color }})"></span>
                                                            {{ $row->color }}
                                                        </span>
                                                    </x-nx-table-cell>
                                                    <x-nx-table-cell align="right" class="tabular-nums">{{ $row->threshold_percent !== null ? $row->threshold_percent.' %' : '–' }}</x-nx-table-cell>
                                                @endif
                                                <x-nx-table-cell>
                                                    <button type="button" wire:click="toggleActive({{ $row->id }})" class="transition-opacity hover:opacity-80">
                                                        <x-nx-badge :variant="$row->is_active ? 'success' : 'neutral'" dot>{{ $row->is_active ? 'Aktiv' : 'Inaktiv' }}</x-nx-badge>
                                                    </button>
                                                </x-nx-table-cell>
                                                <x-nx-table-cell align="right">
                                                    <div class="flex items-center justify-end gap-1 text-[color:var(--nx-faint)]">
                                                        <button type="button" wire:click="moveUp({{ $row->id }})" title="Nach oben" class="hover:text-[color:var(--nx-text)]">@svg('heroicon-o-chevron-up', 'w-4 h-4')</button>
                                                        <button type="button" wire:click="moveDown({{ $row->id }})" title="Nach unten" class="hover:text-[color:var(--nx-text)]">@svg('heroicon-o-chevron-down', 'w-4 h-4')</button>
                                                        <button type="button" wire:click="edit({{ $row->id }})" title="Bearbeiten" class="hover:text-[color:var(--nx-text)]">@svg('heroicon-o-pencil-square', 'w-4 h-4')</button>
                                                        <button type="button" wire:click="delete({{ $row->id }})" title="Löschen" class="hover:text-[color:var(--nx-danger)]">@svg('heroicon-o-trash', 'w-4 h-4')</button>
                                                    </div>
                                                </x-nx-table-cell>
                                            </x-nx-table-row>
                                        @endforeach
                                    </x-nx-table-body>
                                </x-nx-table>
                            </x-nx-card>
                        @endif
                    </x-nx-section>
                </div>

                {{-- Anlegen / Bearbeiten --}}
                <div>
                    <x-nx-card>
                        <div class="flex items-center justify-between">
                            <h3 class="text-sm font-semibold text-[color:var(--nx-text)]">{{ $editing ? 'Eintrag bearbeiten' : 'Neu anlegen' }}</h3>
                            @if($editing)
                                <x-nx-button variant="ghost" size="sm" wire:click="startNew">Abbrechen</x-nx-button>
                            @endif
                        </div>
                        <form wire:submit="save" class="mt-3 space-y-3">
                            <x-nx-input-text name="label" label="Bezeichnung" wire:model="label" required />
                            <x-nx-input-text name="code" label="Code" hint="stabiler Schlüssel, z. B. high" wire:model="code" required />

                            @if($section === 'priorities')
                                <x-nx-input-select name="variant" label="Badge-Variante" :options="$variantOptions" wire:model="variant" required />
                            @elseif($section === 'story-points')
                                <x-nx-input-number name="points" label="Punkte" wire:model="points" min="0" max="999" required />
                            @elseif($section === 'escalation-levels')
                                <x-nx-input-select name="color" label="Farbe (nx-Token)" :options="$colorOptions" wire:model="color" required />
                                <x-nx-input-number name="threshold" label="Schwelle (% SLA-Zeit)" hint="optional, für späteres SLA-Modul" wire:model="threshold" min="0" max="1000" />
                            @endif

                            <div class="flex justify-end pt-1">
                                <x-nx-button variant="primary" type="submit">{{ $editing ? 'Speichern' : 'Hinzufügen' }}</x-nx-button>
                            </div>
                        </form>
                    </x-nx-card>
                </div>
            </div>
        @endif
    </x-ui-page-container>
</x-ui-page>
