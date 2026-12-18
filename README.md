# Servicepoint

Ticket- und Board-Modul für die Platform (Helpdesk-Nachfolger).

Echt (persistiert): Boards und Spalten (`servicepoint_boards`, `servicepoint_board_slots`),
Tickets (`servicepoint_tickets`) samt Definition of Done, und die pflegbaren Lookups
Priorität / Story Points / Eskalationsstufen (`servicepoint_ticket_*`). Die Lookups ersetzen
die früheren PHP-Enums und werden in den Einstellungen gepflegt (team-bezogen, Standardwerte
beim ersten Öffnen).

Noch Shell/Demo: SLA-Verwaltung und Health-Index (SLAs kommen später als eigenes Modul, am
Kunden per DimensionLink) sowie der E-Mail-Verlauf der Ticket-Seite (kein Posteingang/Inbound-Mail).

- Einstieg: `/servicepoint`
- Einstellungen (Lookups): `/servicepoint/settings`
- Komponenten-Beispiele: `/servicepoint/showcase`
- Designregeln: [DESIGN.md](DESIGN.md)

## Regeln gegen Namenskonflikte

Das Modul läuft neben `platform-helpdesk`. Deshalb beginnen Tabellen mit `servicepoint_`, Fremdschlüssel haben einen eigenen Namen, und jedes Model nennt seine Tabelle ausdrücklich. `php tests/check.php` prüft das, auf GitHub automatisch bei jedem Push auf `main` und in jedem Pull Request.
