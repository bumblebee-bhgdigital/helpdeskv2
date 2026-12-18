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

    /** Beispiel-Nutzerin, aus deren Sicht „Meine Tickets“ gezeigt wird. */
    public const ME = 'Mira Kaya';

    /** Namen der Beispiel-Spalten (Index wie bei 'column'). */
    public const SLOT_NAMES = ['In Bearbeitung', 'Wartet auf Kunde'];

    public const STORY_POINTS = ['xs' => 1, 's' => 2, 'm' => 3, 'l' => 5, 'xl' => 8, 'xxl' => 13];

    public static function all(): array
    {
        return [
            ['id' => 2418, 'column' => 'backlog', 'title' => 'WLAN in der Filiale bricht jede Stunde ab', 'description' => 'Seit gestern Mittag verlieren Kasse und Tablets ungefähr einmal pro Stunde die Verbindung. Nach zwei Minuten geht es von selbst wieder.', 'priority' => 'high', 'sp' => 'm', 'contact' => 'Petra Sommer', 'email' => 'p.sommer@example.com', 'assignee' => 'Mira Kaya', 'age' => 'vor 3 Std.', 'due' => null, 'escalated' => true],
            ['id' => 2417, 'column' => 'backlog', 'title' => 'Zugang für neue Kollegin ab Januar', 'description' => 'Zum 1. Januar startet eine neue Kollegin im Einkauf. Wir brauchen Postfach, Laptop und Zugriff auf das Bestellportal.', 'priority' => 'normal', 'sp' => 's', 'contact' => 'Jonas Becker', 'email' => 'j.becker@example.com', 'assignee' => null, 'age' => 'vor 7 Std.', 'due' => '02.01.2027', 'escalated' => false],
            ['id' => 2415, 'column' => 'backlog', 'title' => 'Drucker im Büro zieht kein Papier ein', 'description' => 'Fach 2 meldet dauerhaft Papierstau, obwohl nichts klemmt.', 'priority' => 'low', 'sp' => 'xs', 'contact' => 'Lena Hoffmann', 'email' => 'l.hoffmann@example.com', 'assignee' => null, 'age' => 'vor 1 Tag', 'due' => null, 'escalated' => false],
            ['id' => 2409, 'column' => 0, 'title' => 'Bestellportal zeigt falsche Lieferadresse', 'description' => 'Bei Sammelbestellungen wird immer die alte Adresse der Zentrale übernommen. Zwei Lieferungen sind schon falsch angekommen.', 'priority' => 'high', 'sp' => 'l', 'contact' => 'Petra Sommer', 'email' => 'p.sommer@example.com', 'assignee' => 'Mira Kaya', 'age' => 'vor 2 Tagen', 'due' => '15.12.2026', 'escalated' => false],
            ['id' => 2411, 'column' => 0, 'title' => 'Kasse 1 geht nicht an', 'description' => 'Nach dem Stromausfall heute früh startet Kasse 1 nicht mehr. Die Lampe am Netzteil leuchtet.', 'priority' => 'normal', 'sp' => 's', 'contact' => 'Tom Weber', 'email' => 't.weber@example.com', 'assignee' => 'Felix Braun', 'age' => 'vor 5 Std.', 'due' => null, 'escalated' => false],
            ['id' => 2402, 'column' => 1, 'title' => 'Kalender wird auf dem Handy nicht aktualisiert', 'description' => 'Termine aus Outlook erscheinen erst nach Stunden auf dem Diensthandy.', 'priority' => 'low', 'sp' => 's', 'contact' => 'Sara Klein', 'email' => 's.klein@example.com', 'assignee' => 'Mira Kaya', 'age' => 'vor 4 Tagen', 'due' => null, 'escalated' => false],
            ['id' => 2398, 'column' => 'done', 'title' => 'Passwort für das Bestellportal zurücksetzen', 'description' => 'Konto nach drei Fehlversuchen gesperrt.', 'priority' => 'normal', 'sp' => 'xs', 'contact' => 'Jonas Becker', 'email' => 'j.becker@example.com', 'assignee' => 'Mira Kaya', 'age' => 'vor 6 Tagen', 'due' => null, 'escalated' => false],
            ['id' => 2391, 'column' => 'done', 'title' => 'Neuer Monitor für den Empfang', 'description' => 'Der alte Monitor flackert.', 'priority' => 'low', 'sp' => 's', 'contact' => 'Lena Hoffmann', 'email' => 'l.hoffmann@example.com', 'assignee' => 'Felix Braun', 'age' => 'vor 1 Woche', 'due' => null, 'escalated' => false],
        ];
    }

    /**
     * Beispiel-E-Mails eines Tickets (älteste zuerst). Tickets ohne eigenen
     * Verlauf bekommen ihre Beschreibung als erste eingehende Mail.
     */
    public static function messages(array $ticket): array
    {
        $support = 'support@example.com';

        if ($ticket['id'] === 2409) {
            $sig = "Petra Sommer\nEinkauf\nBeispiel Handel GmbH\nMusterstraße 12 · 12345 Musterstadt\nTel. 01234 56789-0";
            return [
                ['in' => true, 'day' => 'Montag, 14. Dezember', 'time' => '14.12.2026, 08:47', 'from' => $ticket['email'], 'to' => $support, 'subject' => $ticket['title'],
                    'body' => "Hallo zusammen,\n\nbei Sammelbestellungen im Bestellportal wird immer die alte Adresse der Zentrale als Lieferadresse übernommen. Zwei Lieferungen sind dadurch schon falsch angekommen.\n\nIm Screenshot sieht man die Bestellbestätigung:",
                    'image' => ['kind' => 'screen', 'name' => 'bestellbestaetigung.png'], 'after' => 'Könnt ihr euch das bitte kurzfristig ansehen?', 'files' => [], 'signature' => $sig, 'sigBig' => true, 'quote' => null],
                ['in' => false, 'day' => 'Montag, 14. Dezember', 'time' => '14.12.2026, 10:05', 'from' => $support, 'to' => $ticket['email'], 'subject' => 'Re: ' . $ticket['title'],
                    'body' => "Hallo Frau Sommer,\n\ndanke für den Hinweis. Können Sie uns die Bestellnummern der beiden falschen Lieferungen schicken? Dann stellen wir den Fehler nach.\n\nViele Grüße\nMira Kaya",
                    'image' => null, 'after' => null, 'files' => [], 'signature' => "IT-Support · support@example.com", 'sigBig' => false, 'quote' => "Am 14.12.2026 um 08:47 schrieb Petra Sommer:\n> bei Sammelbestellungen im Bestellportal wird immer die alte Adresse …"],
                ['in' => true, 'day' => 'Montag, 14. Dezember', 'time' => '14.12.2026, 11:20', 'from' => $ticket['email'], 'to' => $support, 'subject' => 'Re: ' . $ticket['title'],
                    'body' => "Gern, es sind die Bestellungen 4711 und 4718. Den Lieferschein der ersten hänge ich an.",
                    'image' => null, 'after' => null, 'files' => ['Lieferschein_4711.pdf'], 'signature' => 'Von meinem Smartphone gesendet', 'sigBig' => false, 'quote' => "Am 14.12.2026 um 10:05 schrieb IT-Support:\n> Können Sie uns die Bestellnummern der beiden falschen Lieferungen schicken?"],
                ['in' => false, 'day' => 'Dienstag, 15. Dezember', 'time' => '15.12.2026, 09:30', 'from' => $support, 'to' => $ticket['email'], 'cc' => 'einkauf@example.com', 'subject' => 'Re: ' . $ticket['title'],
                    'body' => "Hallo Frau Sommer,\n\nwir konnten den Fehler nachstellen: Das Portal hat die Adresse aus einem alten Stammdatensatz gezogen. Das ist korrigiert. Machen Sie bitte eine Testbestellung und geben uns kurz Bescheid?\n\nViele Grüße\nMira Kaya",
                    'image' => null, 'after' => null, 'files' => [], 'signature' => "IT-Support · support@example.com", 'sigBig' => false, 'quote' => null],
                ['in' => true, 'day' => 'Heute', 'time' => 'Heute, 08:15', 'from' => $ticket['email'], 'to' => $support, 'subject' => 'Re: ' . $ticket['title'],
                    'body' => "Guten Morgen,\n\ndie Testbestellung ging an die richtige Adresse. Nur bei der Filiale Nord steht auf dem Etikett noch die alte Anschrift, siehe Foto:",
                    'image' => ['kind' => 'photo', 'name' => 'etikett.jpg'], 'after' => 'Viele Grüße', 'files' => ['Testbestellung_4730.pdf'], 'signature' => $sig, 'sigBig' => true, 'quote' => null],
            ];
        }

        return [
            ['in' => true, 'day' => 'Heute', 'time' => $ticket['age'], 'from' => $ticket['email'], 'to' => $support, 'subject' => $ticket['title'],
                'body' => "Hallo,\n\n" . $ticket['description'] . "\n\nDanke und viele Grüße\n" . $ticket['contact'],
                'image' => null, 'after' => null, 'files' => [], 'signature' => $ticket['contact'] . "\nBeispiel Handel GmbH", 'sigBig' => false, 'quote' => null],
        ];
    }

    /** Beispiel-Punkte der Definition of Done. */
    public static function dod(array $ticket): array
    {
        return $ticket['id'] === 2409
            ? [['Fehler nachgestellt', true], ['Adressquelle im Portal korrigiert', true], ['Testbestellung mit Kunde geprüft', false]]
            : [];
    }

    /**
     * Kennzahlen aus den Beispieldaten für Dashboard und Übersichten.
     */
    public static function stats(?array $tickets = null): array
    {
        $all = $tickets ?? self::all();
        $open = array_filter($all, fn ($t) => $t['column'] !== 'done');
        $done = array_filter($all, fn ($t) => $t['column'] === 'done');
        $sp = fn ($list) => array_sum(array_map(fn ($t) => self::STORY_POINTS[$t['sp']] ?? 0, $list));
        $late = array_filter($open, fn ($t) => $t['due'] && \DateTime::createFromFormat('!d.m.Y', $t['due']) < new \DateTime('today'));

        return [
            'total' => count($all),
            'open' => count($open),
            'done' => count($done),
            'escalated' => count(array_filter($open, fn ($t) => $t['escalated'])),
            'high' => count(array_filter($all, fn ($t) => $t['priority'] === 'high')),
            'late' => count($late),
            'without_due' => count(array_filter($open, fn ($t) => ! $t['due'])),
            'sp_open' => $sp($open),
            'sp_done' => $sp($done),
            'sp_all' => $sp($all),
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
