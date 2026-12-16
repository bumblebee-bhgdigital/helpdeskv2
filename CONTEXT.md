# CONTEXT — Servicepoint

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

## Story Points

Das Aufwands-/Größenmaß eines Tickets auf der Skala XS–XXL (Fibonacci-Punkte), manuell gepflegt und
Grundlage der Board-Kapazitätssummen (Velocity).
