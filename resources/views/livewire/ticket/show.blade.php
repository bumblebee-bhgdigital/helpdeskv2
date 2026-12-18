{{--
    Ticket-Seite (nx-Design-System).

    ECHT (persistiert): Eigenschaften (rechte Sidebar), Status, Löschen, Definition of Done.
    SHELL (nur Oberfläche): E-Mail-Verlauf, Antworten, Weiterleiten, Zusammenführen –
    dafür fehlt noch ein Posteingang (eigenes Thema). Dort wird nichts gespeichert/gesendet.
--}}
@php
    $done = $ticket->is_done;
    $last = count($messages) - 1;
    $mailWord = fn ($n) => $n . ($n === 1 ? ' Mail' : ' Mails');
    $dueLabel = $ticket->due_date?->format('d.m.Y');
    $dodTotal = count($dod);
    $dodDone = collect($dod)->where('checked', true)->count();
    $dodPct = $dodTotal ? (int) round($dodDone / $dodTotal * 100) : 0;
@endphp

<x-ui-page>
    <x-slot name="navbar">
        <x-ui-page-navbar :title="'#' . $ticket->id . ' ' . $ticket->title" icon="heroicon-o-ticket" />
    </x-slot>

    <x-slot name="actionbar">
        <x-ui-page-actionbar :breadcrumbs="[
            ['label' => 'Servicepoint', 'icon' => 'lifebuoy', 'route' => 'servicepoint.dashboard'],
            ['label' => 'Meine Tickets', 'route' => 'servicepoint.my-tickets'],
            ['label' => \Illuminate\Support\Str::limit($ticket->title, 40)],
        ]" />
    </x-slot>

    {{-- Rechte/linke Seiten-Sidebar: echte, speicherbare Eigenschaften --}}
    <x-slot name="sidebar">
        <x-ui-page-sidebar title="Übersicht" width="w-80" :defaultOpen="true">
            <div class="p-5 space-y-6 text-sm">
                <div class="flex items-center gap-2">
                    <span class="h-2 w-2 rounded-full" style="background: {{ $done ? 'var(--nx-faint)' : 'var(--nx-success)' }}"></span>
                    <span class="font-medium">{{ $done ? 'Erledigt' : 'Offen' }}</span>
                    @if($ticket->is_escalated)
                        <x-nx-badge variant="warning">Eskaliert</x-nx-badge>
                    @endif
                    <button type="button" wire:click="toggleDone" class="ml-auto text-xs text-[color:var(--nx-muted)] underline hover:text-[color:var(--nx-text)]">
                        {{ $done ? 'Wieder öffnen' : 'Erledigen' }}
                    </button>
                </div>

                <div class="space-y-3">
                    <div class="text-xs font-medium uppercase tracking-wide text-[color:var(--nx-faint)]">Eigenschaften</div>
                    <x-nx-input-text name="title" label="Ticket-Titel" wire:model="title" />
                    <x-nx-input-select name="priorityId" label="Priorität" nullable nullLabel="– Keine Priorität –" wire:model="priorityId"
                        :options="$priorities->map(fn ($p) => ['value' => $p->id, 'label' => $p->label])->all()" />
                    <x-nx-input-select name="storyPointId" label="Story Points" nullable nullLabel="– Kein Wert –" wire:model="storyPointId"
                        :options="$storyPoints->map(fn ($s) => ['value' => $s->id, 'label' => $s->label.' ('.$s->points.')'])->all()" />
                    <x-nx-input-select name="assigneeId" label="Zugewiesen an" nullable nullLabel="– Niemand zugewiesen –" wire:model="assigneeId"
                        :options="$teamUsers->map(fn ($u) => ['value' => $u->id, 'label' => $u->fullname ?? $u->name])->all()" />
                    <x-nx-input-text name="dueDate" type="date" label="Fälligkeitsdatum" wire:model="dueDate" />
                    <div class="flex items-center gap-2 pt-1">
                        <x-nx-button variant="primary" wire:click="save">Speichern</x-nx-button>
                        <span class="text-xs text-[color:var(--nx-success)]" x-data="{ s: false }" x-on:sp-saved.window="s = true; setTimeout(() => s = false, 2000)" x-show="s" x-cloak>Gespeichert</span>
                    </div>
                </div>

                <div class="space-y-1.5">
                    <div class="text-xs font-medium uppercase tracking-wide text-[color:var(--nx-faint)]">Ticket-Info</div>
                    <div class="flex justify-between gap-3"><span class="text-[color:var(--nx-muted)]">Erstellt</span><span>{{ $created ?? '–' }}</span></div>
                    <div class="flex justify-between gap-3"><span class="text-[color:var(--nx-muted)]">Aktualisiert</span><span>{{ $updated ?? '–' }}</span></div>
                    <div class="flex justify-between gap-3"><span class="text-[color:var(--nx-muted)]">Absender</span><span class="truncate">{{ $ticket->contact_name ?: ($ticket->contact_email ?: '—') }}</span></div>
                </div>
            </div>
        </x-ui-page-sidebar>
    </x-slot>

    <x-ui-page-container width="full" spacing="space-y-6">
        <div class="sp-ticket" x-data="{
                panel: null,
                visible: 1,
                total: {{ count($messages) }},
                sig: {},
                att: [],
                kept: '',
                toastText: '',
                fw: null,
                mg: { q: '', sel: null, keep: {{ $ticket->id }} },
                merged: [],
                candidates: @js($mergeCandidates),
                messages: @js(collect($messages)->map(fn ($m) => ['time' => $m['time'], 'contact' => $m['in'] ? $ticket->contact_name : 'Support', 'files' => $m['files']])->all()),
                toast(t) { this.toastText = t; clearTimeout(this._t); this._t = setTimeout(() => this.toastText = '', 3500) },
                focusReply() { if (this.panel) this.closePanel(); this.$nextTick(() => this.$refs.rp.focus()) },
                closePanel() {
                    if (this.panel === 'fw') { this.$refs.rp.innerHTML = this.kept; this.kept = ''; this.fw = null }
                    this.panel = null
                },
                openFw(i) {
                    if (this.panel === 'fw') { if (i === null || i === this.fw.msg) return this.closePanel(); this.fw.msg = i; this.fw.scope = 'one'; return }
                    if (this.panel) this.closePanel()
                    this.kept = this.$refs.rp.innerHTML; this.$refs.rp.innerHTML = ''
                    this.fw = { msg: i === null ? this.total - 1 : i, scope: 'one', to: [], cc: [], bcc: [], d: { to: '', cc: '', bcc: '' }, err: '', subject: @js('WG: ' . $ticket->title . ' [#' . $ticket->id . ']'), skip: {} }
                    this.panel = 'fw'
                    this.$nextTick(() => this.$refs.fwTo && this.$refs.fwTo.focus())
                },
                fwFiles() { return (this.fw.scope === 'all' ? this.messages.slice(0, this.fw.msg + 1) : [this.messages[this.fw.msg]]).flatMap(m => m.files) },
                valid(a) { return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(a) },
                addChip(k) {
                    this.fw.d[k].split(/[,;\s]+/).map(x => x.trim()).filter(Boolean).forEach(x => { if (!this.fw[k].includes(x)) this.fw[k].push(x) })
                    this.fw.d[k] = ''
                },
                chipKey(e, k) {
                    if (['Enter', ',', ';'].includes(e.key)) { e.preventDefault(); this.addChip(k) }
                    else if (e.key === 'Backspace' && !this.fw.d[k] && this.fw[k].length) { e.preventDefault(); this.fw.d[k] = this.fw[k].pop() }
                },
                fwSend() {
                    ['to', 'cc', 'bcc'].forEach(k => this.addChip(k))
                    const bad = [...this.fw.to, ...this.fw.cc, ...this.fw.bcc].filter(a => !this.valid(a))
                    if (!this.fw.to.length || bad.length) {
                        this.fw.err = bad.length ? 'Bitte prüfen: ' + bad.join(', ') : 'Bitte mindestens eine Adresse bei „An“ eingeben.'
                        return this.$refs.fwTo.focus()
                    }
                    const to = this.fw.to.join(', ')
                    this.$refs.rp.innerHTML = ''; this.kept = ''; this.fw = null; this.panel = null
                    this.toast('Weiterleitung an ' + to + ': nur Oberfläche, es geht nichts raus')
                },
                openMerge() {
                    if (this.panel === 'mg') return this.closePanel()
                    if (this.panel) this.closePanel()
                    this.mg = { q: '', sel: null, keep: {{ $ticket->id }} }
                    this.panel = 'mg'
                    this.$nextTick(() => this.$refs.mgQ && this.$refs.mgQ.focus())
                },
                mgList() {
                    const q = this.mg.q.trim().toLowerCase().replace(/^#/, '')
                    return this.candidates.filter(c => !this.merged.some(m => m.id === c.id))
                        .filter(c => q ? (c.id + ' ' + c.title + ' ' + c.contact).toLowerCase().includes(q) : !c.done)
                        .slice(0, q ? 8 : 4)
                },
                mgDo() {
                    const o = this.mg.sel
                    if (this.mg.keep === o.id) this.toast('#{{ $ticket->id }} würde in #' + o.id + ' aufgehen: nur Oberfläche')
                    else { this.merged.push(o); this.toast('#' + o.id + ' in #{{ $ticket->id }} zusammengeführt (nur Oberfläche)') }
                    this.panel = null
                },
                insertNode(n) {
                    const el = this.$refs.rp; el.focus()
                    const s = window.getSelection()
                    if (s.rangeCount && el.contains(s.anchorNode)) { const r = s.getRangeAt(0); r.deleteContents(); r.insertNode(n); r.setStartAfter(n); r.collapse(true); s.removeAllRanges(); s.addRange(r) }
                    else el.appendChild(n)
                },
                addImage(file) {
                    const r = new FileReader()
                    r.onload = () => { const img = document.createElement('img'); img.src = r.result; img.alt = file.name || 'Bild'; this.insertNode(img) }
                    r.readAsDataURL(file)
                },
                onPaste(e) {
                    const imgs = [...(e.clipboardData?.items || [])].filter(i => i.type.startsWith('image/'))
                    e.preventDefault()
                    if (imgs.length) imgs.forEach(i => this.addImage(i.getAsFile()))
                    else document.execCommand('insertText', false, e.clipboardData.getData('text/plain'))
                },
                send() {
                    const el = this.$refs.rp
                    if (!el.innerText.trim() && !el.querySelector('img') && !this.att.length) return el.focus()
                    el.innerHTML = ''; this.att = []
                    this.toast('Antwort nur in der Oberfläche: es geht keine Nachricht raus')
                },
             }">

            <div class="sp-first flex flex-col gap-4">
                <div class="space-y-3">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <h1 class="text-xl font-semibold text-[color:var(--nx-text)]">
                            {{ $ticket->title }} <span class="font-normal text-[color:var(--nx-faint)]">#{{ $ticket->id }}</span>
                        </h1>
                        <div class="flex flex-wrap items-center gap-2">
                            <x-nx-button variant="primary" x-on:click="focusReply()">@svg('heroicon-o-arrow-uturn-left', 'w-4 h-4') Antworten</x-nx-button>
                            <x-nx-button x-on:click="openFw(null)" x-bind:aria-expanded="panel === 'fw'">@svg('heroicon-o-arrow-uturn-right', 'w-4 h-4') Weiterleiten</x-nx-button>
                            <x-nx-button x-on:click="openMerge()" x-bind:aria-expanded="panel === 'mg'">@svg('heroicon-o-arrows-pointing-in', 'w-4 h-4') Zusammenführen</x-nx-button>
                            <x-nx-button wire:click="toggleDone">
                                @if($done)
                                    @svg('heroicon-o-arrow-path', 'w-4 h-4') Wieder öffnen
                                @else
                                    @svg('heroicon-o-check-circle', 'w-4 h-4') Erledigen
                                @endif
                            </x-nx-button>
                            @if($confirmDelete)
                                <span class="inline-flex items-center gap-2 text-sm">
                                    <span class="text-[color:var(--nx-danger)]">Wirklich löschen?</span>
                                    <x-nx-button variant="danger" wire:click="deleteTicket">Ja</x-nx-button>
                                    <x-nx-button variant="ghost" wire:click="$set('confirmDelete', false)">Nein</x-nx-button>
                                </span>
                            @else
                                <x-nx-button variant="danger" wire:click="$set('confirmDelete', true)">@svg('heroicon-o-trash', 'w-4 h-4') Löschen</x-nx-button>
                            @endif
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 text-sm text-[color:var(--nx-muted)]">
                        @if($ticket->contact_name)
                            <span class="inline-flex items-center gap-1.5">@svg('heroicon-o-user-circle', 'w-4 h-4') Angefragt von <b class="font-medium text-[color:var(--nx-text)]">{{ $ticket->contact_name }}</b></span>
                        @endif
                        @if($ticket->contact_email)
                            <span class="inline-flex items-center gap-1.5">@svg('heroicon-o-envelope', 'w-4 h-4') {{ $ticket->contact_email }}</span>
                        @endif
                        <span class="inline-flex items-center gap-1.5">@svg('heroicon-o-clock', 'w-4 h-4') {{ $created ?? '–' }}</span>
                        @if($dueLabel)
                            <span class="inline-flex items-center gap-1.5">@svg('heroicon-o-calendar', 'w-4 h-4') fällig {{ $dueLabel }}</span>
                        @endif
                        @if($done)<x-nx-badge variant="success">Erledigt</x-nx-badge>@endif
                        <template x-for="m in merged" :key="m.id">
                            <span class="inline-flex items-center gap-1.5">
                                @svg('heroicon-o-arrows-pointing-in', 'w-4 h-4')
                                <span x-text="'Enthält #' + m.id + ' ' + m.title"></span>
                                <button type="button" class="underline hover:text-[color:var(--nx-text)]" x-on:click="merged = merged.filter(x => x.id !== m.id); toast('#' + m.id + ' wieder getrennt (nur Oberfläche)')">Trennen</button>
                            </span>
                        </template>
                    </div>
                </div>

                {{-- E-Mail-Verlauf (Shell: synthetische Nachricht aus Beschreibung; noch kein Posteingang) --}}
                <section class="sp-chat flex flex-col overflow-hidden rounded-[12px] border border-[color:var(--nx-line)] bg-[color:var(--nx-surface)]">
                    <header class="flex items-center gap-2 border-b border-[color:var(--nx-line)] px-4 py-2.5 text-sm font-medium">
                        @svg('heroicon-o-envelope', 'w-4 h-4')
                        E-Mail-Verlauf
                        <x-nx-badge>Vorschau</x-nx-badge>
                    </header>

                    {{-- Panel: Weiterleiten --}}
                    <template x-if="panel === 'fw' && fw">
                        <div class="sp-pan space-y-3">
                            <div class="flex items-center justify-between">
                                <b class="inline-flex items-center gap-1.5 text-sm">@svg('heroicon-o-arrow-uturn-right', 'w-4 h-4') Weiterleiten</b>
                                <button type="button" class="sp-ib" x-on:click="closePanel()" aria-label="Weiterleiten schließen">@svg('heroicon-o-x-mark', 'w-4 h-4')</button>
                            </div>
                            @foreach(['to' => 'An', 'cc' => 'CC', 'bcc' => 'BCC'] as $k => $label)
                                <label class="sp-adr">
                                    <span class="w-9 shrink-0 text-xs text-[color:var(--nx-muted)]">{{ $label }}</span>
                                    <template x-for="(a, n) in fw.{{ $k }}" :key="a">
                                        <span class="sp-chip" :class="valid(a) ? '' : 'sp-chip-bad'">
                                            <span x-text="a"></span>
                                            <button type="button" x-on:click.prevent.stop="fw.{{ $k }}.splice(n, 1)" :aria-label="a + ' entfernen'">@svg('heroicon-o-x-mark', 'w-3 h-3')</button>
                                        </span>
                                    </template>
                                    <input type="text" list="sp-adr-list" x-model="fw.d.{{ $k }}" x-on:keydown="chipKey($event, '{{ $k }}')" x-on:blur="addChip('{{ $k }}')"
                                           @if($k === 'to') x-ref="fwTo" placeholder="Name oder E-Mail-Adresse" @endif
                                           class="min-w-[10rem] flex-1 border-0 bg-transparent p-0 text-sm focus:outline-none focus:ring-0" aria-label="{{ $label }}">
                                </label>
                            @endforeach
                            <datalist id="sp-adr-list">
                                @foreach($addressBook as [$name, $mail])
                                    <option value="{{ $mail }}">{{ $name }}</option>
                                @endforeach
                            </datalist>
                            <div x-show="fw.err" x-text="fw.err" class="text-sm text-[color:var(--nx-danger)]" role="alert"></div>
                            <div class="grid gap-2 sm:grid-cols-2">
                                <input type="text" x-model="fw.subject" aria-label="Betreff" class="sp-field">
                                <select x-model="fw.scope" aria-label="Umfang" class="sp-field">
                                    <option value="one" x-text="'Nur die Mail vom ' + messages[fw.msg].time"></option>
                                    <option value="all" :disabled="fw.msg === 0">Gesamter Verlauf bis dahin</option>
                                </select>
                            </div>
                            <div class="text-xs text-[color:var(--nx-muted)]">Weiterleiten ist nur Oberfläche – die Nachricht schreibst du unten.</div>
                        </div>
                    </template>

                    {{-- Panel: Zusammenführen --}}
                    <template x-if="panel === 'mg'">
                        <div class="sp-pan space-y-3">
                            <div class="flex items-center justify-between">
                                <b class="inline-flex items-center gap-1.5 text-sm">@svg('heroicon-o-arrows-pointing-in', 'w-4 h-4') Ticket zusammenführen</b>
                                <button type="button" class="sp-ib" x-on:click="closePanel()" aria-label="Zusammenführen schließen">@svg('heroicon-o-x-mark', 'w-4 h-4')</button>
                            </div>
                            <div x-show="!mg.sel" class="space-y-2">
                                <input type="search" x-ref="mgQ" x-model="mg.q" autocomplete="off" placeholder="Ticketnummer, Titel oder Kontakt suchen" aria-label="Ticket suchen" class="sp-field w-full">
                                <div class="space-y-1">
                                    <template x-for="c in mgList()" :key="c.id">
                                        <button type="button" x-on:click="mg.sel = c; mg.keep = {{ $ticket->id }}" class="sp-mgrow">
                                            <span class="min-w-0 text-left">
                                                <span class="block truncate font-medium"><span x-text="c.title"></span> <span class="font-normal text-[color:var(--nx-faint)]" x-text="'#' + c.id"></span></span>
                                                <span class="block truncate text-xs text-[color:var(--nx-muted)]" x-text="c.contact + ' · ' + c.mails + (c.mails === 1 ? ' Mail' : ' Mails')"></span>
                                            </span>
                                            <span x-show="c.same && !c.done"><x-nx-badge variant="info">Gleicher Kontakt</x-nx-badge></span>
                                            <span x-show="c.done"><x-nx-badge>Erledigt</x-nx-badge></span>
                                        </button>
                                    </template>
                                    <div x-show="!mgList().length" class="py-4 text-center text-sm text-[color:var(--nx-faint)]">Kein passendes Ticket gefunden.</div>
                                </div>
                            </div>
                            <template x-if="mg.sel">
                                <div class="space-y-3">
                                    <div class="text-sm text-[color:var(--nx-muted)]">Zusammenführen ist nur Oberfläche – es wird nichts verändert.</div>
                                    <div class="flex justify-end gap-2">
                                        <x-nx-button variant="ghost" x-on:click="mg.sel = null">@svg('heroicon-o-chevron-left', 'w-4 h-4') Anderes Ticket</x-nx-button>
                                        <x-nx-button variant="primary" x-on:click="mgDo()">@svg('heroicon-o-arrows-pointing-in', 'w-4 h-4') Zusammenführen</x-nx-button>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </template>

                    {{-- Verlauf --}}
                    <div class="flex-1 min-h-0 overflow-y-auto px-4 py-4 space-y-4">
                        @foreach($messages as $i => $m)
                            <article class="sp-mail {{ $m['in'] ? '' : 'sp-out' }}">
                                <header class="space-y-0.5">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="flex min-w-0 items-center gap-1.5">
                                            <b class="truncate text-sm">{{ $m['subject'] }}</b>
                                            <x-nx-badge :variant="$m['in'] ? 'neutral' : 'info'">{{ $m['in'] ? 'Eingang' : 'Gesendet' }}</x-nx-badge>
                                        </span>
                                        <span class="flex shrink-0 items-center gap-1 text-xs text-[color:var(--nx-muted)]">{{ $m['time'] }}</span>
                                    </div>
                                    <div class="truncate text-xs text-[color:var(--nx-muted)]">Von: {{ $m['from'] }} · An: {{ $m['to'] }}</div>
                                </header>
                                <div class="mt-3 space-y-3 text-sm">
                                    <p class="whitespace-pre-line">{{ $m['body'] }}</p>
                                    @if($m['signature'])
                                        <p class="whitespace-pre-line text-[color:var(--nx-muted)]">{{ $m['signature'] }}</p>
                                    @endif
                                </div>
                            </article>
                        @endforeach
                    </div>

                    {{-- Antwortfeld (Shell) --}}
                    <div class="border-t border-[color:var(--nx-line)] p-3">
                        <div class="sp-cmp">
                            <div x-ref="rp" class="sp-ed" contenteditable="true" role="textbox" aria-multiline="true" tabindex="0"
                                 :aria-label="panel === 'fw' ? 'Nachricht zur Weiterleitung' : 'Antwort'"
                                 :data-ph="panel === 'fw' ? 'Nachricht zur Weiterleitung schreiben (optional)' : {{ \Illuminate\Support\Js::from('Antwort schreiben (nur Oberfläche)') }}"
                                 x-on:paste="onPaste($event)" x-on:keydown.ctrl.enter.prevent="panel === 'fw' ? fwSend() : send()"></div>
                            <div class="flex items-center gap-1 px-2 pb-2">
                                <input type="file" x-ref="img" accept="image/png,image/jpeg,image/gif,image/webp" multiple hidden x-on:change="[...$event.target.files].forEach(f => addImage(f)); $event.target.value = ''">
                                <button type="button" class="sp-ib" title="Bild in den Text einfügen" aria-label="Bild in den Text einfügen" x-on:click="$refs.img.click()">@svg('heroicon-o-photo', 'w-4 h-4')</button>
                                <span class="flex-1"></span>
                                <span x-show="panel === 'fw'" x-cloak class="flex items-center gap-2">
                                    <x-nx-button variant="ghost" x-on:click="closePanel()">Abbrechen</x-nx-button>
                                    <x-nx-button variant="primary" x-on:click="fwSend()">@svg('heroicon-o-arrow-uturn-right', 'w-4 h-4') Weiterleiten</x-nx-button>
                                </span>
                                <span x-show="panel !== 'fw'">
                                    <x-nx-button variant="primary" x-on:click="send()" title="Senden (Strg+Enter)">@svg('heroicon-o-paper-airplane', 'w-4 h-4') Senden</x-nx-button>
                                </span>
                            </div>
                        </div>
                    </div>
                </section>
            </div>

            {{-- Definition of Done (echt, persistiert) --}}
            <section class="mt-6 rounded-[12px] border border-[color:var(--nx-line)]" x-data="{ open: {{ $dodTotal ? 'true' : 'false' }} }">
                <button type="button" class="flex w-full items-center gap-2 px-4 py-3 text-sm font-medium" x-on:click="open = !open" :aria-expanded="open">
                    @svg('heroicon-o-clipboard-document-check', 'w-4 h-4')
                    Definition of Done (DoD)
                    @if($dodTotal)<span class="font-normal text-[color:var(--nx-muted)]">({{ $dodDone }}/{{ $dodTotal }})</span>@endif
                    <span class="ml-auto transition-transform" :class="open && 'rotate-180'">@svg('heroicon-o-chevron-down', 'w-4 h-4')</span>
                </button>
                <div x-show="open" x-cloak class="space-y-3 px-4 pb-4">
                    @if($dodTotal)
                        <div>
                            <div class="mb-1.5 flex justify-between text-sm"><span>Fortschritt</span><b>{{ $dodDone }} / {{ $dodTotal }} ({{ $dodPct }} %)</b></div>
                            <div class="h-2 overflow-hidden rounded-full bg-[color:var(--nx-accent-soft)]">
                                <div class="h-full rounded-full bg-[color:var(--nx-success)] transition-all" style="width: {{ $dodPct }}%"></div>
                            </div>
                        </div>
                    @endif
                    <div class="space-y-1">
                        @forelse($dod as $k => $d)
                            <label class="flex items-center gap-2 rounded-[6px] px-2 py-1.5 text-sm hover:bg-[color:var(--nx-hover)]">
                                <input type="checkbox" wire:click="toggleDod({{ $k }})" @checked($d['checked']) class="rounded border-[color:var(--nx-line-strong)]">
                                <span class="flex-1 {{ $d['checked'] ? 'line-through text-[color:var(--nx-muted)]' : '' }}">{{ $d['label'] }}</span>
                                <button type="button" class="sp-ib" wire:click="removeDod({{ $k }})" aria-label="DoD-Punkt löschen">@svg('heroicon-o-trash', 'w-4 h-4')</button>
                            </label>
                        @empty
                            <div class="py-3 text-center text-sm text-[color:var(--nx-faint)]">Noch keine Definition of Done vorhanden.</div>
                        @endforelse
                    </div>
                    <form class="flex gap-2" wire:submit="addDod">
                        <input type="text" wire:model="dodInput" placeholder="Neuen DoD-Punkt hinzufügen …" aria-label="Neuer DoD-Punkt" class="sp-field flex-1">
                        <x-nx-button variant="primary" type="submit">@svg('heroicon-o-plus', 'w-4 h-4') Hinzufügen</x-nx-button>
                    </form>
                </div>
            </section>

            {{-- Hinweis-Toast für die Shell-Aktionen --}}
            <div x-show="toastText" x-cloak x-transition.opacity class="fixed bottom-6 left-1/2 z-50 -translate-x-1/2 rounded-[8px] bg-[color:var(--nx-text)] px-4 py-2 text-sm text-[color:var(--nx-surface)]" role="status" x-text="toastText"></div>

            <style>
                [x-cloak] { display: none !important; }
                .sp-ticket .sp-first { min-height: calc(100vh - 10.5rem); }
                .sp-ticket .sp-chat { flex: 1 1 auto; height: calc(100vh - 17rem); min-height: 26rem; }
                .sp-ticket .sp-pan { border-bottom: 1px solid var(--nx-line); background: var(--nx-bg); padding: 12px 16px; }
                .sp-ticket .sp-mail { max-width: 46rem; border: 1px solid var(--nx-line); border-radius: 14px; padding: 12px 14px; background: var(--nx-surface); }
                .sp-ticket .sp-out { margin-left: auto; background: color-mix(in srgb, var(--nx-accent) 6%, var(--nx-surface)); border-color: color-mix(in srgb, var(--nx-accent) 18%, var(--nx-line)); }
                .sp-ticket .sp-doc { display: inline-flex; align-items: center; gap: 6px; border: 1px solid var(--nx-line); border-radius: 8px; padding: 4px 8px; font-size: 12px; }
                .sp-ticket .sp-ib { display: inline-flex; align-items: center; justify-content: center; width: 28px; height: 28px; border-radius: 6px; color: var(--nx-muted); }
                .sp-ticket .sp-ib:hover { background: var(--nx-hover); color: var(--nx-text); }
                .sp-ticket .sp-cmp { border: 1px solid var(--nx-line-strong); border-radius: 16px; background: var(--nx-surface); }
                .sp-ticket .sp-cmp:focus-within { border-color: var(--nx-accent); }
                .sp-ticket .sp-ed { min-height: 3.5rem; max-height: 14rem; overflow-y: auto; padding: 12px 14px 6px; font-size: 14px; outline: none; }
                .sp-ticket .sp-ed:empty::before { content: attr(data-ph); color: var(--nx-faint); pointer-events: none; }
                .sp-ticket .sp-ed img { max-width: 16rem; max-height: 12rem; border-radius: 8px; display: inline-block; margin: 4px 0; }
                .sp-ticket .sp-adr { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; border: 1px solid var(--nx-line-strong); border-radius: 8px; padding: 6px 8px; background: var(--nx-surface); cursor: text; }
                .sp-ticket .sp-chip { display: inline-flex; align-items: center; gap: 4px; border-radius: 999px; padding: 2px 8px; font-size: 12px; background: var(--nx-accent-soft); }
                .sp-ticket .sp-chip-bad { background: rgba(224, 49, 49, .12); color: var(--nx-danger); }
                .sp-ticket .sp-field { border: 1px solid var(--nx-line-strong); border-radius: 8px; padding: 6px 10px; font-size: 14px; background: var(--nx-surface); }
                .sp-ticket .sp-mgrow { display: flex; width: 100%; align-items: center; justify-content: space-between; gap: 8px; border-radius: 8px; padding: 8px 10px; font-size: 14px; }
                .sp-ticket .sp-mgrow:hover { background: var(--nx-hover); }
            </style>
        </div>
    </x-ui-page-container>
</x-ui-page>
