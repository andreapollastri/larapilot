{{--
    Diagrams in a story, a plan, or the PRD: a ```mermaid block is drawn as
    a picture. Mermaid is loaded from jsDelivr only on a page that has one,
    in strict mode (no script, no click handler from the diagram), and drawn
    again when the theme changes. Offline, the source stays readable as code.
    A ```text block — a functional wireframe — keeps its box-drawing lines.
--}}
<style>
    .mermaid-figure {
        margin: 1rem 0;
        padding: 16px;
        border: 1px solid var(--border);
        border-radius: var(--radius-lg);
        background: var(--card);
        overflow-x: auto;
        text-align: center;
    }

    .mermaid-figure svg { max-width: 100%; height: auto; }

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

        function isDark() {
            var theme = root.getAttribute('data-theme');

            return theme ? theme === 'dark' : !!(window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches);
        }

        function draw() {
            window.mermaid.initialize({
                startOnLoad: false,
                securityLevel: 'strict',
                theme: isDark() ? 'dark' : 'neutral',
                fontFamily: getComputedStyle(document.body).fontFamily
            });

            figures.forEach(function (figure, index) {
                window.mermaid.render('lp-mermaid-' + index + '-' + Date.now(), figure.source).then(function (out) {
                    figure.node.innerHTML = out.svg;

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

        var script = document.createElement('script');
        script.src = 'https://cdn.jsdelivr.net/npm/mermaid@11/dist/mermaid.min.js';
        script.async = true;
        script.onload = function () {
            draw();

            new MutationObserver(draw).observe(root, { attributes: true, attributeFilter: ['data-theme'] });

            if (window.matchMedia) {
                var query = window.matchMedia('(prefers-color-scheme: dark)');

                if (query.addEventListener) {
                    query.addEventListener('change', draw);
                }
            }
        };
        document.head.appendChild(script);
    })();
</script>
