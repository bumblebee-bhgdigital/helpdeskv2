# 4. Helpdesk verzichtet modulweit auf die rechte Activity-Sidebar

Datum: 2026-07-22

## Status

Akzeptiert

## Kontext

Das Platform-Grundgerüst (`x-ui-page`) bietet einen benannten Slot `activity` für eine
rechte Sidebar (`x-ui-page-sidebar side="right" storeKey="activityOpen"`). Andere Module
(z. B. Commerce) nutzen sie durchgängig. Im Helpdesk war sie uneinheitlich befüllt: teils
reiner Blindtext („… geladen · gerade eben"), teils Inhalte, die den Hauptbereich doppelten
(board-health: Delta/Snapshots; health-index: Board-Anzahl), teils echter Inhalt im
Ticket („Kontakt").

## Entscheidung

Das Helpdesk-Modul entfernt die rechte Activity-Sidebar auf allen Seiten (kein `activity`-Slot
mehr). Der Inhalt wird bedarfsgerecht verlagert:
- Ticket-„Kontakt" → Modal, geöffnet über einen Button in der Actionbar (nur Kontaktdetails
  und Tickets des Kontakts; der ticketbezogene Aktivitäten-Feed entfällt).
- board-health/health-index → nur der nicht-gedoppelte Rest wandert in den Hauptbereich.
- Reine Blindtext-Sidebars entfallen ersatzlos.

Der Core/Vendor bleibt unangetastet.

## Konsequenzen

- Einheitliche Ein-Spalten-Ansicht (linke kontextuelle Sidebar + Content), weniger visuelles
  Rauschen; keine Inhalts-Dopplung mehr.
- Der globale Navbar-Toggle für „activity" (Core, modulübergreifend) bleibt sichtbar, schaltet
  im Helpdesk aber ins Leere — bewusst hingenommen, um Core nicht zu verändern.
- Abweichung von der Plattform-Konvention: Helpdesk ist das einzige Modul ohne rechte Sidebar.
  Künftige Seiten im Helpdesk verwenden bewusst keinen `activity`-Slot.
- Kontakt-Infos sind einen Klick entfernt (Modal) statt permanent sichtbar — akzeptabel, da
  die Kernangaben („Angefragt von …") bereits im Ticket-Header stehen.
