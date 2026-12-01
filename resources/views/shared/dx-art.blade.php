{{--
    The artwork of the door: developer experience, abstract. Work flows in
    from the edges as branches — commits riding them — and meets at the
    pilot in the middle; the tools and agents it works with circle it on
    their orbits, a few glyphs of the trade drift around. Pure SVG and CSS,
    no image and nothing remote; still when the person asks for less motion.
--}}
<svg class="dx-art" viewBox="0 0 640 720" preserveAspectRatio="xMidYMid slice" role="img" aria-label="An abstract drawing: branches of work flowing into the Larapilot robot at the centre, tools orbiting it" focusable="false">
    <defs>
        <linearGradient id="dx-flow-1" x1="0" y1="1" x2="1" y2="0">
            <stop offset="0" stop-color="#6366f1" stop-opacity="0"/>
            <stop offset=".55" stop-color="#6366f1"/>
            <stop offset="1" stop-color="#22d3ee"/>
        </linearGradient>
        <linearGradient id="dx-flow-2" x1="0" y1="1" x2="1" y2="0">
            <stop offset="0" stop-color="#10b981" stop-opacity="0"/>
            <stop offset=".6" stop-color="#10b981"/>
            <stop offset="1" stop-color="#a3e635"/>
        </linearGradient>
        <linearGradient id="dx-flow-3" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0" stop-color="#f59e0b" stop-opacity="0"/>
            <stop offset=".6" stop-color="#f59e0b"/>
            <stop offset="1" stop-color="#f43f5e"/>
        </linearGradient>
        <linearGradient id="dx-flow-4" x1="1" y1="1" x2="0" y2="0">
            <stop offset="0" stop-color="#a855f7" stop-opacity="0"/>
            <stop offset=".6" stop-color="#a855f7"/>
            <stop offset="1" stop-color="#ec4899"/>
        </linearGradient>
        <radialGradient id="dx-glow" cx=".5" cy=".5" r=".5">
            <stop offset="0" stop-color="#fff" stop-opacity=".32"/>
            <stop offset=".45" stop-color="#818cf8" stop-opacity=".14"/>
            <stop offset="1" stop-color="#818cf8" stop-opacity="0"/>
        </radialGradient>
        <radialGradient id="dx-fade" cx=".5" cy=".46" r=".62">
            <stop offset="0" stop-color="#fff"/>
            <stop offset=".7" stop-color="#fff" stop-opacity=".5"/>
            <stop offset="1" stop-color="#fff" stop-opacity="0"/>
        </radialGradient>
        <mask id="dx-grid-mask"><rect width="640" height="720" fill="url(#dx-fade)"/></mask>
        <pattern id="dx-dots" width="22" height="22" patternUnits="userSpaceOnUse">
            <circle cx="1.5" cy="1.5" r="1.1" fill="#fff" fill-opacity=".16"/>
        </pattern>
        <filter id="dx-blur" x="-50%" y="-50%" width="200%" height="200%"><feGaussianBlur stdDeviation="42"/></filter>
        <filter id="dx-soft" x="-50%" y="-50%" width="200%" height="200%"><feGaussianBlur stdDeviation="3"/></filter>
    </defs>

    {{-- aurora --}}
    <g filter="url(#dx-blur)" opacity=".55">
        <circle class="dx-drift dx-drift-a" cx="150" cy="170" r="150" fill="#4f46e5"/>
        <circle class="dx-drift dx-drift-b" cx="520" cy="250" r="130" fill="#7c3aed"/>
        <circle class="dx-drift dx-drift-c" cx="430" cy="600" r="150" fill="#0891b2"/>
        <circle class="dx-drift dx-drift-a" cx="110" cy="590" r="110" fill="#059669"/>
    </g>

    {{-- the canvas of an editor --}}
    <rect width="640" height="720" fill="url(#dx-dots)" mask="url(#dx-grid-mask)"/>

    {{-- orbits: tools and agents around the pilot --}}
    <g transform="translate(330 330)" fill="none">
        <circle r="250" stroke="#fff" stroke-opacity=".08" stroke-dasharray="2 7"/>
        <circle r="178" stroke="#fff" stroke-opacity=".11"/>
        <circle r="112" stroke="#fff" stroke-opacity=".14" stroke-dasharray="1 5"/>

        <g class="dx-orbit dx-orbit-slow">
            <circle cx="250" r="5" fill="#22d3ee"/><circle cx="250" r="14" fill="#22d3ee" fill-opacity=".18"/>
            <circle cx="-177" cy="177" r="4" fill="#a855f7"/><circle cx="-177" cy="177" r="12" fill="#a855f7" fill-opacity=".18"/>
            <circle cx="-60" cy="-243" r="3" fill="#fff" fill-opacity=".7"/>
        </g>
        <g class="dx-orbit dx-orbit-mid">
            <circle cx="-178" r="5" fill="#10b981"/><circle cx="-178" r="15" fill="#10b981" fill-opacity=".2"/>
            <circle cx="126" cy="-126" r="4" fill="#f59e0b"/><circle cx="126" cy="-126" r="12" fill="#f59e0b" fill-opacity=".2"/>
            <circle cx="60" cy="168" r="2.5" fill="#fff" fill-opacity=".7"/>
        </g>
        <g class="dx-orbit dx-orbit-fast">
            <circle cx="0" cy="112" r="4" fill="#f43f5e"/><circle cx="0" cy="112" r="11" fill="#f43f5e" fill-opacity=".2"/>
            <circle cx="97" cy="-56" r="2.5" fill="#fff" fill-opacity=".8"/>
        </g>
    </g>

    {{-- branches of work flowing in --}}
    <g fill="none" stroke-linecap="round">
        <path d="M-20 690 C 90 610, 140 470, 250 420 S 300 360, 330 330" stroke="url(#dx-flow-1)" stroke-width="2.2"/>
        <path d="M-20 470 C 70 470, 150 440, 210 395 S 290 345, 330 330" stroke="url(#dx-flow-2)" stroke-width="2"/>
        <path d="M150 -20 C 170 90, 220 200, 270 260 S 315 315, 330 330" stroke="url(#dx-flow-3)" stroke-width="2"/>
        <path d="M660 640 C 560 600, 470 520, 420 450 S 350 360, 330 330" stroke="url(#dx-flow-4)" stroke-width="2"/>

        <g stroke="#fff" stroke-opacity=".9" stroke-width="2.2" stroke-dasharray="3 160" class="dx-flow">
            <path d="M-20 690 C 90 610, 140 470, 250 420 S 300 360, 330 330"/>
            <path d="M-20 470 C 70 470, 150 440, 210 395 S 290 345, 330 330" class="dx-flow-late"/>
            <path d="M150 -20 C 170 90, 220 200, 270 260 S 315 315, 330 330" class="dx-flow-later"/>
            <path d="M660 640 C 560 600, 470 520, 420 450 S 350 360, 330 330" class="dx-flow-late"/>
        </g>

        {{-- commits --}}
        <g stroke-width="2" fill="#0a0a0a">
            <circle cx="96" cy="602" r="5.5" stroke="#818cf8"/>
            <circle cx="182" cy="455" r="5.5" stroke="#6366f1"/>
            <circle cx="118" cy="455" r="5" stroke="#34d399"/>
            <circle cx="203" cy="160" r="5" stroke="#fbbf24"/>
            <circle cx="500" cy="560" r="5.5" stroke="#c084fc"/>
            <circle cx="430" cy="462" r="4.5" stroke="#e879f9"/>
        </g>
    </g>

    {{-- the pilot --}}
    <circle cx="330" cy="330" r="120" fill="url(#dx-glow)" class="dx-pulse"/>
    <g transform="translate(330 330)">
        <rect x="-46" y="-46" width="92" height="92" rx="24" fill="#fff" fill-opacity=".07" stroke="#fff" stroke-opacity=".22"/>
        <rect x="-46" y="-46" width="92" height="92" rx="24" fill="none" stroke="#a5b4fc" stroke-opacity=".5" filter="url(#dx-soft)"/>
        <g transform="translate(-30 -30) scale(1.875)" fill="#fff">
            <circle cx="16" cy="4.6" r="1.8"/>
            <path d="M16 6.4v3" stroke="#fff" stroke-width="1.7" stroke-linecap="round"/>
            <rect x="4.2" y="14" width="3" height="5.6" rx="1.3" fill-opacity=".85"/>
            <rect x="24.8" y="14" width="3" height="5.6" rx="1.3" fill-opacity=".85"/>
            <rect x="7.2" y="9.2" width="17.6" height="16.3" rx="3.8"/>
            <circle cx="12.6" cy="15.6" r="2.1" fill="#18181b" class="dx-eye"/>
            <circle cx="19.4" cy="15.6" r="2.1" fill="#18181b" class="dx-eye"/>
            <circle cx="13.3" cy="15" r=".6"/>
            <circle cx="20.1" cy="15" r=".6"/>
            <rect x="12.2" y="20.3" width="7.6" height="1.8" rx=".9" fill="#18181b"/>
        </g>
    </g>

    {{-- glyphs of the trade --}}
    <g font-family="ui-monospace, SFMono-Regular, Menlo, Consolas, monospace" font-size="15" font-weight="500">
        <g class="dx-float dx-float-a">
            <rect x="452" y="92" width="74" height="34" rx="9" fill="#fff" fill-opacity=".06" stroke="#fff" stroke-opacity=".16"/>
            <text x="489" y="114" text-anchor="middle" fill="#e5e7eb">{ }</text>
        </g>
        <g class="dx-float dx-float-b">
            <rect x="60" y="250" width="80" height="34" rx="9" fill="#fff" fill-opacity=".06" stroke="#fff" stroke-opacity=".16"/>
            <text x="100" y="272" text-anchor="middle" fill="#e5e7eb">&lt;/&gt;</text>
        </g>
        <g class="dx-float dx-float-c">
            <rect x="500" y="388" width="70" height="34" rx="9" fill="#fff" fill-opacity=".06" stroke="#fff" stroke-opacity=".16"/>
            <text x="535" y="410" text-anchor="middle" fill="#a5f3fc">mcp</text>
        </g>
        <g class="dx-float dx-float-a">
            <rect x="246" y="532" width="104" height="34" rx="9" fill="#fff" fill-opacity=".06" stroke="#fff" stroke-opacity=".16"/>
            <text x="262" y="554" fill="#86efac">$</text>
            <text x="278" y="554" fill="#e5e7eb">ship</text>
            <rect x="319" y="542" width="8" height="15" rx="1" fill="#e5e7eb" class="dx-caret"/>
        </g>
    </g>
</svg>
