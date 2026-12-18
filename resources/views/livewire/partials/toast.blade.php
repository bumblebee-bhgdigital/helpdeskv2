{{-- Kurzer Hinweis unten (für Knöpfe, die noch nur Oberfläche sind). Auslösen: $dispatch('sp-toast', 'Text') --}}
<div x-data="{ text: '' }" x-on:sp-toast.window="text = $event.detail; clearTimeout($el._t); $el._t = setTimeout(() => text = '', 3000)"
     x-show="text" x-cloak x-transition.opacity role="status" x-text="text"
     class="fixed bottom-6 left-1/2 z-50 -translate-x-1/2 rounded-[8px] bg-[color:var(--nx-text)] px-4 py-2 text-sm text-[color:var(--nx-surface)]"></div>
