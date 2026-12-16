# Servicepoint

Ticket- und Board-Modul für die Platform. Aktuell das Grundgerüst aus `platform-module-template` (Stand 87cb59e), ohne eigene Tabellen.

- Einstieg: `/servicepoint`
- Komponenten-Beispiele: `/servicepoint/showcase`
- Designregeln: [DESIGN.md](DESIGN.md)

## Regeln gegen Namenskonflikte

Das Modul läuft neben `platform-helpdesk`. Deshalb beginnen Tabellen mit `servicepoint_`, Fremdschlüssel haben einen eigenen Namen, und jedes Model nennt seine Tabelle ausdrücklich. `php tests/check.php` prüft das, auf GitHub automatisch bei jedem Push auf `main` und in jedem Pull Request.
