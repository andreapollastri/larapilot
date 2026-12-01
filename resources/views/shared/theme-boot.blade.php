{{-- Before the first paint, so a saved theme never flashes the other one — and a collapsed sidebar never jumps open. --}}
<script>
    (function () {
        try {
            var root = document.documentElement;
            var theme = localStorage.getItem('larapilot-theme');

            if (theme === 'light' || theme === 'dark') {
                root.setAttribute('data-theme', theme);
            }

            if (localStorage.getItem('larapilot-sidebar') === 'collapsed') {
                root.setAttribute('data-sidebar', 'collapsed');
            }
        } catch (error) {}
    })();
</script>
