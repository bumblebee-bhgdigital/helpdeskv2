@props(['ticket'])

@php
    $isDone = $ticket->is_done ?? false;
    $isEscalated = $ticket->isEscalated() ?? false;
    $isCritical = $ticket->isCritical() ?? false;

    // CRM Contact via EntityLink
    $crmContact = null;
    if (class_exists(\Platform\Crm\Models\CrmContact::class)) {
        try {
            $linkService = app(\Platform\Core\Services\EntityLinkService::class);
            $links = $linkService->getLinked(
                $ticket->team_id,
                get_class($ticket),
                $ticket->id,
                \Platform\Crm\Models\CrmContact::class,
                'crm_contact',
            );
            if ($links->isNotEmpty()) {
                $linked = $links->first()->getLinkedEntity(get_class($ticket), $ticket->id);
                $crmContact = \Platform\Crm\Models\CrmContact::find($linked['id']);
            }
        } catch (\Throwable $e) {}
    }

    // --- Hilfsvariablen für die neue Kachel-Struktur ---

    // Linker Statusbalken: bei Eskalation Eskalations-Farbe, sonst Priorität.
    $barColor = $isEscalated
        ? match ($ticket->escalation_level?->color()) {
            'yellow' => 'bg-amber-400',
            'orange' => 'bg-orange-400',
            'red'    => 'bg-red-500',
            'purple' => 'bg-purple-500',
            default  => 'bg-gray-300',
        }
        : match ($ticket->priority) {
            \Platform\Servicepoint\Enums\TicketPriority::High   => 'bg-red-500',
            \Platform\Servicepoint\Enums\TicketPriority::Normal => 'bg-blue-500',
            \Platform\Servicepoint\Enums\TicketPriority::Low    => 'bg-gray-300',
            default => 'bg-gray-200',
        };

    // Verantwortlicher
    $userInCharge = $ticket->userInCharge ?? null;
    $inChargeName = $userInCharge?->name ?? $userInCharge?->email ?? null;
    $initials = $userInCharge ? mb_strtoupper(mb_substr($inChargeName ?? 'U', 0, 1)) : null;
    // Anzeige-Name mit abgekürztem Vornamen: "Christian Wolf" → "C. Wolf"
    $inChargeLabel = $inChargeName;
    if ($inChargeName) {
        $nameParts = preg_split('/\s+/', trim($inChargeName), -1, PREG_SPLIT_NO_EMPTY);
        if (count($nameParts) > 1) {
            $inChargeLabel = mb_strtoupper(mb_substr($nameParts[0], 0, 1)).'. '.implode(' ', array_slice($nameParts, 1));
        }
    }

    // GitHub-Repos
    $githubRepos = $ticket->githubRepositories();
    $githubRepoCount = $githubRepos->count();

    // Definition of Done
    $dodProgress = $ticket->dod_progress;
    $hasDod = $dodProgress['total'] > 0;
@endphp
<x-ui-kanban-card
    :title="''"
    :sortable-id="$ticket->id"
    :href="route('servicepoint.tickets.show', $ticket)"
