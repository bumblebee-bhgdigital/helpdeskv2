<?php

/**
 * Servicepoint Configuration
 * 
 * Diese Config-Datei definiert die Konfiguration für das Modul.
 * 
 * WICHTIG FÜR LLMs:
 * - Alle Routes müssen mit dem Modul-Prefix beginnen
 * 
 * @see Platform\Core\PlatformCore::registerModule() für Details zur Modul-Registrierung
 */

return [
    /**
     * Routing-Konfiguration
     * 
     * 'mode': 'path' = /servicepoint/... (Standard)
     *         'subdomain' = servicepoint.domain.com/... (Alternative)
     * 'prefix': URL-Präfix für alle Routes
     */
    'routing' => [
        'mode' => env('SERVICEPOINT_MODE', 'path'),
        'prefix' => 'servicepoint',
    ],
    
    /**
     * Guard für Authentication
     * Standard: 'web'
     */
    'guard' => 'web',

    /**
     * Navigation-Konfiguration
     * 
     * Definiert, wie das Modul in der Hauptnavigation erscheint.
     * 'route': Route-Name für den Link
     * 'icon': Heroicon-Name (ohne heroicon-o- Präfix)
     * 'order': Sortier-Reihenfolge (niedrigere Zahlen = weiter oben)
     */
    'navigation' => [
        'route' => 'servicepoint.dashboard',
        'icon'  => 'heroicon-o-lifebuoy',
        'order' => 100, // Hohe Zahl = weiter unten in der Navigation
    ],

    /**
     * Sidebar-Konfiguration
     * 
     * Definiert die Sidebar-Struktur für das Modul.
     * 
     * Struktur:
     * - 'group': Gruppenname (optional)
     * - 'items': Array von Sidebar-Items
     *   - 'label': Anzeige-Text
     *   - 'route': Route-Name
     *   - 'icon': Heroicon-Name
     * 
     * Alternative: 'dynamic' für dynamische Listen (z.B. aus Datenbank)
     *   - 'model': Model-Klasse
     *   - 'team_based': true/false (nach Team filtern)
     *   - 'order_by': Sortier-Feld
     *   - 'route': Basis-Route (wird mit ID erweitert)
     *   - 'icon': Icon für alle Items
     *   - 'label_key': Feldname für Label
     */
    'sidebar' => [
        [
            'group' => 'Allgemein',
            'items' => [
                ['label' => 'Dashboard', 'route' => 'servicepoint.dashboard', 'icon' => 'heroicon-o-chart-bar'],
                ['label' => 'Meine Tickets', 'route' => 'servicepoint.my-tickets', 'icon' => 'heroicon-o-home'],
                ['label' => 'SLA-Verwaltung', 'route' => 'servicepoint.slas.index', 'icon' => 'heroicon-o-clock'],
                ['label' => 'Health-Index', 'route' => 'servicepoint.health.index', 'icon' => 'heroicon-o-heart'],
                ['label' => 'Einstellungen', 'route' => 'servicepoint.settings', 'icon' => 'heroicon-o-cog-6-tooth'],
            ],
        ],
    ],
];
