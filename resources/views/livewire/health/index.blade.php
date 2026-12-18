{{-- Health-Index (nx-Design-System) – Beispieldaten, nur UI. Filter und Sortierung laufen im Browser. --}}
@php
    $colors = \Platform\Servicepoint\Support\DemoHealth::COLORS;
    $axes = \Platform\Servicepoint\Support\DemoHealth::AXES;
    $count = fn ($c) => count(array_filter($boards, fn ($b) => $b['color'] === $c));
    $data = collect($boards)->map(fn ($b) => [
        'id' => $b['id'], 'name' => $b['name'], 'score' => $b['score'], 'color' => $b['color'],
        'colorVar' => $colors[$b['color']]['var'], 'colorLabel' => $colors[$b['color']]['label'], 'worst' => $b['worst'],
        'worstLabel' => $b['worst'] ? $axes[$b['worst']]['label'] . ' (' . $b['axes'][$b['worst']] . ')' : null,
        'sla' => (bool) $b['sla'], 'open' => $b['open'], 'late' => $b['late'], 'escalated' => $b['escalated'],
        'confidence' => $b['confidence'], 'delta' => $b['delta'], 'moved' => $b['moved'],
        'url' => route('servicepoint.health.show', $b['id']),
    ])->values()->all();
    $winners = array_filter($boards, fn ($b) => $b['delta'] > 0);
    $losers = array_filter($boards, fn ($b) => $b['delta'] < 0);
@endphp

