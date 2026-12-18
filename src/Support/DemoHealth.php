<?php

namespace Platform\Servicepoint\Support;

/**
 * Erfundene Health-Werte je Board, nur für die Oberfläche.
 * Regeln wie im Mockup: Ampel grün ab 70, gelb ab 40, sonst rot;
 * unter 50 % Confidence „Keine Daten“.
 */
class DemoHealth
{
    public const AXES = [
        'backlog' => ['label' => 'Backlog', 'icon' => 'inbox-stack', 'text' => 'Druck durch offene Tickets, Alter des ältesten Tickets, unzugewiesene Tickets.'],
        'sla' => ['label' => 'SLA-Einhaltung', 'icon' => 'clock', 'text' => 'Anteil Tickets, die das Lösungszeit-Limit der Board-SLA reißen.'],
        'escalation' => ['label' => 'Eskalation', 'icon' => 'fire', 'text' => 'Anzahl eskalierter Tickets, kritische Eskalationen, Summe über die Laufzeit.'],
        'workload' => ['label' => 'Workload', 'icon' => 'user-group', 'text' => 'Balance der offenen Tickets pro Agent.'],
    ];

    public const COLORS = [
        'red' => ['label' => 'Brennt', 'var' => 'var(--nx-danger)'],
        'yellow' => ['label' => 'Achtung', 'var' => 'var(--nx-warning)'],
        'green' => ['label' => 'Stabil', 'var' => 'var(--nx-success)'],
        'gray' => ['label' => 'Keine Daten', 'var' => 'var(--nx-faint)'],
    ];

    public static function all(): array
    {
        $boards = [
            ['id' => 1, 'name' => 'IT-Support', 'sla' => 'Standard', 'axes' => ['backlog' => 70, 'sla' => 45, 'escalation' => 65, 'workload' => 70], 'delta' => -4, 'open' => 6, 'late' => 1, 'escalated' => 1, 'missing' => [], 'moved' => 'vor 3 Std.', 'hist' => [70, 72, 71, 75, 78, 76, 80, 82, 79, 81, 80, 66]],
            ['id' => 2, 'name' => 'Rechnungswesen', 'sla' => 'Express', 'axes' => ['backlog' => 100, 'sla' => 100, 'escalation' => 95, 'workload' => 100], 'delta' => 1, 'open' => 2, 'late' => 0, 'escalated' => 0, 'missing' => [], 'moved' => 'vor 1 Tag', 'hist' => [91, 88, 89, 93, 94, 92, 95, 93, 96, 95, 96, 98]],
            ['id' => 3, 'name' => 'Haustechnik', 'sla' => null, 'axes' => ['backlog' => 75, 'sla' => null, 'escalation' => 90, 'workload' => 100], 'delta' => 3, 'open' => 4, 'late' => 0, 'escalated' => 0, 'missing' => ['Board-SLA'], 'moved' => 'vor 5 Std.', 'hist' => [82, 84, 85, 84, 88, 86, 85, 83, 84, 82, 83, 83]],
            ['id' => 4, 'name' => 'Einkauf', 'sla' => 'Express', 'axes' => ['backlog' => 30, 'sla' => 25, 'escalation' => 40, 'workload' => 70], 'delta' => -9, 'open' => 14, 'late' => 4, 'escalated' => 3, 'missing' => ['Servicezeiten'], 'moved' => 'vor 20 Min.', 'hist' => [55, 52, 50, 48, 49, 47, 45, 44, 46, 43, 44, 32]],
            ['id' => 5, 'name' => 'Empfang', 'sla' => null, 'axes' => ['backlog' => null, 'sla' => null, 'escalation' => null, 'workload' => null], 'delta' => null, 'open' => 0, 'late' => 0, 'escalated' => 0, 'missing' => ['Board-SLA', 'Tickets vorhanden', 'Servicezeiten'], 'moved' => 'vor 3 Wochen', 'hist' => []],
        ];

        return array_map([self::class, 'derive'], $boards);
    }

    public static function find(int $id): ?array
    {
        foreach (self::all() as $board) {
            if ($board['id'] === $id) {
                return $board;
            }
        }

        return null;
    }

    public static function color(?int $score): string
    {
        return $score === null ? 'gray' : ($score >= 70 ? 'green' : ($score >= 40 ? 'yellow' : 'red'));
    }

    /** Gesamtwert, Ampel, schwächste Achse, Confidence und Verlauf ableiten. */
    protected static function derive(array $b): array
    {
        $weights = ['backlog' => 30, 'sla' => 30, 'escalation' => 25, 'workload' => 15];
        $rated = array_filter($b['axes'], fn ($v) => $v !== null);
        $weight = array_sum(array_intersect_key($weights, $rated));
        $b['score'] = $rated ? (int) round(array_sum(array_map(fn ($k) => $rated[$k] * $weights[$k], array_keys($rated))) / $weight) : null;
        $b['confidence'] = 100 - count($b['missing']) * 25;
        $b['color'] = $b['confidence'] < 50 ? 'gray' : self::color($b['score']);
        asort($rated);
        $worst = array_key_first($rated);
        $b['worst'] = $worst !== null && $rated[$worst] < 100 ? $worst : null;

        // Verlauf je Zeitraum als Polyline (800 x 130) für das SVG
        $b['trend'] = [];
        foreach ([7 => 7, 30 => 12, 90 => 24, 180 => 36] as $days => $n) {
            if (! $b['hist']) {
                $b['trend'][$days] = null;
                continue;
            }
            $extra = [];
            for ($k = 0; $k < max(0, $n - 12); $k++) {
                $extra[] = (int) round($b['hist'][0] - 6 + 5 * sin($k * 1.3 + $b['id']) + $k * .2);
            }
            $series = array_merge($extra, array_slice($b['hist'], -min(12, $n)));
            $min = min($series);
            $max = max($series);
            $points = [];
            foreach ($series as $k => $v) {
                $points[] = round($k / (count($series) - 1) * 800, 1) . ',' . round(126 - ($v - $min) / max(1, $max - $min) * 112, 1);
            }
            $b['trend'][$days] = ['points' => implode(' ', $points), 'min' => $min, 'max' => $max, 'change' => end($series) - $series[0]];
        }

        return $b;
    }
}
