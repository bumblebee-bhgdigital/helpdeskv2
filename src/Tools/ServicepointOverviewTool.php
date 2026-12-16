<?php

namespace Platform\Servicepoint\Tools;

use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;

class ServicepointOverviewTool implements ToolContract, ToolMetadataContract
{
    public function getName(): string
    {
        return 'servicepoint.overview.GET';
    }

    public function getDescription(): string
    {
        return 'GET /servicepoint/overview - Zeigt Übersicht über Servicepoint-Konzepte (Boards/Slots/Groups/Tickets) und die wichtigsten Beziehungen. REST-Parameter: keine.';
    }

    public function getSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => new \stdClass(),
            'required' => [],
        ];
    }

    public function execute(array $arguments, ToolContext $context): ToolResult
    {
        try {
            return ToolResult::success([
                'module' => 'servicepoint',
                'scope' => [
                    'team_scoped' => true,
                    'access_rule' => 'Wer Team-Mitglied ist, darf im Servicepoint arbeiten. Zusätzlich greifen Policies (Board/Ticket).',
                ],
                'concepts' => [
                    'boards' => [
                        'model' => 'Platform\\Servicepoint\\Models\\ServicepointBoard',
                        'table' => 'servicepoint_boards',
                        'keys' => ['id', 'uuid', 'name', 'team_id', 'user_id', 'order'],
                    ],
                    'board_slots' => [
                        'model' => 'Platform\\Servicepoint\\Models\\ServicepointBoardSlot',
                        'table' => 'servicepoint_board_slots',
                        'keys' => ['id', 'uuid', 'servicepoint_board_id', 'name', 'order'],
                    ],
                    'ticket_groups' => [
                        'model' => 'Platform\\Servicepoint\\Models\\ServicepointTicketGroup',
                        'table' => 'servicepoint_ticket_groups',
                        'keys' => ['id', 'uuid', 'team_id', 'user_id', 'name', 'order'],
                    ],
                    'tickets' => [
                        'model' => 'Platform\\Servicepoint\\Models\\ServicepointTicket',
                        'table' => 'servicepoint_tickets',
                        'keys' => ['id', 'uuid', 'team_id', 'user_id', 'user_in_charge_id', 'title', 'priority', 'is_done'],
                    ],
                ],
                'backlog' => [
                    'description' => 'Tickets ohne slot_id (null) befinden sich im Backlog – sie sind keinem Slot zugeordnet.',
                    'create' => 'Ticket ohne slot_id erstellen = Backlog.',
                    'move_to_backlog' => 'slot_id auf null setzen = Ticket zurück in den Backlog.',
                    'filter_backlog' => 'Backlog-Tickets filtern: filters=[{field: "slot_id", op: "is_null"}].',
                ],
                'relationships' => [
                    'board -> slots -> tickets',
                    'ticket_group -> tickets',
                    'ticket belongsTo team + optional owner/assignee',
                    'ticket ohne slot_id = Backlog (keinem Slot zugeordnet)',
                ],
                'related_tools' => [
                    'boards' => [
                        'list' => 'servicepoint.boards.GET',
                        'get' => 'servicepoint.board.GET',
                        'create' => 'servicepoint.boards.POST',
                        'update' => 'servicepoint.boards.PUT',
                        'delete' => 'servicepoint.boards.DELETE',
                    ],
                    'board_slots' => [
                        'list' => 'servicepoint.board_slots.GET',
                        'get' => 'servicepoint.board_slot.GET',
                        'create' => 'servicepoint.board_slots.POST',
                        'update' => 'servicepoint.board_slots.PUT',
                        'delete' => 'servicepoint.board_slots.DELETE',
                    ],
                    'ticket_groups' => [
                        'list' => 'servicepoint.ticket_groups.GET',
                        'get' => 'servicepoint.ticket_group.GET',
                        'create' => 'servicepoint.ticket_groups.POST',
                        'update' => 'servicepoint.ticket_groups.PUT',
                        'delete' => 'servicepoint.ticket_groups.DELETE',
                    ],
                    'tickets' => [
                        'list' => 'servicepoint.tickets.GET',
                        'get' => 'servicepoint.ticket.GET',
                        'create' => 'servicepoint.tickets.POST',
                        'update' => 'servicepoint.tickets.PUT',
                        'delete' => 'servicepoint.tickets.DELETE',
                        'bulk_update' => 'servicepoint.tickets.bulk.PUT',
                        'bulk_create' => 'servicepoint.tickets.bulk.POST',
                        'bulk_delete' => 'servicepoint.tickets.bulk.DELETE',
                    ],
                ],
            ]);
        } catch (\Throwable $e) {
            return ToolResult::error('EXECUTION_ERROR', 'Fehler beim Laden der Servicepoint-Übersicht: ' . $e->getMessage());
        }
    }

    public function getMetadata(): array
    {
        return [
            'category' => 'overview',
            'tags' => ['overview', 'help', 'servicepoint', 'boards', 'tickets'],
            'read_only' => true,
            'requires_auth' => true,
            'requires_team' => true,
            'risk_level' => 'safe',
            'idempotent' => true,
        ];
    }
}


