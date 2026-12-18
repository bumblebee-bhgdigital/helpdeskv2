{{--
    Servicepoint-Sidebar (nx-Design-System: nur var(--nx-*) Tokens).
    Aufbau wie im Mockup. „Servicepoint-Board anlegen“ und die Board-Liste
    kommen mit den Boards in der nächsten Stufe dazu.
--}}
@php
    $items = [
        ['route' => 'servicepoint.dashboard', 'active' => 'servicepoint.dashboard', 'icon' => 'chart-bar', 'label' => 'Dashboard'],
        ['route' => 'servicepoint.my-tickets', 'active' => 'servicepoint.my-tickets', 'icon' => 'home', 'label' => 'Meine Tickets'],
        ['route' => 'servicepoint.slas.index', 'active' => 'servicepoint.slas.*', 'icon' => 'clock', 'label' => 'SLA-Verwaltung'],
        ['route' => 'servicepoint.health.index', 'active' => 'servicepoint.health.*', 'icon' => 'heart', 'label' => 'Health-Index'],
    ];
@endphp

<div>
    {{-- Modul Header --}}
    <div x-show="!collapsed" class="p-3 text-sm italic text-[var(--nx-text)] uppercase border-b border-[color:var(--nx-line)] mb-2">
        Servicepoint
    </div>

    {{-- Abschnitt: Allgemein --}}
    <x-ui-sidebar-list label="Allgemein">
        @foreach($items as $item)
            <x-ui-sidebar-item :href="route($item['route'])" :active="request()->routeIs($item['active'])">
                @svg('heroicon-o-' . $item['icon'], 'w-4 h-4 text-[var(--nx-text)]')
                <span class="ml-2 text-sm">{{ $item['label'] }}</span>
            </x-ui-sidebar-item>
        @endforeach
    </x-ui-sidebar-list>

    {{-- Collapsed: Icons-only --}}
    <div x-show="collapsed" class="px-2 py-2 border-b border-[color:var(--nx-line)]">
        <div class="flex flex-col gap-2">
            @foreach($items as $item)
                <a href="{{ route($item['route']) }}" wire:navigate title="{{ $item['label'] }}" aria-label="{{ $item['label'] }}"
                   class="flex items-center justify-center p-2 rounded-md text-[var(--nx-text)] {{ request()->routeIs($item['active']) ? 'bg-[color:var(--nx-active)]' : 'hover:bg-[var(--nx-bg)]' }}">
                    @svg('heroicon-o-' . $item['icon'], 'w-5 h-5')
                </a>
            @endforeach
        </div>
    </div>
</div>
