{{--
    The Larapilot mark: the little robot of larapilot.web.ap.it, in one
    colour — it inherits the text colour, and its eyes and mouth are cut
    out, so whatever is behind it shows through. 32px grid.
--}}
@php $robotMask = 'lp-robot-'.substr(md5(uniqid('', true)), 0, 8); @endphp
<svg class="{{ $class ?? 'logo' }}" viewBox="0 0 32 32" aria-hidden="true" focusable="false">
    <defs>
        <mask id="{{ $robotMask }}" maskUnits="userSpaceOnUse" x="0" y="0" width="32" height="32">
            <rect width="32" height="32" fill="#fff"/>
            <circle cx="12.6" cy="15.6" r="2.1" fill="#000"/>
            <circle cx="19.4" cy="15.6" r="2.1" fill="#000"/>
            <rect x="12.2" y="20.3" width="7.6" height="1.8" rx="0.9" fill="#000"/>
        </mask>
    </defs>
    <circle cx="16" cy="4.6" r="1.8" fill="currentColor"/>
    <path d="M16 6.4v3" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>
    <rect x="4.2" y="14" width="3" height="5.6" rx="1.3" fill="currentColor"/>
    <rect x="24.8" y="14" width="3" height="5.6" rx="1.3" fill="currentColor"/>
    <rect x="7.2" y="9.2" width="17.6" height="16.3" rx="3.8" fill="currentColor" mask="url(#{{ $robotMask }})"/>
    <circle cx="13.3" cy="15" r="0.6" fill="currentColor"/>
    <circle cx="20.1" cy="15" r="0.6" fill="currentColor"/>
</svg>
