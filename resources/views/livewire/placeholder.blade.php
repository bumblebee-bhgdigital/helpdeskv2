{{-- Leere Seite für Menüpunkte, die in einer späteren Stufe gebaut werden. --}}
<x-ui-page>
    <x-slot name="navbar">
        <x-ui-page-navbar title="Servicepoint" />
    </x-slot>

    <x-slot name="actionbar">
        <x-ui-page-actionbar :breadcrumbs="[
            ['label' => 'Servicepoint', 'icon' => 'lifebuoy', 'route' => 'servicepoint.dashboard'],
            ['label' => $title],
        ]" />
    </x-slot>

    <x-ui-page-container width="contained" spacing="space-y-6">
        <x-nx-card>
            <x-nx-empty :icon="'heroicon-o-' . $icon">
                {{ $text }}
            </x-nx-empty>
        </x-nx-card>
    </x-ui-page-container>
</x-ui-page>
