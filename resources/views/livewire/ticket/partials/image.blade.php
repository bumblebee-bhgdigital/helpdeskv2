{{-- Platzhalter-Bild (inline SVG) für Beispiel-Mails --}}
@if($kind === 'screen')
    <svg viewBox="0 0 320 180" class="block w-full h-auto" role="img" aria-label="{{ $name }}">
        <rect width="320" height="180" fill="#f4f4f2"/><rect width="320" height="22" fill="#e4e4e0"/>
        <circle cx="12" cy="11" r="4" fill="#d0d0cb"/><circle cx="24" cy="11" r="4" fill="#d0d0cb"/>
        <rect x="16" y="36" width="140" height="10" rx="3" fill="#cfcfca"/>
        <rect x="16" y="56" width="288" height="8" rx="3" fill="#e2e2de"/><rect x="16" y="70" width="240" height="8" rx="3" fill="#e2e2de"/>
        <rect x="16" y="92" width="288" height="44" rx="6" fill="#fff" stroke="#e05a4f" stroke-width="2"/>
        <rect x="26" y="104" width="120" height="8" rx="3" fill="#e05a4f" opacity=".7"/><rect x="26" y="118" width="180" height="8" rx="3" fill="#d9d9d4"/>
        <rect x="16" y="148" width="80" height="18" rx="5" fill="#cfcfca"/>
    </svg>
@else
    <svg viewBox="0 0 320 200" class="block w-full h-auto" role="img" aria-label="{{ $name }}">
        <rect width="320" height="200" fill="#d8cfc2"/><rect x="60" y="40" width="200" height="120" rx="6" fill="#fbfaf7" transform="rotate(-4 160 100)"/>
        <g transform="rotate(-4 160 100)"><rect x="76" y="58" width="90" height="10" rx="3" fill="#3a3a38"/><rect x="76" y="78" width="150" height="7" rx="3" fill="#8a8a85"/>
        <rect x="76" y="92" width="130" height="7" rx="3" fill="#8a8a85"/><rect x="76" y="106" width="110" height="7" rx="3" fill="#e05a4f"/>
        <rect x="190" y="122" width="54" height="26" fill="#3a3a38" opacity=".8"/></g>
    </svg>
@endif
