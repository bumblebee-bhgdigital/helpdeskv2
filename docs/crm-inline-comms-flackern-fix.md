# Fix: Flackernder E-Mail-Editor in `crm.inline-comms`

**Package:** `martin3r/platform-crm`
**Datei:** `resources/views/livewire/inline-comms.blade.php` (+ `src/Livewire/Concerns/WithCommsChat.php`)
**Livewire:** v3.x · **Alpine:** v3
**Gemeldet:** 18.07.2026 · Reproduziert & Fix verifiziert in `demo.bhgdigital.de` (Ticket-Detailseite Helpdesk)

> Diese Datei ist die Übergabe-Doku fürs CRM-Package. In der Demo wurde der Fix bereits lokal in
> `vendor/martin3r/platform-crm/...` eingespielt (überlebt kein `composer update`) — er gehört ins
> Package-Repo.

---

## Symptom

Auf der Ticket-Detailseite (Helpdesk bindet `<livewire:crm.inline-comms>` ein) im E-Mail-Compose-Bereich unten:

1. **Das Antwort-Textfeld „flackert"** — es springt in unregelmäßigen Abständen auf eine Zeile Höhe zurück und
   wächst dann wieder.
2. **Das CC/BCC-Feld „geht mal auf, mal zu"** — nach dem Öffnen schließt es sich scheinbar von selbst wieder.

Beides tritt im ~5-Sekunden-Takt auf und ist nicht-deterministisch.

## Root Cause

Der Komponenten-Root pollt alle 5 s:

```blade
{{-- inline-comms.blade.php, Zeile 1 --}}
<div wire:poll.5s="refreshTimelines">
```

`wire:poll` löst einen vollen Server-Roundtrip aus → Livewire **morpht die gesamte Komponente**. Dabei:

- **Flackern:** Die Textarea (Zeile ~465-475, `x-ref="emailBody"`) verwaltet ihre Höhe rein per JS
  (`autoGrow`, setzt `el.style.height` inline). Das server-gerenderte HTML enthält **keine** Inline-Höhe →
  beim Morph verwirft Livewire das `style`-Attribut → das Feld fällt auf `rows="1"` zurück, bis das nächste
  `@input`/`@focus` es wieder wachsen lässt.
- **CC/BCC:** `x-data="{ showCcBcc: false }"` (Zeile ~397) ist reiner Alpine-Local-State ohne `wire:key`. Ersetzt
  der Morph den Knoten (statt ihn nur zu patchen), re-initialisiert Alpine den Scope und `showCcBcc` fällt auf
  `false` → Panel schließt sich. Ob gepatcht oder ersetzt wird, ist nicht-deterministisch → „mal auf, mal zu".
- **Verstärkend:** `activeCtxType` (Zeile ~24-26) hängt an einem **numerischen** `activeContextThreadIndex` in
  `$allContextThreads`. `refreshTimelines()` → `buildContextThreadsList()` sortiert die Liste bei jedem Poll neu
  (`usort` auf `last_at_sort`) und weist sie neu zu. Ändert sich die Reihenfolge, zeigt derselbe Index auf einen
  anderen Thread — ggf. mit anderem `type` → der ganze `@if($activeCtxType === 'email')`-Block inkl. Editor wird
  abgerissen und neu gebaut.

### Warum nicht einfach `wire:ignore` an die Textarea?

Naheliegend, aber falsch: `sendEmail()` setzt nach dem Versand server-seitig `$this->emailCompose['body'] = ''`
(`WithCommsChat.php`, Zeile ~253 / ~436). Mit `wire:ignore` würde dieses Leeren **nicht** mehr ins DOM
propagieren — der gesendete Text bliebe im Feld stehen. Ebenso würden `@error`-Meldungen und das
`$isForwarding`-Banner im Compose-Block nicht mehr aktualisiert. Die Höhe muss daher **nach** dem Morph
wiederhergestellt werden, statt den Morph zu unterdrücken.

