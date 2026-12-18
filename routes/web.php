<?php

/**
 * Servicepoint Web Routes
 * 
 * Diese Datei definiert alle Web-Routes für das Modul.
 * 
 * WICHTIG FÜR LLMs:
 * - Routes werden automatisch mit dem Modul-Prefix versehen (aus Config)
 * - Middleware wird automatisch hinzugefügt (web, auth, etc.)
 * - Route-Namen sollten mit dem Modul-Prefix beginnen
 * 
 * BEISPIEL:
 * Route::get('/', Dashboard::class)->name('servicepoint.dashboard');
 * 
 * Wird zu: /servicepoint/ (wenn prefix = 'servicepoint')
 * 
 * @see Platform\Core\Routing\ModuleRouter für Details
 */

use Platform\Servicepoint\Livewire\Board\Show as BoardShow;
use Platform\Servicepoint\Livewire\Dashboard;
use Platform\Servicepoint\Livewire\Health\Index as HealthIndex;
use Platform\Servicepoint\Livewire\Health\Show as HealthShow;
use Platform\Servicepoint\Livewire\MyTickets;
use Platform\Servicepoint\Livewire\Settings\Index as SettingsIndex;
use Platform\Servicepoint\Livewire\Sla\Index as SlaIndex;
use Platform\Servicepoint\Livewire\Sla\Show as SlaShow;
use Platform\Servicepoint\Livewire\Ticket\Show as TicketShow;
use Platform\Servicepoint\Livewire\Showcase;

/**
 * Dashboard Route
 *
 * Hauptübersicht des Moduls
 */
Route::get('/', Dashboard::class)->name('servicepoint.dashboard');

/**
 * Menüpunkte der Sidebar (vorerst leere Seiten)
 */
Route::get('/my-tickets', MyTickets::class)->name('servicepoint.my-tickets');
Route::get('/slas', SlaIndex::class)->name('servicepoint.slas.index');
Route::get('/slas/{sla}', SlaShow::class)->whereNumber('sla')->name('servicepoint.slas.show');
Route::get('/health', HealthIndex::class)->name('servicepoint.health.index');
Route::get('/health/{board}', HealthShow::class)->whereNumber('board')->name('servicepoint.health.show');

/**
 * Einstellungen (pflegbare Lookups: Prioritäten, Story Points, Eskalationsstufen)
 */
Route::get('/settings/{section?}', SettingsIndex::class)->name('servicepoint.settings');

/**
 * Boards
 */
Route::get('/boards/{board}', BoardShow::class)->name('servicepoint.boards.show');

/**
 * Tickets (vorerst Beispieldaten, nur UI)
 */
Route::get('/tickets/{ticket}', TicketShow::class)->whereNumber('ticket')->name('servicepoint.tickets.show');

/**
 * nx-Showcase Route
 *
 * Lebendes Verzeichnis aller x-nx-* Komponenten (Design-Referenz).
 */
Route::get('/showcase', Showcase::class)->name('servicepoint.showcase');

/**
 * Weitere Routes hinzufügen:
 *
 * Route::get('/entities', Entity\Index::class)->name('servicepoint.entities.index');
 * Route::get('/entities/{entity}', Entity\Show::class)->name('servicepoint.entities.show');
 */
