<?php

namespace Platform\Helpdesk\Console\Commands;

use Illuminate\Console\Command;
use Platform\Core\Models\Team;
use Platform\Helpdesk\Models\HelpdeskCategoryTemplate;

/**
 * Seedet den Kategorie-Katalog (HelpdeskCategoryTemplate) aus der Freshdesk-Analyse.
 *
 * Die Taxonomie (30 Kategorien, ki_geeignet/Komplexität) ist kanonisch im Code hinterlegt
 * (aus ki_ticketsystem_architektur.md), damit der Katalog auch ohne Datei-Zugriff entsteht.
 * Die kuratierten Wissensvorlagen (Markdown) werden — falls der Analyse-Pfad verfügbar ist —
 * aus …/03 Ticket Analyse/{wissensvorlagen,kategorien}/NN_*.md nachgeladen.
 *
 * Idempotent: Upsert je [team_id, key].
 */
class ImportKnowledgeCommand extends Command
{
    protected $signature = 'helpdesk:import-knowledge
        {--path= : Pfad zum Analyse-Verzeichnis (…/03 Ticket Analyse). Default aus config helpdesk.ai.knowledge_seed_path}
        {--team= : Team-ID für den Katalog (Default: erstes Team; sonst team-neutral)}';

    protected $description = 'Importiert den Kategorie-Katalog (Standard-Kategorien + kuratierte Wissensvorlagen) in die Wissensbank.';

    /**
     * Kanonische Kategorie-Taxonomie: nr => [key, name, ki_geeignet, komplexitaet, keywords[]].
     */
    private function taxonomy(): array
    {
        return [
            1  => ['bankett_profi',        'Bankett Profi (BP/BPevent)',                    false, 'Komplex', ['bp', 'bpevent', 'bankett profi', 'webshop']],
            2  => ['email_outlook',        'E-Mail / Outlook',                              true,  'Mittel',  ['outlook', 'email', 'postfach', 'signatur', 'weiterleitung', 'verteiler']],
            3  => ['zugaenge_onboarding',  'Zugänge, Freigaben & Onboarding',               false, 'Mittel',  ['freigabe', 'freischalten', 'zugriff', 'onboarding', 'berechtigung', 'laufwerk']],
            4  => ['drucker_scannen',      'Drucker / Scannen / Toner',                     true,  'Einfach', ['drucker', 'scan', 'scannen', 'toner', 'papierstau', 'kyocera']],
            5  => ['hardware',             'Hardware (Monitor/Adapter/Dock/Arbeitsplatz)',  false, 'Mittel',  ['monitor', 'bildschirm', 'adapter', 'dock', 'laptop', 'kabel', 'tastatur']],
            6  => ['sonstiges',            'Sonstiges / Unklar',                            false, 'Mittel',  []],
            7  => ['teams',                'Microsoft Teams / Kollaboration',               true,  'Einfach', ['teams', 'kanal', 'sharepoint', 'canva', 'kollaboration']],
            8  => ['server_terminal',      'Server / Terminal / Remote Desktop',            false, 'Komplex', ['server', 'terminal', 'ts04', 'remote desktop', 'rdp']],
            9  => ['diensthandy',          'Diensthandy / Mobil',                           false, 'Mittel',  ['diensthandy', 'handy', 'android', 'mobil', 'firmenhandy']],
            10 => ['telefonie',            'Telefonie / RingCentral',                       false, 'Mittel',  ['ringcentral', 'telefon', 'festnetz', 'freizeichen']],
            11 => ['passwort_login_mfa',   'Passwort / Login / MFA',                        true,  'Einfach', ['passwort', 'login', 'anmeldung', 'mfa', 'gesperrt', 'pin', 'bitlocker']],
            12 => ['administration',       'Administration / Rechnungen / Bestellungen',    false, 'Mittel',  ['rechnung', 'bestellung', 'hetzner', 'ust']],
            13 => ['tablet_isr',           'Tablet / Time-Tracking ISR',                    false, 'Mittel',  ['tablet', 'isr', 'time-tracking', 'zeiterfassung']],
            14 => ['netzwerk_wlan',        'Netzwerk / WLAN / Internet',                    false, 'Komplex', ['wlan', 'netzwerk', 'internet', 'accesspoint', 'router']],
            15 => ['necta',               'Necta (Schnittstelle)',                          false, 'Komplex', ['necta', 'export', 'schnittstelle']],
            16 => ['sonstige_software',    'Sonstige Software / Apps',                      true,  'Mittel',  ['app', 'software', 'xweb', 'frigo']],
            17 => ['ms_office',            'MS Office (Word/Excel/PowerPoint)',             true,  'Einfach', ['word', 'excel', 'powerpoint', 'office']],
            18 => ['datev',               'DATEV',                                          false, 'Komplex', ['datev', 'beleg', 'update']],
            19 => ['homepage_marketing',   'Homepage / Marketing / Vorlagen',               false, 'Mittel',  ['homepage', 'marketing', 'pdf', 'schriftart', 'vorlage']],
            20 => ['vpn',                 'VPN',                                            true,  'Mittel',  ['vpn', 'verbindung']],
            21 => ['sicherheit',           'Sicherheit / Phishing / Datenschutz',           false, 'Komplex', ['sicherheit', 'phishing', 'spam', 'datenschutz', 'dsb']],
            22 => ['reports',             'Reports / Controlling / Auswertungen',           false, 'Mittel',  ['report', 'controlling', 'auswertung']],
            23 => ['onedrive',            'OneDrive / Cloud-Speicher',                      true,  'Mittel',  ['onedrive', 'cloud', 'datensicherung']],
            24 => ['windows',             'Windows / OS / Installation',                    true,  'Mittel',  ['windows', 'installation', 'taskleiste', 'os']],
            25 => ['rheingedeck',          'Rheingedeck / Forecast',                        false, 'Komplex', ['rheingedeck', 'forecast']],
            26 => ['facility',             'Facility / Schließanlage / Diebstahl',          false, 'Mittel',  ['schließanlage', 'diebstahl', 'strom', 'facility']],
            27 => ['softgarden',           'Softgarden (Recruiting)',                       false, 'Mittel',  ['softgarden', 'recruiting']],
            28 => ['4plan',               '4Plan / Personalplanung',                        false, 'Mittel',  ['4plan', 'personalplanung']],
            29 => ['raum_kalender',        'Raum-/Terminkalender',                          true,  'Mittel',  ['raumkalender', 'termin', 'kalender']],
            30 => ['google_workspace',     'Google Workspace / sonstige Cloud',             true,  'Mittel',  ['google', 'workspace', 'gmail']],
        ];
    }