>
    <div class="relative group/card flex gap-3">
        <!-- Lösch-Icon -->
        <div class="absolute -top-1 -right-1 opacity-0 group-hover/card:opacity-100 transition-opacity z-10">
            <button
                type="button"
                wire:click.stop.prevent="deleteTicket({{ $ticket->id }})"
                wire:confirm="Ticket wirklich löschen?"
                class="p-1 rounded hover:bg-red-50 text-gray-400 hover:text-red-600 transition-colors"
                title="Ticket löschen"
            >
                @svg('heroicon-o-trash', 'w-3.5 h-3.5')
            </button>
        </div>

        <!-- Linker Dringlichkeits-/Eskalations-Balken -->
        <div aria-hidden="true" class="w-1 self-stretch shrink-0 rounded-full {{ $barColor }}"></div>

        <!-- Karteninhalt -->
        <div class="flex-1 min-w-0">

            <!-- Kopfzeile: Ticket-Nummer + Prioritäts-Badge -->
            <div class="flex items-center justify-between gap-2 mb-1.5">
                <span class="text-[11px] font-semibold text-gray-400">#{{ $ticket->id }}</span>
                @if($ticket->priority)
                    <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-medium {{ $ticket->priority->badgeClasses() }}">
                        <span class="w-1.5 h-1.5 rounded-full {{ $ticket->priority->dotClass() }}"></span>
                        {{ $ticket->priority->label() }}
                    </span>
                @endif
            </div>

            <!-- Eskalation + Story Points -->
            @if($isEscalated || $ticket->story_points)
                <div class="mb-2 flex flex-wrap items-center gap-1.5">
                    @if($isEscalated)
                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-medium {{ $isCritical ? 'bg-red-100 text-red-800' : 'bg-amber-100 text-amber-800' }}">
                            @svg('heroicon-o-fire','w-3 h-3')
                            <span>{{ $isCritical ? 'Kritisch' : 'Eskaliert' }}</span>
                            @if(($ticket->escalation_count ?? 0) > 0)
                                <span title="Eskalationen: {{ $ticket->escalation_count }}x">({{ $ticket->escalation_count }})</span>
                            @endif
                        </span>
                    @endif
                    @if($ticket->story_points)
                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-medium bg-gray-100 text-gray-600">
                            @svg('heroicon-o-sparkles','w-3 h-3')
                            <span>SP {{ is_object($ticket->story_points) ? ($ticket->story_points->points() ?? $ticket->story_points) : $ticket->story_points }}</span>
                        </span>
                    @endif
                </div>
            @endif

            <!-- Titel (durchgestrichen wenn erledigt) -->
            <div class="mb-1.5 flex items-start gap-1.5">
                @if($ticket->is_locked)
                    <span class="mt-0.5 shrink-0" title="Ticket ist gesperrt">
                        @svg('heroicon-o-lock-closed', 'w-3.5 h-3.5 text-amber-500')
                    </span>
                @endif
                <h4 class="text-[13px] font-medium text-gray-900 m-0 {{ $isDone ? 'line-through text-gray-400' : '' }}">
                    {{ $ticket->title }}
                </h4>
            </div>

            <!-- Beschreibung -->
            @if($ticket->description)
                <p class="text-xs text-gray-400 m-0 mb-2 line-clamp-2">
                    {{ Str::limit($ticket->description, 80) }}
                </p>
            @endif

            <!-- Meta verdichtet: Team, Board, CRM, GitHub -->
            @if($ticket->team || $ticket->servicepointBoard || $crmContact || $githubRepoCount > 0)
                <div class="space-y-1 mb-2">
                    @if($ticket->team)
                        <div class="flex items-center gap-1 text-[11px] text-gray-400 min-w-0">
                            @svg('heroicon-o-user-group','w-3 h-3 shrink-0')
                            <span class="truncate">{{ $ticket->team->name }}</span>
                        </div>
                    @endif
                    @if($ticket->servicepointBoard)
                        <div class="flex items-center gap-1 text-[11px] text-gray-400 min-w-0">
                            @svg('heroicon-o-rectangle-stack','w-3 h-3 shrink-0')
                            <span class="truncate">{{ $ticket->servicepointBoard->name }}</span>
                        </div>
                    @endif
                    @if($crmContact)
                        <div class="flex items-center gap-1 text-[11px] text-gray-400 min-w-0">
                            @svg('heroicon-o-user','w-3 h-3 shrink-0')
                            <span class="truncate">{{ $crmContact->first_name }} {{ $crmContact->last_name }}</span>
                        </div>
                    @endif
                    @if($githubRepoCount > 0)
                        <div class="flex items-start gap-1 text-[11px] text-gray-400 min-w-0">
                            @svg('heroicon-o-code-bracket','w-3 h-3 mt-0.5 shrink-0')
                            <div class="flex flex-wrap gap-1 min-w-0">
                                @foreach($githubRepos as $repo)
                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] leading-tight bg-gray-100 text-gray-500 truncate max-w-[9rem]" title="{{ $repo->full_name }}">{{ $repo->name ?? $repo->full_name }}</span>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            @endif

            <!-- Fußzeile: Verantwortlicher + relative Eingangszeit -->
            @if($userInCharge || $ticket->created_at)
                <div class="mt-2 pt-2 border-t border-gray-200/60 flex items-center justify-between gap-2">
                    @if($userInCharge)
                        <span class="inline-flex items-center gap-1.5 text-[11px] text-gray-500 min-w-0">
                            @if($userInCharge->avatar)
                                <img src="{{ $userInCharge->avatar }}" alt="{{ $userInCharge->name ?? $userInCharge->email }}" class="w-4 h-4 rounded-full object-cover shrink-0">
                            @else
                                <span class="inline-flex items-center justify-center w-4 h-4 rounded-full bg-gray-100 border border-gray-200 text-[9px] text-gray-500 shrink-0">{{ $initials }}</span>
                            @endif
                            <span class="truncate max-w-[7rem]" title="{{ $inChargeName }}">{{ $inChargeLabel }}</span>
                        </span>
                    @else
                        <span></span>
                    @endif
                    @if($ticket->created_at)
                        <span class="inline-flex items-center gap-1 text-[11px] text-gray-400 shrink-0" title="{{ $ticket->created_at->format('d.m.Y H:i') }}">
                            @svg('heroicon-o-clock','w-3 h-3')
                            <span>{{ $ticket->created_at->diffForHumans() }}</span>
                        </span>
                    @endif
                </div>
            @endif

            <!-- DoD (Definition of Done) Fortschrittsanzeige -->
            @if($hasDod)
                <div class="mt-2 pt-2 border-t border-gray-200/60">
                    <div class="flex items-center justify-between mb-1.5">
                        <span class="text-xs text-gray-400 flex items-center gap-1">
                            @svg('heroicon-o-clipboard-document-check', 'w-3 h-3')
                            DoD
                        </span>
                        <span class="text-xs font-medium {{ $dodProgress['percentage'] === 100 ? 'text-green-600' : 'text-[#049b5c]' }}">
                            {{ $dodProgress['completed'] }}/{{ $dodProgress['total'] }}
                        </span>
                    </div>
                    <div class="w-full bg-gray-100 rounded-full h-1.5 overflow-hidden">
                        <div
                            class="h-1.5 rounded-full transition-all duration-300 {{ $dodProgress['percentage'] === 100 ? 'bg-green-500' : 'bg-[#049b5c]' }}"
                            style="width: {{ $dodProgress['percentage'] }}%"
                        ></div>
                    </div>
                </div>
            @endif

        </div>
    </div>
</x-ui-kanban-card>
