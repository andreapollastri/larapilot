{{--
    Diagrams in a story, a plan, or the PRD: a ```mermaid block is drawn as
    a picture — sketched by hand, like the diagrams of larapilot.web.ap.it:
    rough strokes on paper, Caveat for the writing, the marker on what the
    story adds (`classDef new`, whatever colours the source gives it).
    Mermaid and the handwriting are loaded from jsDelivr only on a page that
    has a diagram, in strict mode (no script, no click handler from the
    diagram), and drawn again when the theme changes. Offline, the source
    stays readable as code; without the font, the strokes stay sketched.
    A ```text block — a functional wireframe — keeps its box-drawing lines.
--}}
<style>
    /* Diagrams and wireframes sit on the same page of the sketchbook: paper, a dot grid, ink. */
    .mermaid-figure,
    .markdown pre:has(> code.language-text),
    .markdown pre:has(> code.language-wireframe) {
        --sketch-paper: #fafaf7;
        --sketch-dot: rgb(10 10 10 / 0.07);
        background-color: var(--sketch-paper);
        background-image: radial-gradient(var(--sketch-dot) 1px, transparent 1.3px);
        background-size: 20px 20px;
    }

    :root[data-theme="dark"] :is(.mermaid-figure, .markdown pre:has(> code.language-text), .markdown pre:has(> code.language-wireframe)) {
        --sketch-paper: #141415;
        --sketch-dot: rgb(255 255 255 / 0.06);
    }

    @media (prefers-color-scheme: dark) {
        :root:not([data-theme="light"]) :is(.mermaid-figure, .markdown pre:has(> code.language-text), .markdown pre:has(> code.language-wireframe)) {
            --sketch-paper: #141415;
            --sketch-dot: rgb(255 255 255 / 0.06);
        }
    }

    .mermaid-figure {
        margin: 1rem 0;
        padding: 20px 16px;
        border: 1px solid var(--border);
        border-radius: var(--radius-lg);
        overflow-x: auto;
        text-align: center;
    }

    .mermaid-figure svg { max-width: 100%; height: auto; }
    .mermaid-figure foreignObject { overflow: visible; }

    .markdown pre > code.language-text,
    .markdown pre > code.language-wireframe {
        font-family: ui-monospace, "SF Mono", "Cascadia Mono", "JetBrains Mono", Menlo, Consolas, monospace;
        line-height: 1.2;
        white-space: pre;
    }
