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
Route::get('/boards/{servicepointBoard}', Board::class)
    ->name('servicepoint.boards.show');

Route::get('/tickets/{servicepointTicket}', Ticket::class)
    ->name('servicepoint.tickets.show');

Route::post('/tickets/{servicepointTicket}/unlock', function(\Platform\Servicepoint\Models\ServicepointTicket $servicepointTicket) {
    if ($servicepointTicket->isLocked() && $servicepointTicket->locked_by_user_id === \Illuminate\Support\Facades\Auth::id()) {
        $servicepointTicket->unlock();
    }
    return response()->noContent();
})->name('servicepoint.tickets.unlock');

Route::get('/slas', SlaIndex::class)->name('servicepoint.slas.index');
Route::get('/slas/{servicepointBoardSla}', SlaShow::class)->name('servicepoint.slas.show');

// Board-Health (Snapshot-Detail-Sicht pro Board)
Route::get('/boards/{servicepointBoard}/health', \Platform\Servicepoint\Livewire\BoardHealth::class)
    ->name('servicepoint.boards.health');

// Health-Index (teamweite Board-Snapshot-Aggregat-Sicht)
Route::get('/health-index', \Platform\Servicepoint\Livewire\HealthIndex::class)
    ->name('servicepoint.health-index');

// Embedded Teams Config (Servicepoint) – Platzhalter
Route::get('/embedded/teams/config', function() {
    return view('servicepoint::embedded.teams-config');
})->name('servicepoint.embedded.teams.config');
