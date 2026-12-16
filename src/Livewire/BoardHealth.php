<?php

namespace Platform\Servicepoint\Livewire;

use Carbon\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Platform\Servicepoint\Models\ServicepointBoard;
use Platform\Servicepoint\Models\ServicepointBoardSnapshot;
use Platform\Servicepoint\Services\ServicepointBoardSnapshotService;

class BoardHealth extends Component
{
    public ServicepointBoard $board;

    public int $trendDays = 30;

    public function mount(ServicepointBoard $servicepointBoard): void
    {
        $this->authorize('view', $servicepointBoard);
        $this->board = $servicepointBoard;
    }

    public function setTrendDays(int $days): void
    {
        $this->trendDays = max(7, min(180, $days));
    }

    public function refreshSnapshot(ServicepointBoardSnapshotService $service): void
    {
        $this->authorize('view', $this->board);
        $service->snapshot($this->board, 'manual');

        $this->dispatch('notifications:store', [
            'title' => 'Snapshot aktualisiert',
            'message' => 'Der Health-Stand wurde gerade neu berechnet.',
            'notice_type' => 'success',
            'noticable_type' => ServicepointBoard::class,
            'noticable_id' => $this->board->id,
        ]);
    }

    #[Layout('platform::layouts.app')]
    public function render()
    {
        $latest = ServicepointBoardSnapshot::with(['topTickets', 'people', 'slots'])
            ->where('servicepoint_board_id', $this->board->id)
            ->orderByDesc('taken_on')
            ->first();

        $from = Carbon::now()->subDays($this->trendDays - 1)->toDateString();
        $to = Carbon::now()->toDateString();

        $trend = ServicepointBoardSnapshot::where('servicepoint_board_id', $this->board->id)
            ->whereBetween('taken_on', [$from, $to])
            ->orderBy('taken_on')
            ->get([
                'id', 'taken_on',
                'health_score', 'health_color', 'worst_axis', 'axis_scores',
                'confidence_score',
                'tickets_open', 'tickets_done', 'tickets_overdue',
                'tickets_escalated', 'tickets_critical',
                'tickets_breaching_resolution',
                'story_points_open', 'story_points_done',
            ]);

        return view('servicepoint::livewire.board-health', [
            'board' => $this->board,
            'latest' => $latest,
            'trend' => $trend,
            'trendFrom' => $from,
            'trendTo' => $to,
        ]);
    }
}
