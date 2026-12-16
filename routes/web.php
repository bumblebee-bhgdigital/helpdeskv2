<?php

use Platform\Servicepoint\Livewire\Dashboard;
use Platform\Servicepoint\Livewire\MyTickets;
use Platform\Servicepoint\Livewire\Board;
use Platform\Servicepoint\Livewire\Ticket;
use Platform\Servicepoint\Livewire\Sla\Index as SlaIndex;
use Platform\Servicepoint\Livewire\Sla\Show as SlaShow;

Route::get('/', Dashboard::class)->name('servicepoint.dashboard');
Route::get('/my-tickets', MyTickets::class)->name('servicepoint.my-tickets');

// Model-Binding: Parameter == Modelname in camelCase
Route::get('/boards/{helpdeskBoard}', Board::class)
    ->name('servicepoint.boards.show');

Route::get('/tickets/{helpdeskTicket}', Ticket::class)
    ->name('servicepoint.tickets.show');

Route::post('/tickets/{helpdeskTicket}/unlock', function(\Platform\Servicepoint\Models\HelpdeskTicket $helpdeskTicket) {
    if ($helpdeskTicket->isLocked() && $helpdeskTicket->locked_by_user_id === \Illuminate\Support\Facades\Auth::id()) {
        $helpdeskTicket->unlock();
    }
    return response()->noContent();
})->name('servicepoint.tickets.unlock');

Route::get('/slas', SlaIndex::class)->name('servicepoint.slas.index');
Route::get('/slas/{helpdeskBoardSla}', SlaShow::class)->name('servicepoint.slas.show');

// Board-Health (Snapshot-Detail-Sicht pro Board)
Route::get('/boards/{helpdeskBoard}/health', \Platform\Servicepoint\Livewire\BoardHealth::class)
    ->name('servicepoint.boards.health');

// Health-Index (teamweite Board-Snapshot-Aggregat-Sicht)
Route::get('/health-index', \Platform\Servicepoint\Livewire\HealthIndex::class)
    ->name('servicepoint.health-index');

// Embedded Teams Config (Helpdesk) – Platzhalter
Route::get('/embedded/teams/config', function() {
    return view('servicepoint::embedded.teams-config');
})->name('servicepoint.embedded.teams.config');
