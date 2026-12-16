# Kategorie-Katalog (Master) mit kopierender Übernahme pro Board

**Status:** accepted

Die 30 Kategorien aus der Freshdesk-Analyse sind teils kundenspezifisch (z. B. „Bankett Profi"
betrifft nur manche der betreuten Unternehmen), und die Lösungsinhalte weichen pro Kunde ab
(z. B. Kyocera-Drucker bei Broich). Ein pauschales Auto-Seed aller 30 Kategorien in jedes Board
wäre daher falsch, eine team-weit geteilte Kategorie mit gemeinsamem Inhalt ebenfalls.

**Entscheidung:** Zwei Ebenen. Ein team-weiter **Kategorie-Katalog**
(`HelpdeskCategoryTemplate`) hält die 30 Standard-Kategorien samt kuratierter Wissensvorlagen als
BHG-Master. Jedes Board **übernimmt gezielt** die relevanten Kategorien (`HelpdeskCategory`,
board-gebunden) — beim Übernehmen wird die Vorlage als **editierbare Startkopie** ins Board
gezogen und dort lokalisiert. Kein Board bekommt automatisch alle Kategorien; der Master bleibt
von lokalen Änderungen unberührt.

## Considered Options

- **(A, gewählt)** Katalog-Master + kopierende Übernahme pro Board. Passt zur Realität
  „nicht jeder Kunde hat jede Kategorie" und „Inhalte weichen pro Kunde ab".
- **(B, verworfen)** Team-weite Kategorie-Taxonomie mit geteiltem Inhalt und reiner
  Board-Zuordnung. Scheitert daran, dass die Inhalte gerade nicht geteilt sind.
- **(C, verworfen)** Auto-Seed aller 30 Kategorien pro Board. Erzeugt irrelevante Kategorien
  (z. B. Bankett Profi) bei Kunden, die sie nicht haben.

## Consequences

- Kopien driften vom Master ab (gewollt). Es gibt zunächst **keine** automatische Rück-/Weiter-
  propagierung von Master-Verbesserungen in bereits übernommene Board-Kategorien; eine erneute
  Übernahme ist der manuelle Weg.
