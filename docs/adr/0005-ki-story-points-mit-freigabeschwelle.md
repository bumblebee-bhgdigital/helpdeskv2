# KI-Story-Points mit Freigabeschwelle (XS/S automatisch, M+ Human-in-the-Loop)

**Status:** accepted

Die KI-Klassifizierung schätzte bisher eine grobe Komplexität (String „Einfach/Mittel/Komplex",
Feld `komplexitaet`), die reine Anzeige war und keine Steuerlogik trug. Gleichzeitig existiert
bereits ein manuelles Story-Points-Feld (`story_points`, Enum XS–XXL, Fibonacci), dessen Summen die
Board-Kapazität/Velocity abbilden. Beide Konzepte nebeneinander sind redundant.

**Entscheidung:** Die KI schätzt den Aufwand direkt als **Story Points** und speist damit das
vorhandene `story_points`-Feld; die separate 3-Stufen-Komplexität entfällt (Spalte `komplexitaet`
gedroppt). Dabei gilt eine **Autonomie-Schwelle**: Schätzt die KI **XS oder S**, übernimmt sie den
Wert automatisch; ab **M** ist es nur ein **Vorschlag** (`ai_story_points`), den ein Mensch freigeben
oder verwerfen muss (Human-in-the-Loop, wie schon bei KI-Antwort-Entwürfen, ADR 0002). Die Schwelle
lebt als `TicketStoryPoints::isAiAutoApplicable()` am Enum, nicht in der Config.

## Considered Options / Trade-offs

- **Komplexität → Story Points (gewählt) vs. beide behalten.** Ein Maß statt zweier redundanter.
  „Komplexität" überlebt als Begriff, ausgedrückt auf der Story-Points-Skala.
- **Schwelle am Enum (gewählt) vs. Config/env.** Wie viel die KI autonom entscheiden darf, ist eine
  bewusste Governance-Entscheidung und keine beiläufig per env verstellbare Betriebsschraube.
  Begründung der Höhe: kleine Werte (1–2 Punkte) bewegen die Velocity kaum und sind unkritisch;
  große Schätzungen, die die Kapazitätssummen spürbar verschieben, werden von Menschen geprüft.
- **Kein Herkunfts-Marker (gewählt).** Ein bestätigter `story_points`-Wert ist „der Aufwand", egal
  ob KI-auto oder Mensch; die KI-Historie lebt im `ai_classification`-JSON. Folgeregel: ein bereits
  belegtes Feld ist für die KI tabu, und jedes Befüllen von `story_points` leert einen offenen Vorschlag.

## Consequences

- **Bewusste Aufweichung von ADR 0001:** Der KI-Automatik-Zustand „Sizing-Freigabe offen" wird
  ausnahmsweise doch in die Board-Slot-Dimension projiziert — als **virtuelle** Spalte „FREIGABE
  (Sizing)" (abgeleitet aus `ai_story_points != null`, wie Backlog/Erledigt), nicht als persistenter
  Slot. Nach Übernehmen/Verwerfen fällt das Ticket automatisch in seine Herkunftsspalte zurück.
- `ai_story_points` (Vorschlag) fließt nie in die Board-SP-Summen/Velocity ein — dort zählt nur der
  bestätigte `story_points`.
- Liefert die KI keinen verwertbaren Wert (`ai_classification` liegt vor, `story_points` darin `null`),
  zeigt das Detail einen abgeleiteten „KI konnte den Aufwand nicht einschätzen"-Hinweis — ohne eigenes Feld.