</style>
<script>
    (function () {
        var blocks = Array.prototype.slice.call(document.querySelectorAll('pre > code.language-mermaid'));

        if (!blocks.length) {
            return;
        }

        var root = document.documentElement;
        var figures = [];
        var hand = '"Larapilot Hand"';

        function isDark() {
            var theme = root.getAttribute('data-theme');

            return theme ? theme === 'dark' : !!(window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches);
        }

        // Paper, ink, and one marker — the palette of the site.
        function palette(dark) {
            return dark
                ? { paper: '#141415', soft: '#1b1b1c', ink: '#f4f4f2', faint: '#6b6a63', marker: '#eab308', markerInk: '#0a0a0a', newFill: '#a16207' }
                : { paper: '#fafaf7', soft: '#ffffff', ink: '#0a0a0a', faint: '#a8a29e', marker: '#fde047', markerInk: '#0a0a0a', newFill: '#fde047' };
        }

        // What the story adds wears the marker, whatever the source asked for.
        function sketchSource(source, p) {
            var flow = /^\s*(?:flowchart|graph)\b/m.test(source);
            var newClass = 'classDef new fill:' + p.newFill + ',stroke:' + p.ink + ',color:' + p.ink + ',stroke-width:2px';

            source = source.replace(/^(\s*)classDef\s+new\b.*$/m, '$1' + newClass);

            if (flow && /:::new\b/.test(source) && !/^\s*classDef\s+new\b/m.test(source)) {
                source += '\n    ' + newClass;
            }

            return source;
        }

        // Sequence diagrams have no hand-drawn look in Mermaid: their lines get a pencil's wobble instead.
        function wobble(svg, id) {
            if (svg.getAttribute('aria-roledescription') !== 'sequence') {
                return;
            }

            var ns = 'http://www.w3.org/2000/svg';
            var box = svg.viewBox && svg.viewBox.baseVal;
            var defs = svg.querySelector('defs') || svg.insertBefore(document.createElementNS(ns, 'defs'), svg.firstChild);
            var filter = document.createElementNS(ns, 'filter');
            var noise = document.createElementNS(ns, 'feTurbulence');
            var shift = document.createElementNS(ns, 'feDisplacementMap');

            filter.setAttribute('id', id);
            filter.setAttribute('filterUnits', 'userSpaceOnUse');

            if (box) {
                filter.setAttribute('x', String(box.x - 20));
                filter.setAttribute('y', String(box.y - 20));
                filter.setAttribute('width', String(box.width + 40));
                filter.setAttribute('height', String(box.height + 40));
            }

            noise.setAttribute('type', 'fractalNoise');
            noise.setAttribute('baseFrequency', '0.035');
            noise.setAttribute('numOctaves', '2');
            noise.setAttribute('seed', '7');
            shift.setAttribute('in', 'SourceGraphic');
            shift.setAttribute('scale', '3');
            filter.appendChild(noise);
            filter.appendChild(shift);
            defs.appendChild(filter);

            Array.prototype.forEach.call(svg.querySelectorAll('line, rect, path, polygon, circle'), function (el) {
                if (!el.closest('defs, marker')) {
                    el.style.filter = 'url(#' + id + ')';
                }
            });
        }

        function draw() {
            var dark = isDark();
            var p = palette(dark);
            var font = (document.fonts && document.fonts.check('600 18px ' + hand) ? hand + ', ' : '') + getComputedStyle(document.body).fontFamily;

            window.mermaid.initialize({
                startOnLoad: false,
                securityLevel: 'strict',
                look: 'handDrawn',
                handDrawnSeed: 3,
                theme: 'base',
                fontFamily: font,
                fontSize: 19,
                themeVariables: {
                    darkMode: dark,
                    background: p.paper,
                    fontFamily: font,
                    fontSize: '19px',
                    primaryColor: p.soft, primaryTextColor: p.ink, primaryBorderColor: p.ink,
                    secondaryColor: p.soft, tertiaryColor: p.paper,
                    lineColor: p.ink, textColor: p.ink, mainBkg: p.soft, nodeBorder: p.ink,
                    clusterBkg: p.paper, clusterBorder: p.faint, edgeLabelBackground: p.paper, titleColor: p.ink,
                    actorBkg: p.soft, actorBorder: p.ink, actorTextColor: p.ink, actorLineColor: p.faint,
                    signalColor: p.ink, signalTextColor: p.ink, loopTextColor: p.ink,
                    labelBoxBkgColor: p.marker, labelBoxBorderColor: p.ink, labelTextColor: p.markerInk,
                    noteBkgColor: p.marker, noteBorderColor: p.ink, noteTextColor: p.markerInk,
                    activationBkgColor: p.marker, activationBorderColor: p.ink, sequenceNumberColor: p.markerInk,
                    transitionColor: p.ink, stateLabelColor: p.ink, stateBkg: p.soft, labelColor: p.ink, altBackground: p.paper
                },
                flowchart: { curve: 'basis' },
                sequence: { actorFontFamily: font, messageFontFamily: font, noteFontFamily: font, actorFontWeight: 600, messageFontWeight: 600, noteFontWeight: 600 }
            });

            figures.forEach(function (figure, index) {
                var id = 'lp-mermaid-' + index + '-' + Date.now();

                window.mermaid.render(id, sketchSource(figure.source, p)).then(function (out) {
                    figure.node.innerHTML = out.svg;

                    var svg = figure.node.querySelector('svg');

                    if (svg) {
                        wobble(svg, id + '-pencil');
                    }

                    if (figure.pre && figure.pre.parentNode) {
                        figure.pre.parentNode.replaceChild(figure.node, figure.pre);
                        figure.pre = null;
                    }
                }).catch(function () {
                    if (figure.pre) {
                        figure.pre.setAttribute('title', 'This diagram could not be drawn: the Mermaid source is shown as written.');
                    }
                });
            });
        }

        blocks.forEach(function (code) {
            var node = document.createElement('figure');
            node.className = 'mermaid-figure';
            node.setAttribute('role', 'img');
            node.setAttribute('aria-label', 'Diagram');
            figures.push({ source: code.textContent, pre: code.parentNode, node: node });
        });

        // The handwriting first (it sizes the boxes), but never more than a moment: the diagrams wait for nobody.
        var handwriting = new Promise(function (resolve) {
            if (!window.FontFace || !document.fonts) {
                return resolve();
            }

            var face = new FontFace('Larapilot Hand', 'url(https://cdn.jsdelivr.net/fontsource/fonts/caveat@5.3.0/latin-600-normal.woff2) format("woff2")', { weight: '600', display: 'block' });

            face.load().then(function (loaded) { document.fonts.add(loaded); resolve(); }, resolve);
            setTimeout(resolve, 2500);
        });

        var script = document.createElement('script');
        script.src = 'https://cdn.jsdelivr.net/npm/mermaid@11/dist/mermaid.min.js';
        script.async = true;
        script.onload = function () {
            handwriting.then(function () {
                draw();

                new MutationObserver(draw).observe(root, { attributes: true, attributeFilter: ['data-theme'] });

                if (window.matchMedia) {
                    var query = window.matchMedia('(prefers-color-scheme: dark)');

                    if (query.addEventListener) {
                        query.addEventListener('change', draw);
                    }
                }
            });
        };
        document.head.appendChild(script);
    })();
</script>
