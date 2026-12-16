# Human-in-the-Loop als Default für KI-Kundenantworten

**Status:** accepted

Das Architektur-Doc (`ki_ticketsystem_architektur.md`) sieht für 🟢-Kategorien vollautomatische
KI-Antworten samt Auto-Close vor — die KI würde eigenständig E-Mails an echte Kunden senden.
Eine ungeprüfte Fehlantwort ginge damit raus und schlösse sich selbst.

**Entscheidung:** KI-generierte Kundenantworten werden **standardmäßig als Entwurf** erzeugt und
erfordern menschliche Freigabe (Human-in-the-Loop), bevor sie über `crm.inline-comms` versendet
werden. Echte Vollautomatik gibt es nur über ein **pro Kategorie** explizit gesetztes Flag
`auto_send`; nur so markierte, als sicher eingestufte Kategorien (z. B. Passwort-Reset,
Out-of-Office) senden ohne Freigabe. Dasselbe Tor gilt für die 48-h-Auto-Close-Mail: ohne
`auto_send` wird nur intern zur Erledigung vorgeschlagen, statt automatisch zu mailen.

## Consequences

- Der Nutzen (Entlastung) ist zunächst kleiner als im Doc kalkuliert, weil Freigabe der Default
  ist; die Vollautomatik wird bewusst pro Kategorie freigeschaltet, wenn Vertrauen besteht.
- Ein zukünftiger Leser, der das Architektur-Doc kennt, könnte „vollautomatisch" erwarten —
  dieser Eintrag hält fest, warum der Code stattdessen auf Freigabe defaultet.