### Timing (verifiziert)

Die Hook-Reihenfolge pro Poll ist **`commit → succeed → morphed`**. Ein `commit`/`succeed`-Hook läuft also
**vor** dem DOM-Morph — eine dort wiederhergestellte Höhe wird prompt wieder verworfen. Korrekt ist der
`morphed`-Hook (läuft **nach** dem Morph, einmal pro Komponenten-Instanz). `morph.updated` feuert pro Element
(im Test 600+×/Poll) und ist zu granular.

## Empfohlener Patch (Hotfix — im Package umsetzen)

Zwei minimal-invasive Änderungen in `resources/views/livewire/inline-comms.blade.php`. Der Poll bleibt
erhalten (Timeline-Live-Updates funktionieren weiter).

**1. CC/BCC-Panel stabil halten** — `wire:key` am Compose-Container (Zeile ~397):

```diff
- <div class="w-full space-y-1.5" x-data="{ showCcBcc: false }">
+ <div class="w-full space-y-1.5" wire:key="compose-email" x-data="{ showCcBcc: false }">
```

**2. Textarea-Höhe nach jedem Morph wiederherstellen** — `@script`-Block innerhalb des Root-`<div>`
(z. B. direkt vor dem schließenden Root-`</div>` am Dateiende). Die `grow`-Logik spiegelt `autoGrow` (maxPx 120):

```blade
@script
<script>
    (() => {
        if (window.__commsBodyGrowHook) return;
        window.__commsBodyGrowHook = true;
        const grow = (el) => {
            if (!el) return;
            el.style.height = 'auto';
            const next = Math.min(el.scrollHeight || 0, 120);
            el.style.height = (next > 0 ? next : 40) + 'px';
            el.style.overflowY = (el.scrollHeight > 120) ? 'auto' : 'hidden';
        };
        Livewire.hook('morphed', ({ el }) => {
            const t = el && el.querySelector && el.querySelector('textarea[x-ref="emailBody"]');
            if (t) grow(t);
        });
    })();
</script>
@endscript
```

Der `morphed`-Hook läuft synchron vor dem nächsten Paint → der Nutzer sieht kein Zurückspringen. Der
`window.__commsBodyGrowHook`-Guard verhindert Doppelregistrierung (mehrere Comms-Instanzen pro Seite,
`wire:navigate`). Der `maxPx`-Wert (120) muss mit dem in `autoGrow` (x-data, Zeile ~34-40) übereinstimmen.

### Verifikation (Demo)

Feld mehrzeilig gefüllt (Höhe → 116 px) + CC/BCC geöffnet, dann echten 5-s-Poll abgewartet:
Höhe **116 px → 116 px** (vorher: Rücksprung auf 1 Zeile), CC/BCC **offen → offen**, Text erhalten,
keine Konsolenfehler.

## Tieferer, ursachengerechter Fix (Empfehlung über den Hotfix hinaus)

Der Hotfix behandelt die Symptome des Poll-Morphs. Sauberer wäre, den Compose-Bereich gar nicht erst dem
5-s-Morph auszusetzen:

- **Aktiven Thread stabil referenzieren:** statt numerischem `activeContextThreadIndex` eine stabile
  `thread_id` verwenden. Dann verschiebt die Neusortierung in `buildContextThreadsList()` nicht mehr den
  aktiven Thread und der Email↔WhatsApp-Remount des Compose-Blocks entfällt.
- **Poll entkoppeln:** `wire:poll.5s` nicht am Root, sondern nur am Timeline-Teilbaum ansetzen (bzw.
  `refreshTimelines` so bauen, dass es nur Timeline-Daten aktualisiert), damit der Compose-Bereich beim Poll
  gar nicht mehr gemorpht wird. Dann werden Hotfix 1 + 2 überflüssig.
- Optional: Poll-Intervall erhöhen (z. B. 10-15 s) bzw. `wire:poll.visible`, um Roundtrips zu reduzieren.
