# KI-Automatik-Zustand getrennt vom binären Ticket-Status

**Status:** accepted

Das geplante KI-Ticketsystem braucht eine mehrstufige Ablaufsteuerung
(klassifiziert → beantwortet → wartet-auf-Feedback → eskaliert → auto-geschlossen), damit
Auto-Close und Eskalation funktionieren. Der Helpdesk hat den Ticket-Status jedoch **bewusst
binär** (Offen/Erledigt = `is_done`); eine frühere mehrstufige `status`-Spalte wurde in
Migration `2026_02_15_000001_drop_status_from_helpdesk_tickets_table` entfernt, und
Board-Vorschaukarten, Health-Snapshots sowie die gesamte `is_done`-Logik hängen an dieser
Binär-Annahme.

**Entscheidung:** Der Ticket-Status bleibt binär. Der KI-Pipeline-Fortschritt wird als
**separates** Feld `ai_stage` neben `is_done` geführt — er ist ein Automatik-Zustand, **kein**
Ticket-Status. Auto-Close setzt am Ende schlicht `is_done = true`; Eskalation nutzt das bereits
vorhandene `escalation_level`. Die menschliche Sicht auf ein Ticket bleibt damit unverändert
Offen/Erledigt.

## Considered Options

- **(A, gewählt)** Separater `ai_stage` neben binärem `is_done`. Glossar-Entscheidung bleibt
  intakt, kein Umbau an Board-Preview/Health/`is_done`.
- **(B, verworfen)** Mehrstufigen Ticket-Status wieder einführen. Hätte die dokumentierte
  Binär-Entscheidung überstimmt und Board-Vorschaukarten, Health-Snapshots und `is_done`-Logik
  umbauen müssen — hoher Aufwand, Bruch mit `CONTEXT.md`.

## Consequences

- Zwei Felder sind auseinanderzuhalten: `is_done` (Mensch) vs. `ai_stage` (Automatik). UI und
  Reporting müssen das klar trennen, sonst entsteht genau die Status-Verwirrung, die die
  Binär-Entscheidung vermeiden wollte.
- „Auto-geschlossen" ist kein eigener Status, sondern `is_done = true` mit `ai_stage = auto_geschlossen`
  als Herkunftsvermerk.