    public function handle(): int
    {
        $teamId = $this->resolveTeamId();
        $basePath = $this->option('path') ?: config('helpdesk.ai.knowledge_seed_path');
        $hasFiles = $basePath && is_dir($basePath);

        if (! $hasFiles) {
            $this->warn('Analyse-Pfad nicht gefunden — Taxonomie wird ohne kuratierte Inhalte geseedet.');
            if ($basePath) {
                $this->line("  gesucht: {$basePath}");
            }
        }

        $created = 0;
        $updated = 0;
        $withContent = 0;

        foreach ($this->taxonomy() as $nr => [$key, $name, $kiGeeignet, $komplexitaet, $keywords]) {
            $content = $hasFiles ? $this->loadContent($basePath, $nr) : null;
            if ($content !== null) {
                $withContent++;
            }

            $template = HelpdeskCategoryTemplate::withTrashed()
                ->firstOrNew(['team_id' => $teamId, 'key' => $key]);

            $isNew = ! $template->exists;

            $template->fill([
                'name' => $name,
                'keywords' => $keywords ?: null,
                'komplexitaet_default' => $komplexitaet,
                'ki_geeignet_default' => $kiGeeignet,
                'order' => $nr,
            ]);
            // Content nur setzen, wenn wir welchen haben (bestehenden nicht mit null überschreiben)
            if ($content !== null) {
                $template->default_content = $content;
            }
            if (method_exists($template, 'restore') && $template->trashed()) {
                $template->restore();
            }
            $template->save();

            $isNew ? $created++ : $updated++;
        }

        $this->info("Katalog-Import fertig: {$created} neu, {$updated} aktualisiert, {$withContent} mit kuratiertem Inhalt (Team: " . ($teamId ?? 'global') . ').');

        return self::SUCCESS;
    }

    private function resolveTeamId(): ?int
    {
        if ($this->option('team')) {
            return (int) $this->option('team');
        }

        try {
            return Team::query()->orderBy('id')->value('id');
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Lädt kuratierten Inhalt: bevorzugt wissensvorlagen/NN_*.md, sonst kategorien/NN_*.md.
     */
    private function loadContent(string $basePath, int $nr): ?string
    {
        $padded = sprintf('%02d', $nr);

        foreach (['wissensvorlagen', 'kategorien'] as $dir) {
            $matches = glob(rtrim($basePath, '/\\') . DIRECTORY_SEPARATOR . $dir . DIRECTORY_SEPARATOR . $padded . '_*.md');
            if (! empty($matches)) {
                $body = @file_get_contents($matches[0]);
                if (is_string($body) && trim($body) !== '') {
                    return $body;
                }
            }
        }

        return null;
    }
}