<x-ui-page>
    <x-slot name="navbar">
        <x-ui-page-navbar title="Health-Index" icon="heroicon-o-heart" />
    </x-slot>

    <x-slot name="actionbar">
        <x-ui-page-actionbar :breadcrumbs="[
            ['label' => 'Servicepoint', 'icon' => 'lifebuoy', 'route' => 'servicepoint.dashboard'],
            ['label' => 'Health-Index'],
        ]" />
    </x-slot>

    <x-ui-page-container width="contained" spacing="space-y-6">
        <div class="space-y-6" x-data="{
                f: { c: 'all', a: 'all', s: 'all', o: 'worst' },
                boards: @js($data),
                get list() {
                    const f = this.f, rank = { red: 0, yellow: 1, gray: 2, green: 3 }
                    const sorts = {
                        worst: (x, y) => rank[x.color] - rank[y.color] || (x.score ?? 0) - (y.score ?? 0),
                        best: (x, y) => (y.score ?? -1) - (x.score ?? -1),
                        confidence: (x, y) => x.confidence - y.confidence,
                        name: (x, y) => x.name.localeCompare(y.name),
                    }
                    return this.boards.filter(b => (f.c === 'all' || b.color === f.c) && (f.a === 'all' || b.worst === f.a) && (f.s === 'all' || b.sla === (f.s === 'with'))).sort(sorts[f.o])
                },
             }" x-on:sp-filter.window="f[$event.detail.k] = $event.detail.v">

            {{-- Gesamtbild --}}
            <x-nx-card class="space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h1 class="flex items-center gap-2 text-lg font-semibold">@svg('heroicon-o-heart', 'w-5 h-5 text-[color:var(--nx-danger)]') Servicepoint Health-Index</h1>
                    <div class="flex flex-wrap items-center gap-4 text-sm">
                        @foreach($colors as $key => $c)
                            <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full" style="background: {{ $c['var'] }}"></span><b>{{ $count($key) }}</b><span class="text-[color:var(--nx-muted)]">{{ $c['label'] }}</span></span>
                        @endforeach
                    </div>
                </div>
                <div class="flex h-3 overflow-hidden rounded-full bg-[color:var(--nx-accent-soft)]">
                    @foreach($colors as $key => $c)
                        <div style="width: {{ $count($key) / max(1, count($boards)) * 100 }}%; background: {{ $c['var'] }}"></div>
                    @endforeach
                </div>
                <p class="text-xs text-[color:var(--nx-faint)]">Im Betrieb kommt der Index aus dem nächtlichen Snapshot. Hier sind es Beispieldaten.</p>
            </x-nx-card>

            {{-- Bewegung zum Vortag --}}
            <div class="grid gap-4 lg:grid-cols-2">
                @foreach([['Größte Gewinner', 'arrow-trending-up', $winners, 'var(--nx-success)'], ['Größte Verlierer', 'arrow-trending-down', $losers, 'var(--nx-danger)']] as [$title, $icon, $list, $tone])
                    <x-nx-card class="space-y-2">
                        <h3 class="flex items-center gap-1.5 text-sm font-medium" style="color: {{ $tone }}">@svg('heroicon-o-' . $icon, 'w-4 h-4') {{ $title }}</h3>
                        @forelse($list as $b)
                            <a href="{{ route('servicepoint.health.show', $b['id']) }}" wire:navigate class="flex items-center gap-2 rounded-[6px] px-1 py-1 text-sm hover:bg-[color:var(--nx-hover)]">
                                <span class="h-2 w-2 rounded-full" style="background: {{ $colors[$b['color']]['var'] }}"></span>
                                <span class="flex-1 truncate">{{ $b['name'] }}</span>
                                <b style="color: {{ $tone }}">{{ $b['delta'] > 0 ? '↑' : '↓' }}{{ abs($b['delta']) }}</b>
                            </a>
                        @empty
                            <div class="text-sm text-[color:var(--nx-faint)]">Keine Bewegung.</div>
                        @endforelse
                    </x-nx-card>
                @endforeach
            </div>

            {{-- Boards --}}
            <div class="space-y-2">
                <template x-for="b in list" :key="b.id">
                    <a :href="b.url" wire:navigate class="sp-hrow flex items-stretch overflow-hidden rounded-[12px] border border-[color:var(--nx-line)] hover:bg-[color:var(--nx-hover)]">
                        <div class="flex w-24 shrink-0 flex-col items-center justify-center gap-0.5 py-3 text-xs"
                             :style="'background: color-mix(in srgb, ' + b.colorVar + ' 12%, transparent)'">
                            <b class="text-2xl tabular-nums" x-text="b.score ?? '–'"></b>
                            <span x-text="b.colorLabel"></span>
                        </div>
                        <div class="min-w-0 flex-1 px-4 py-3">
                            <div class="flex items-center gap-2">
                                <b class="truncate" x-text="b.name"></b>
                                <span x-show="b.sla"><x-nx-badge variant="success">SLA</x-nx-badge></span>
                                <span x-show="!b.sla"><x-nx-badge>Ohne SLA</x-nx-badge></span>
                            </div>
                            <div class="mt-1 flex flex-wrap gap-x-4 gap-y-0.5 text-sm text-[color:var(--nx-muted)]">
                                <span x-show="b.worstLabel" class="text-[color:var(--nx-text)]" x-text="'Schwach: ' + b.worstLabel"></span>
                                <span><b x-text="b.open"></b> offen</span>
                                <span x-show="b.late" class="text-[color:var(--nx-danger)]" x-text="b.late + ' überfällig'"></span>
                                <span x-show="b.escalated" class="text-[color:var(--nx-warning)]" x-text="b.escalated + ' eskaliert'"></span>
                                <span x-text="'letzte Bewegung ' + b.moved"></span>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 px-4 text-[color:var(--nx-muted)]">
                            <b x-show="b.delta" class="text-sm" :style="'color:' + (b.delta > 0 ? 'var(--nx-success)' : 'var(--nx-danger)')" x-text="(b.delta > 0 ? '↑' : '↓') + Math.abs(b.delta)"></b>
                            @svg('heroicon-o-chevron-right', 'w-4 h-4')
                        </div>
                    </a>
                </template>
                <div x-show="!list.length" x-cloak>
                    <x-nx-card><x-nx-empty icon="heroicon-o-funnel">Kein Board passt zu den Filtern.</x-nx-empty></x-nx-card>
                </div>
            </div>
        </div>
    </x-ui-page-container>

    {{-- Filter links --}}
    <x-slot name="sidebar">
        <x-ui-page-sidebar title="Filter" width="w-80" :defaultOpen="true">
            <div class="p-5 space-y-5 text-sm" x-data="{ f: { c: 'all', a: 'all', s: 'all', o: 'worst' }, set(k, v) { this.f[k] = v; this.$dispatch('sp-filter', { k, v }) } }">
                @php
                    $groups = [
                        'c' => ['Ampel', array_merge(['all' => ['Alle', count($boards), null]], collect($colors)->map(fn ($c, $k) => [$c['label'], $count($k), $c['var']])->all())],
                        'a' => ['Schwächste Achse', array_merge(['all' => ['Alle', null, null]], collect($axes)->map(fn ($x, $k) => [$x['label'], count(array_filter($boards, fn ($b) => $b['worst'] === $k)), null])->all())],
                        's' => ['SLA-Abdeckung', ['all' => ['Alle', count($boards), null], 'with' => ['Mit SLA', count(array_filter($boards, fn ($b) => $b['sla'])), null], 'without' => ['Ohne SLA', count(array_filter($boards, fn ($b) => ! $b['sla'])), null]]],
                        'o' => ['Sortierung', ['worst' => ['Schlimmste zuerst', null, null], 'best' => ['Beste zuerst', null, null], 'confidence' => ['Geringste Confidence zuerst', null, null], 'name' => ['Name (A–Z)', null, null]]],
                    ];
                @endphp
                @foreach($groups as $k => [$label, $options])
                    <div class="space-y-1">
                        <div class="text-xs font-medium uppercase tracking-wide text-[color:var(--nx-faint)]">{{ $label }}</div>
                        @foreach($options as $v => [$text, $n, $dot])
                            <button type="button" x-on:click="set('{{ $k }}', '{{ $v }}')" :aria-pressed="f.{{ $k }} === '{{ $v }}'"
                                    class="flex w-full items-center gap-2 rounded-[6px] px-2 py-1.5 text-left hover:bg-[color:var(--nx-hover)]"
                                    :class="f.{{ $k }} === '{{ $v }}' && 'bg-[color:var(--nx-active)] font-medium'">
                                @if($dot)<span class="h-2 w-2 rounded-full" style="background: {{ $dot }}"></span>@endif
                                <span class="flex-1">{{ $text }}</span>
                                @if($n !== null)<span class="text-xs text-[color:var(--nx-faint)]">{{ $n }}</span>@endif
                            </button>
                        @endforeach
                    </div>
                @endforeach
            </div>
        </x-ui-page-sidebar>
    </x-slot>
</x-ui-page>
