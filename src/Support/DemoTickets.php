<?php

namespace Platform\Servicepoint\Support;

/**
 * Erfundene Beispiel-Tickets, nur für die Oberfläche.
 * Es wird nichts gespeichert; die echte Logik kommt später.
 *
 * column: 'backlog', Index der Board-Spalte (0, 1, …) oder 'done'.
 */
class DemoTickets
{
    public const PRIORITIES = [
        'low' => ['label' => 'Niedrig', 'variant' => 'neutral'],
        'normal' => ['label' => 'Normal', 'variant' => 'info'],
        'high' => ['label' => 'Hoch', 'variant' => 'danger'],
    ];

    public const STORY_POINTS = ['xs' => 1, 's' => 2, 'm' => 3, 'l' => 5, 'xl' => 8, 'xxl' => 13];

    public static function all(): array
    {
        return [
            ['id' => 2418, 'column' => 'backlog', 'title' => 'WLAN in der Filiale bricht jede Stunde ab', 'description' => 'Seit gestern Mittag verlieren Kasse und Tablets ungefähr einmal pro Stunde die Verbindung. Nach zwei Minuten geht es von selbst wieder.', 'priority' => 'high', 'sp' => 'm', 'contact' => 'Petra Sommer', 'email' => 'p.sommer@example.com', 'assignee' => 'Mira Kaya', 'age' => 'vor 3 Std.', 'due' => null, 'escalated' => true],
            ['id' => 2417, 'column' => 'backlog', 'title' => 'Zugang für neue Kollegin ab Januar', 'description' => 'Zum 1. Januar startet eine neue Kollegin im Einkauf. Wir brauchen Postfach, Laptop und Zugriff auf das Bestellportal.', 'priority' => 'normal', 'sp' => 's', 'contact' => 'Jonas Becker', 'email' => 'j.becker@example.com', 'assignee' => null, 'age' => 'vor 7 Std.', 'due' => '02.01.2027', 'escalated' => false],
            ['id' => 2415, 'column' => 'backlog', 'title' => 'Drucker im Büro zieht kein Papier ein', 'description' => 'Fach 2 meldet dauerhaft Papierstau, obwohl nichts klemmt.', 'priority' => 'low', 'sp' => 'xs', 'contact' => 'Lena Hoffmann', 'email' => 'l.hoffmann@example.com', 'assignee' => null, 'age' => 'vor 1 Tag', 'due' => null, 'escalated' => false],
            ['id' => 2409, 'column' => 0, 'title' => 'Bestellportal zeigt falsche Lieferadresse', 'description' => 'Bei Sammelbestellungen wird immer die alte Adresse der Zentrale übernommen. Zwei Lieferungen sind schon falsch angekommen.', 'priority' => 'high', 'sp' => 'l', 'contact' => 'Petra Sommer', 'email' => 'p.sommer@example.com', 'assignee' => 'Mira Kaya', 'age' => 'vor 2 Tagen', 'due' => '15.12.2026', 'escalated' => false],
            ['id' => 2411, 'column' => 0, 'title' => 'Kasse 1 geht nicht an', 'description' => 'Nach dem Stromausfall heute früh startet Kasse 1 nicht mehr. Die Lampe am Netzteil leuchtet.', 'priority' => 'normal', 'sp' => 's', 'contact' => 'Tom Weber', 'email' => 't.weber@example.com', 'assignee' => 'Felix Braun', 'age' => 'vor 5 Std.', 'due' => null, 'escalated' => false],
            ['id' => 2402, 'column' => 1, 'title' => 'Kalender wird auf dem Handy nicht aktualisiert', 'description' => 'Termine aus Outlook erscheinen erst nach Stunden auf dem Diensthandy.', 'priority' => 'low', 'sp' => 's', 'contact' => 'Sara Klein', 'email' => 's.klein@example.com', 'assignee' => 'Felix Braun', 'age' => 'vor 4 Tagen', 'due' => null, 'escalated' => false],
            ['id' => 2398, 'column' => 'done', 'title' => 'Passwort für das Bestellportal zurücksetzen', 'description' => 'Konto nach drei Fehlversuchen gesperrt.', 'priority' => 'normal', 'sp' => 'xs', 'contact' => 'Jonas Becker', 'email' => 'j.becker@example.com', 'assignee' => 'Mira Kaya', 'age' => 'vor 6 Tagen', 'due' => null, 'escalated' => false],
            ['id' => 2391, 'column' => 'done', 'title' => 'Neuer Monitor für den Empfang', 'description' => 'Der alte Monitor flackert.', 'priority' => 'low', 'sp' => 's', 'contact' => 'Lena Hoffmann', 'email' => 'l.hoffmann@example.com', 'assignee' => 'Felix Braun', 'age' => 'vor 1 Woche', 'due' => null, 'escalated' => false],
        ];
    }

    public static function find(int $id): ?array
    {
        foreach (self::all() as $ticket) {
            if ($ticket['id'] === $id) {
                return $ticket;
            }
        }

        return null;
    }

    /**
     * Verteilt die Beispiele auf die Spalten eines Boards.
     * Tickets für Spalten, die das Board nicht hat, landen in der letzten.
     */
    public static function forColumns(int $slotCount): array
    {
        $columns = ['backlog' => [], 'slots' => array_fill(0, $slotCount, []), 'done' => []];

        foreach (self::all() as $ticket) {
            $c = $ticket['column'];
            if ($c === 'backlog' || $c === 'done') {
                $columns[$c][] = $ticket;
            } elseif ($slotCount > 0) {
                $columns['slots'][min($c, $slotCount - 1)][] = $ticket;
            } else {
                $columns['backlog'][] = $ticket;
            }
        }

        return $columns;
    }
}
