<?php

namespace Platform\Servicepoint\Support;

/**
 * Erfundene Beispiel-SLAs, nur für die Oberfläche (nichts wird gespeichert).
 */
class DemoSlas
{
    public static function all(): array
    {
        return [
            ['id' => 1, 'name' => 'Standard', 'description' => 'Regelbetrieb für interne und externe Anfragen', 'response' => 4, 'resolution' => 48, 'active' => true, 'boards' => ['IT-Support']],
            ['id' => 2, 'name' => 'Express', 'description' => 'Zahlungsrelevante Vorgänge', 'response' => 2, 'resolution' => 24, 'active' => true, 'boards' => ['Rechnungswesen', 'Einkauf']],
            ['id' => 3, 'name' => 'Langläufer', 'description' => 'Projekte und Beschaffung', 'response' => 24, 'resolution' => 240, 'active' => false, 'boards' => []],
        ];
    }

    public static function find(int $id): ?array
    {
        foreach (self::all() as $sla) {
            if ($sla['id'] === $id) {
                return $sla;
            }
        }

        return null;
    }
}
