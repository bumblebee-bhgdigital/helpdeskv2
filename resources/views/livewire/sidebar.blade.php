{{--
    Servicepoint-Sidebar (nx-Design-System: nur var(--nx-*) Tokens).
    Aufbau wie im Mockup: Allgemein, „Servicepoint-Board anlegen“, Boards.
--}}
@php
    $items = [
        ['route' => 'servicepoint.dashboard', 'active' => 'servicepoint.dashboard', 'icon' => 'chart-bar', 'label' => 'Dashboard'],
        ['route' => 'servicepoint.my-tickets', 'active' => 'servicepoint.my-tickets', 'icon' => 'home', 'label' => 'Meine Tickets'],
        ['route' => 'servicepoint.slas.index', 'active' => 'servicepoint.slas.*', 'icon' => 'clock', 'label' => 'SLA-Verwaltung'],
        ['route' => 'servicepoint.health.index', 'active' => 'servicepoint.health.*', 'icon' => 'heart', 'label' => 'Health-Index'],
        ['route' => 'servicepoint.settings', 'active' => 'servicepoint.settings', 'icon' => 'cog-6-tooth', 'label' => 'Einstellungen'],
    ];
    $isActive = fn ($pattern) => $activeRoute && \Illuminate\Support\Str::is($pattern, $activeRoute);
    $collapsedLink = 'flex items-center justify-center p-2 rounded-md text-[var(--nx-text)]';
@endphp

<div>
    {{-- Modul Header --}}
    <div x-show="!collapsed" class="p-3 text-sm italic text-[var(--nx-text)] uppercase border-b border-[color:var(--nx-line)] mb-2">
        Servicepoint
    </div>

    {{-- Abschnitt: Allgemein --}}
    <x-ui-sidebar-list label="Allgemein">
        @foreach($items as $item)
            <x-ui-sidebar-item :href="route($item['route'])" :active="$isActive($item['active'])">
                @svg('heroicon-o-' . $item['icon'], 'w-4 h-4 text-[var(--nx-text)]')
                <span class="ml-2 text-sm">{{ $item['label'] }}</span>
            </x-ui-sidebar-item>
        @endforeach
        <x-ui-sidebar-item type="button" wire:click="createBoard">
            @svg('heroicon-o-plus-circle', 'w-4 h-4 text-[var(--nx-text)]')
            <span class="ml-2 text-sm">Servicepoint-Board anlegen</span>
        </x-ui-sidebar-item>
    </x-ui-sidebar-list>

    {{-- Abschnitt: Boards --}}
    <x-ui-sidebar-list label="Boards">
        @forelse($boards as $board)
            <x-ui-sidebar-item wire:key="sp-board-{{ $board->id }}" :href="route('servicepoint.boards.show', $board)" :active="$activeBoard === $board->id">
                @svg('heroicon-o-rectangle-stack', 'w-4 h-4 flex-shrink-0 text-[var(--nx-text)]')
                <span class="ml-2 text-sm truncate">{{ $board->name }}</span>
            </x-ui-sidebar-item>
        @empty
            <div class="px-1 py-1 text-xs text-[color:var(--nx-muted)]">Noch keine Boards</div>
        @endforelse
    </x-ui-sidebar-list>

    {{-- Collapsed: Icons-only --}}
    <div x-show="collapsed" class="px-2 py-2 border-b border-[color:var(--nx-line)]">
        <div class="flex flex-col gap-2">
            @foreach($items as $item)
                <a href="{{ route($item['route']) }}" wire:navigate title="{{ $item['label'] }}" aria-label="{{ $item['label'] }}"
                   class="{{ $collapsedLink }} {{ $isActive($item['active']) ? 'bg-[color:var(--nx-active)]' : 'hover:bg-[var(--nx-bg)]' }}">
                    @svg('heroicon-o-' . $item['icon'], 'w-5 h-5')
                </a>
            @endforeach
            <button type="button" wire:click="createBoard" title="Servicepoint-Board anlegen" aria-label="Servicepoint-Board anlegen" class="{{ $collapsedLink }} hover:bg-[var(--nx-bg)]">
                @svg('heroicon-o-plus-circle', 'w-5 h-5')
            </button>
            @foreach($boards as $board)
                <a href="{{ route('servicepoint.boards.show', $board) }}" wire:navigate wire:key="sp-board-c-{{ $board->id }}" title="{{ $board->name }}" aria-label="{{ $board->name }}"
                   class="{{ $collapsedLink }} {{ $activeBoard === $board->id ? 'bg-[color:var(--nx-active)]' : 'hover:bg-[var(--nx-bg)]' }}">
                    @svg('heroicon-o-rectangle-stack', 'w-5 h-5')
                </a>
            @endforeach
        </div>
    </div>
</div>
