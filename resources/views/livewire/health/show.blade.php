{{-- Health eines Boards (nx-Design-System) – Beispieldaten, nur UI --}}
@php
    $colors = \Platform\Servicepoint\Support\DemoHealth::COLORS;
    $axes = \Platform\Servicepoint\Support\DemoHealth::AXES;
    $c = $colors[$board['color']];
    $circ = 2 * M_PI * 44;
    $confColor = $board['confidence'] >= 75 ? 'var(--nx-success)' : ($board['confidence'] >= 50 ? 'var(--nx-warning)' : 'var(--nx-danger)');
    $maxLoad = max([1, ...array_values($workload)]);
@endphp

<x-ui-page>
    <x-slot name="navbar">
        <x-ui-page-navbar :title="'Health · ' . $board['name']" icon="heroicon-o-heart" />
    </x-slot>

    <x-slot name="actionbar">
        <x-ui-page-actionbar :breadcrumbs="[
            ['label' => 'Servicepoint', 'icon' => 'lifebuoy', 'route' => 'servicepoint.dashboard'],
            ['label' => 'Health-Index', 'route' => 'servicepoint.health.index'],
            ['label' => $board['name']],
        ]">
            <x-nx-button x-on:click="$dispatch('sp-toast', 'Neu rechnen ist noch nur Oberfläche')">
                @svg('heroicon-o-arrow-path', 'w-4 h-4') <span>Neu rechnen</span>
            </x-nx-button>
        </x-ui-page-actionbar>
    </x-slot>

    <x-ui-page-container width="contained" spacing="space-y-6">
        {{-- Gesamtwert und Achsen --}}
        <x-nx-card class="space-y-6">
            <div class="flex flex-wrap items-center gap-6">
                <div class="relative h-28 w-28 shrink-0">
                    <svg viewBox="0 0 100 100" class="h-full w-full -rotate-90">
                        <circle cx="50" cy="50" r="44" fill="none" stroke="var(--nx-line)" stroke-width="7" />
                        <circle cx="50" cy="50" r="44" fill="none" stroke="{{ $c['var'] }}" stroke-width="7" stroke-linecap="round"
                                stroke-dasharray="{{ $circ }}" stroke-dashoffset="{{ $circ * (1 - ($board['score'] ?? 0) / 100) }}" />
                    </svg>
                    <div class="absolute inset-0 flex flex-col items-center justify-center">
                        <b class="text-3xl tabular-nums">{{ $board['score'] ?? '–' }}</b>
                        <span class="text-xs text-[color:var(--nx-muted)]">Health</span>
                    </div>
                </div>
                <div class="min-w-0 flex-1 space-y-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-xs font-medium" style="color: {{ $c['var'] }}; background: color-mix(in srgb, {{ $c['var'] }} 12%, transparent)">
                            <span class="h-1.5 w-1.5 rounded-full" style="background: currentColor"></span>{{ $c['label'] }}
                        </span>
                        @if($board['delta'])
                            <x-nx-badge :variant="$board['delta'] > 0 ? 'success' : 'danger'">{{ $board['delta'] > 0 ? '↑' : '↓' }} {{ abs($board['delta']) }} zum Vortag</x-nx-badge>
                        @endif
                    </div>
                    <h2 class="text-lg font-semibold">{{ $board['worst'] ? 'Schwächste Achse: ' . $axes[$board['worst']]['label'] : ($board['score'] === null ? 'Noch keine Daten' : 'Alles im grünen Bereich') }}</h2>
                    <p class="text-sm text-[color:var(--nx-muted)]">{{ $board['worst'] ? $axes[$board['worst']]['text'] : ($board['score'] === null ? 'Für dieses Board gibt es noch keine Tickets.' : 'Keine Achse zeigt akuten Handlungsbedarf.') }}</p>
                </div>
            </div>

            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                @foreach($axes as $key => $axis)
                    @php $v = $board['axes'][$key]; $ac = $colors[\Platform\Servicepoint\Support\DemoHealth::color($v)]['var']; @endphp
                    <div class="space-y-2 rounded-[10px] border border-[color:var(--nx-line)] p-3">
                        <div class="flex items-center gap-2 text-sm font-medium">@svg('heroicon-o-' . $axis['icon'], 'w-4 h-4 text-[color:var(--nx-muted)]') {{ $axis['label'] }}</div>
                        <div><b class="text-xl tabular-nums" style="color: {{ $ac }}">{{ $v ?? '–' }}</b> <span class="text-xs text-[color:var(--nx-muted)]">/100</span></div>
                        <div class="h-1.5 overflow-hidden rounded-full bg-[color:var(--nx-accent-soft)]"><div class="h-full rounded-full" style="width: {{ $v ?? 0 }}%; background: {{ $ac }}"></div></div>
                        <p class="text-xs text-[color:var(--nx-muted)]">{{ $v === null ? ($key === 'sla' && ! $board['sla'] ? 'Kein SLA am Board, Achse wird nicht gewertet.' : 'Keine Daten.') : $axis['text'] }}</p>
                    </div>
                @endforeach
            </div>
        </x-nx-card>

        {{-- Verlauf --}}
        <x-nx-section icon="heroicon-o-chart-bar" title="Health-Verlauf">
            <x-nx-card x-data="{ days: 30 }" class="space-y-3">
                <div class="flex items-center justify-between gap-3">
                    <span class="text-sm text-[color:var(--nx-muted)]" x-text="'Letzte ' + days + ' Tage'"></span>
                    <div class="inline-flex rounded-[8px] border border-[color:var(--nx-line)] p-0.5">
                        @foreach([7, 30, 90, 180] as $d)
                            <button type="button" x-on:click="days = {{ $d }}" class="rounded-[6px] px-2.5 py-1 text-xs"
                                    :class="days === {{ $d }} ? 'bg-[color:var(--nx-active)] font-medium' : 'text-[color:var(--nx-muted)]'">{{ $d }} T</button>
                        @endforeach
                    </div>
                </div>
                @foreach($board['trend'] as $d => $t)
                    <div x-show="days === {{ $d }}" @if($d !== 30) x-cloak @endif>
                        @if($t)
                            <svg viewBox="0 0 800 130" preserveAspectRatio="none" class="h-36 w-full">
                                <polyline points="{{ $t['points'] }}" fill="none" stroke="{{ $c['var'] }}" stroke-width="2.5" vector-effect="non-scaling-stroke" stroke-linejoin="round" />
                            </svg>
                            <div class="flex justify-between text-xs text-[color:var(--nx-muted)]">
                                <span>Tief {{ $t['min'] }} · Hoch {{ $t['max'] }}</span>
                                <span>{{ $t['change'] >= 0 ? '+' : '' }}{{ $t['change'] }} im Zeitraum</span>
                            </div>
                        @else
                            <x-nx-empty icon="heroicon-o-chart-bar">Noch kein Verlauf vorhanden.</x-nx-empty>
                        @endif
                    </div>
                @endforeach
            </x-nx-card>
        </x-nx-section>

        <div class="grid gap-6 lg:grid-cols-2">
            <x-nx-section icon="heroicon-o-fire" title="Tickets mit Handlungsbedarf">
                <x-nx-card flush class="divide-y divide-[color:var(--nx-line)]">
                    @forelse($tickets as $t)
                        <x-nx-list-item :href="route('servicepoint.tickets.show', $t['id'])" icon="heroicon-o-ticket" :title="$t['title']"
                                        :subtitle="$t['escalated'] ? 'Eskaliert' : ($t['priority'] === 'high' ? 'Hohe Priorität' : 'Offen')" :meta="$t['age']" />
                    @empty
                        <x-nx-empty icon="heroicon-o-check-circle">Keine offenen Tickets.</x-nx-empty>
                    @endforelse
                </x-nx-card>
            </x-nx-section>
            <x-nx-section icon="heroicon-o-user-group" title="Workload je Person">
                <x-nx-card class="space-y-3">
                    @forelse($workload as $name => $n)
                        <div class="space-y-1 text-sm">
                            <div class="flex justify-between"><span>{{ $name }}</span><b class="tabular-nums">{{ $n }}</b></div>
                            <div class="h-1.5 overflow-hidden rounded-full bg-[color:var(--nx-accent-soft)]"><div class="h-full rounded-full bg-[color:var(--nx-accent)]" style="width: {{ $n / $maxLoad * 100 }}%"></div></div>
                        </div>
                    @empty
                        <x-nx-empty icon="heroicon-o-user-group">Keine offenen Tickets.</x-nx-empty>
                    @endforelse
                </x-nx-card>
            </x-nx-section>
        </div>
        @include('servicepoint::livewire.partials.toast')
    </x-ui-page-container>

    <x-slot name="sidebar">
        <x-ui-page-sidebar title="Übersicht" width="w-80" :defaultOpen="true">
            <div class="p-5 space-y-6 text-sm">
                <div class="space-y-1.5">
                    <div class="text-xs font-medium uppercase tracking-wide text-[color:var(--nx-faint)]">Snapshot</div>
                    <div class="flex justify-between"><span class="text-[color:var(--nx-muted)]">Stand</span><span>heute</span></div>
                    <div class="flex justify-between"><span class="text-[color:var(--nx-muted)]">Erstellt</span><span>03:15</span></div>
                    <div class="flex justify-between"><span class="text-[color:var(--nx-muted)]">Auslöser</span><span>nächtlich</span></div>
                    <div class="flex justify-between"><span class="text-[color:var(--nx-muted)]">Letzte Bewegung</span><span>{{ $board['moved'] }}</span></div>
                    <div class="flex justify-between"><span class="text-[color:var(--nx-muted)]">SLA</span><span>{{ $board['sla'] ?? '–' }}</span></div>
                </div>
                <div class="space-y-2">
                    <div class="text-xs font-medium uppercase tracking-wide text-[color:var(--nx-faint)]">Datenpflege</div>
                    <div class="flex justify-between"><span>Confidence</span><b style="color: {{ $confColor }}">{{ $board['confidence'] }} %</b></div>
                    <div class="h-1.5 overflow-hidden rounded-full bg-[color:var(--nx-accent-soft)]"><div class="h-full rounded-full" style="width: {{ $board['confidence'] }}%; background: {{ $confColor }}"></div></div>
                    @forelse($board['missing'] as $m)
                        <div class="flex items-center gap-1.5 text-[color:var(--nx-muted)]">@svg('heroicon-o-x-circle', 'w-4 h-4 text-[color:var(--nx-danger)]') {{ $m }} fehlt</div>
                    @empty
                        <div class="flex items-center gap-1.5 text-[color:var(--nx-success)]">@svg('heroicon-o-check-circle', 'w-4 h-4') Alle Datenebenen gepflegt</div>
                    @endforelse
                </div>
                <p class="text-xs text-[color:var(--nx-faint)]">Beispieldaten, im Betrieb aus dem nächtlichen Snapshot.</p>
            </div>
        </x-ui-page-sidebar>
    </x-slot>
</x-ui-page>
