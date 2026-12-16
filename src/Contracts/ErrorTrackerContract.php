<?php

namespace Platform\Servicepoint\Contracts;

use Platform\Servicepoint\Models\ServicepointErrorOccurrence;
use Throwable;

interface ErrorTrackerContract
{
    /**
     * Erfasst einen Fehler und erstellt bei Bedarf ein Ticket
     *
     * @param Throwable $e Die aufgetretene Exception
     * @param array $context Zusätzlicher Kontext (http_code, url, user_id, etc.)
     * @return ServicepointErrorOccurrence|null Die erstellte oder aktualisierte Occurrence
     */
    public function capture(Throwable $e, array $context = []): ?ServicepointErrorOccurrence;

    /**
     * Findet alle offenen Occurrences für ein Board
     *
     * @param int $boardId Die Board-ID
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getOpenOccurrences(int $boardId): \Illuminate\Database\Eloquent\Collection;

    /**
     * Findet alle Occurrences für ein Board
     *
     * @param int $boardId Die Board-ID
     * @param string|null $status Status-Filter (open, acknowledged, resolved, ignored)
     * @param int $limit Maximale Anzahl
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getOccurrences(
        int $boardId,
        ?string $status = null,
        int $limit = 50
    ): \Illuminate\Database\Eloquent\Collection;
}
