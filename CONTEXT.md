# CONTEXT — Helpdesk

Glossar der Domänensprache dieses Moduls. Reine Begriffsklärung, keine Implementierungsdetails.

## Ticket

Ein Kundenanliegen auf einem Board. Der Status eines Tickets ist binär — **Offen** oder **Erledigt**.
Es gibt bewusst keinen mehrstufigen Status (eine frühere Status-Spalte wurde entfernt); die
Bearbeitungsphase drückt der Board-Slot (Kanban-Spalte) aus.

## Kontakt (eines Tickets)

Der CRM-Kontakt des zuletzt aktiven Kommunikations-Threads — also der Absender der letzten
Kunden-Mail. Ein manuell gesetzter Kontakt-Link ist nur Fallback, wenn kein Thread-Kontakt
existiert. (Achtung: Board-Vorschaukarten zeigen historisch nur den manuellen Link.)

## Anfragender

Anzeige-Rolle des Kontakts im Ticket („Angefragt von"). Nicht zu verwechseln mit dem Ersteller.

## Ersteller

Der interne User, der das Ticket angelegt hat. Bei Tickets aus Mail-Eingang der System-User.
Wird immer getrennt vom Anfragenden ausgewiesen.

## Agent / Zugewiesen an

Der interne User, der das Ticket bearbeitet.

## SLA-Fristen

Rein rechnerische Termine: Ticket-Erstellung plus Response-/Resolution-Stunden des Board-SLA.
Sie behaupten keine Erfüllung — ob tatsächlich geantwortet wurde, wird nicht geprüft.
SLAs hängen am Board, nicht am einzelnen Ticket.

## Fälligkeitsdatum

Manuell gesetzter Termin am Ticket, unabhängig von den SLA-Fristen.

## Tickets des Kontakts

Die jüngsten Tickets desselben Kontakts im selben Team, inklusive erledigter.

## Ticket-Gruppe

Existierendes, aber ungenutztes Gruppierungskonzept innerhalb eines Boards. Bewusst nicht in der
Ticket-UI sichtbar. Nicht dasselbe wie eine Agenten-Gruppe (z.B. Freshdesk „Group").

## Sperre

Ein geöffnetes Ticket wird automatisch für andere Bearbeiter gesperrt und beim Verlassen wieder
entsperrt. Gesperrte Tickets sind für alle außer dem Sperrenden schreibgeschützt.

## Wissensbank

Die Sammlung des wiederverwendbaren Lösungswissens, geordnet nach Board und darunter nach
Kategorie, als globaler Bereich (ein Menüpunkt) über alle Boards sichtbar. Enthält
Wissensvorlagen. Geseedet aus der früheren Freshdesk-Analyse (952 Tickets, 30 Kategorien).
_Nicht_: Segment (kein Plattform-Begriff; war nur ein Platzhalter für „ein Ort/Bereich").

## Kategorie

Ein Themengebiet **innerhalb eines Boards** (z. B. Drucker/Scannen, Passwort/Login,
E-Mail/Outlook, Bankett Profi). Da pro betreutem Unternehmen ein eigenes IT-Support-Board
existiert, hat jedes Board seine eigenen Kategorien — gezielt aus dem Kategorie-Katalog übernommen
oder eigens angelegt, nicht pauschal alle. Die Kategorie ist die Klasse, in die die KI ein
eingehendes Ticket einsortiert, und die ordnende Dimension der Wissensbank unterhalb des Boards.
Umgangssprachlich war damit „Segment" gemeint.

## Kategorie-Katalog

Die team-weite Master-Bibliothek der Standard-Kategorien samt kuratierter Wissensvorlagen
(geseedet aus der Freshdesk-Analyse). Boards übernehmen daraus gezielt Kategorien als editierbare
Kopie; der Katalog selbst bleibt von lokalen Board-Anpassungen unberührt. Siehe ADR 0003.

## Wissensvorlage

Ein kuratierter, kategoriebezogener Lösungsartikel: Symptome, geordnete Lösungsschritte,
Schlagwörter, verwandte Vorlagen. Das primäre, von Menschen gepflegte Wissen, das die KI beim
Ticket-Eingang als **Guideline** heranzieht — nicht als bindende Antwort.
_Synonym_: Lösungsweg. _Nicht_: Knowledge Entry (Code-Name des Models `HelpdeskKnowledgeEntry`), FAQ.

## Entwurf (einer Wissensvorlage)

Eine noch nicht veröffentlichte Wissensvorlage ohne verifizierte Lösung. Zählt **nicht** als
Wissen: erscheint nicht in Suche oder KI-Retrieval. Erst wenn das Quell-Ticket gelöst ist, wird
die reale Lösung ergänzt und die Vorlage veröffentlicht.

## KI-Automatik-Zustand

Der Fortschritt eines Tickets in der KI-Pipeline (klassifiziert → beantwortet →
wartet-auf-Feedback → eskaliert → auto-geschlossen). Bewusst **getrennt** vom Ticket-Status:
Der Status bleibt binär (Offen/Erledigt), der Automatik-Zustand läuft daneben. Siehe ADR 0001.

## Komplexität

KI-geschätzte Bearbeitungsschwere eines Tickets, ausgedrückt auf der Story-Points-Skala (XS–XXL).
Reine Einordnung des Aufwands; ersetzt nicht die menschliche Priorisierung (`priority`) und
entscheidet auch nicht über Self-Service (das steuert `ki_geeignet`). Siehe ADR 0005.

## Story Points

Das Aufwands-/Größenmaß eines Tickets auf der Skala XS–XXL (Fibonacci-Punkte), gepflegt von Mensch
oder KI und Grundlage der Board-Kapazitätssummen (Velocity). Kleine KI-Schätzungen (XS/S) übernimmt
die KI automatisch; ab M ist der Wert nur ein Vorschlag zur menschlichen Freigabe (siehe
[[Sizing-Freigabe]]). Ein einmal gesetzter Wert gilt als entschieden und wird von der KI nicht überschrieben.

## Sizing-Freigabe

Der Board-Zustand für KI-Story-Points-Vorschläge ab Größe M: Das Ticket erscheint in der virtuellen
Spalte „FREIGABE (Sizing)" (abgeleitet, nicht persistent — wie Backlog/Erledigt), bis ein Mensch den
Vorschlag übernimmt oder verwirft; danach fällt es dorthin zurück, wo es herkam. Ein Ausprägungsfall
des [[KI-Automatik-Zustand]]s, hier ausnahmsweise in die Board-Slot-Dimension projiziert. Siehe ADR 0005.
