<?php

namespace Platform\Servicepoint\Livewire;

use Livewire\Component;
use Platform\Servicepoint\Models\ServicepointTicketGroup;
use Livewire\Attributes\On; 

class TicketGroupSettingsModal extends Component
{
    public $modalShow;
    public $ticketGroup;

    public function rules(): array
    {
        return [
            'ticketGroup.name' => 'required|string|max:255',
        ];
    }

    #[On('open-modal-ticket-group-settings')] 
    public function openModalTicketGroupSettings($ticketGroupId)
    {
        $this->ticketGroup = ServicepointTicketGroup::findOrFail($ticketGroupId);
        $this->modalShow = true;
    }

    public function mount()
    {
        $this->modalShow = false;
    }

    public function save()
    {
        $this->ticketGroup->save();
        $this->reset('ticketGroup');
        $this->dispatch('ticketGroupUpdated');
        $this->closeModal();
    }

    public function deleteTicketGroup(): void
    {
        $this->ticketGroup->delete();
        $this->reset('ticketGroup');
        $this->dispatch('ticketGroupUpdated');
        $this->closeModal();
    }

    public function closeModal()
    {
        $this->modalShow = false;
    }

    public function render()
    {
        return view('servicepoint::livewire.ticket-group-settings-modal')->layout('platform::layouts.app');
    }
}
