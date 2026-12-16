<?php

namespace Platform\Servicepoint\Livewire;

use Livewire\Component;
use Illuminate\Support\Facades\Auth;
use Platform\Servicepoint\Models\ServicepointTicket;

class TicketPreviewCard extends Component
{
    public ServicepointTicket $ticket;

    public function render()
    {   
        return view('servicepoint::livewire.ticket-preview-card');
    }
}
