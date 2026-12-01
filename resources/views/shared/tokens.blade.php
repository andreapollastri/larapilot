{{--
    The design tokens of every Larapilot screen — the dashboard, the door,
    the public roadmap. shadcn/ui v4, base colour `neutral`, with shadcn's
    own names and values (ui.shadcn.com/docs/theming), so a variable here
    means what it means in a shadcn app's `globals.css`.

    Beyond shadcn, a few Larapilot extensions that a backlog needs and a
    generic theme does not have: the tones of a status (`--ok`, `--warn`,
    `--danger`, `--violet` and their `-fill`), the five workflow states
    (`--status-*`), the heat scale of a calendar (`--heat-*`), and the
    colour of a link in running text (`--link`). Their values are the
    Tailwind v4 palette, in oklch, like the rest.

    The theme follows the system; `data-theme="light|dark"` on <html>
    forces one (the switch in the sidebar keeps it in localStorage).
    Included inside a <style> element: plain CSS, no tags.
--}}
:root {
    color-scheme: light;

    --font-sans: "Geist", "Geist Variable", "Inter", ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
    --font-mono: "Geist Mono", ui-monospace, SFMono-Regular, "SF Mono", Menlo, Monaco, Consolas, "Liberation Mono", monospace;

    /* shadcn/ui — neutral, new-york-v4 */
    --radius: 0.625rem;
    --radius-sm: calc(var(--radius) - 4px);
    --radius-md: calc(var(--radius) - 2px);
    --radius-lg: var(--radius);
    --radius-xl: calc(var(--radius) + 4px);
    --background: oklch(1 0 0);
    --foreground: oklch(0.145 0 0);
    --card: oklch(1 0 0);
    --card-foreground: oklch(0.145 0 0);
    --popover: oklch(1 0 0);
    --popover-foreground: oklch(0.145 0 0);
    --primary: oklch(0.205 0 0);
    --primary-foreground: oklch(0.985 0 0);
    --secondary: oklch(0.97 0 0);
    --secondary-foreground: oklch(0.205 0 0);
    --muted: oklch(0.97 0 0);
    --muted-foreground: oklch(0.556 0 0);
    --accent: oklch(0.97 0 0);
    --accent-foreground: oklch(0.205 0 0);
    --destructive: oklch(0.577 0.245 27.325);
    --border: oklch(0.922 0 0);
    --input: oklch(0.922 0 0);
    --ring: oklch(0.708 0 0);
    --chart-1: oklch(0.646 0.222 41.116);
    --chart-2: oklch(0.6 0.118 184.704);
    --chart-3: oklch(0.398 0.07 227.392);
    --chart-4: oklch(0.828 0.189 84.429);
    --chart-5: oklch(0.769 0.188 70.08);
    --sidebar: oklch(0.985 0 0);
    --sidebar-foreground: oklch(0.145 0 0);
    --sidebar-primary: oklch(0.205 0 0);
    --sidebar-primary-foreground: oklch(0.985 0 0);
    --sidebar-accent: oklch(0.97 0 0);
    --sidebar-accent-foreground: oklch(0.205 0 0);
    --sidebar-border: oklch(0.922 0 0);
    --sidebar-ring: oklch(0.708 0 0);

    /* Tailwind v4 shadows */
    --shadow-xs: 0 1px 2px 0 rgb(0 0 0 / 0.05);
    --shadow-sm: 0 1px 3px 0 rgb(0 0 0 / 0.1), 0 1px 2px -1px rgb(0 0 0 / 0.1);
    --shadow-md: 0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1);
    --shadow-lg: 0 10px 15px -3px rgb(0 0 0 / 0.1), 0 4px 6px -4px rgb(0 0 0 / 0.1);
    --shadow-xl: 0 20px 25px -5px rgb(0 0 0 / 0.1), 0 8px 10px -6px rgb(0 0 0 / 0.1);

    /* the registry's dark: variants, as tokens */
    --input-bg: transparent;
    --outline-bg: var(--background);
    --outline-hover: var(--accent);
    --ghost-hover: var(--accent);
    --overlay: rgb(0 0 0 / 0.5);

    /* Larapilot extensions */
    --link: oklch(0.546 0.245 262.881);
    --ok: oklch(0.527 0.154 150.069);
    --ok-fill: oklch(0.696 0.17 162.48);
    --ok-soft: oklch(0.962 0.044 156.743);
    --warn: oklch(0.555 0.163 48.998);
    --warn-fill: oklch(0.769 0.188 70.08);
    --danger: oklch(0.577 0.245 27.325);
    --danger-fill: oklch(0.637 0.237 25.331);
    --danger-soft: oklch(0.971 0.013 17.38);
    --violet: oklch(0.541 0.281 293.009);
    --violet-fill: oklch(0.606 0.25 292.717);
    --sky-fill: oklch(0.685 0.169 237.323);
    --status-todo: oklch(0.708 0 0);
    --status-planned: oklch(0.623 0.214 259.815);
    --status-progress: oklch(0.769 0.188 70.08);
    --status-review: oklch(0.606 0.25 292.717);
    --status-done: oklch(0.696 0.17 162.48);
    --heat-0: oklch(0.97 0 0);
    --heat-1: oklch(0.905 0.093 164.15);
    --heat-2: oklch(0.765 0.177 163.223);
    --heat-3: oklch(0.596 0.145 163.225);
    --heat-4: oklch(0.432 0.095 166.913);
    --select-chevron: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23737373' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E");
}

@media (prefers-color-scheme: dark) {
    :root:not([data-theme="light"]) {
        color-scheme: dark;
        --background: oklch(0.145 0 0);
        --foreground: oklch(0.985 0 0);
        --card: oklch(0.205 0 0);
        --card-foreground: oklch(0.985 0 0);
        --popover: oklch(0.205 0 0);
        --popover-foreground: oklch(0.985 0 0);
        --primary: oklch(0.922 0 0);
        --primary-foreground: oklch(0.205 0 0);
        --secondary: oklch(0.269 0 0);
        --secondary-foreground: oklch(0.985 0 0);
        --muted: oklch(0.269 0 0);
        --muted-foreground: oklch(0.708 0 0);
        --accent: oklch(0.269 0 0);
        --accent-foreground: oklch(0.985 0 0);
        --destructive: oklch(0.704 0.191 22.216);
        --border: oklch(1 0 0 / 10%);
        --input: oklch(1 0 0 / 15%);
        --ring: oklch(0.556 0 0);
        --chart-1: oklch(0.488 0.243 264.376);
        --chart-2: oklch(0.696 0.17 162.48);
        --chart-3: oklch(0.769 0.188 70.08);
        --chart-4: oklch(0.627 0.265 303.9);
        --chart-5: oklch(0.645 0.246 16.439);
        --sidebar: oklch(0.205 0 0);
        --sidebar-foreground: oklch(0.985 0 0);
        --sidebar-primary: oklch(0.488 0.243 264.376);
        --sidebar-primary-foreground: oklch(0.985 0 0);
        --sidebar-accent: oklch(0.269 0 0);
        --sidebar-accent-foreground: oklch(0.985 0 0);
        --sidebar-border: oklch(1 0 0 / 10%);
        --sidebar-ring: oklch(0.556 0 0);
        --shadow-xs: 0 1px 2px 0 rgb(0 0 0 / 0.3);
        --shadow-sm: 0 1px 3px 0 rgb(0 0 0 / 0.4), 0 1px 2px -1px rgb(0 0 0 / 0.4);
        --input-bg: color-mix(in oklab, var(--input) 30%, transparent);
        --outline-bg: color-mix(in oklab, var(--input) 30%, transparent);
        --outline-hover: color-mix(in oklab, var(--input) 50%, transparent);
        --ghost-hover: color-mix(in oklab, var(--accent) 50%, transparent);
        --overlay: rgb(0 0 0 / 0.6);
        --link: oklch(0.707 0.165 254.624);
        --ok: oklch(0.792 0.209 151.711);
        --ok-soft: oklch(0.266 0.065 152.934);
        --warn: oklch(0.828 0.189 84.429);
        --danger: oklch(0.704 0.191 22.216);
        --danger-soft: oklch(0.258 0.092 26.042);
        --violet: oklch(0.702 0.183 293.541);
        --sky-fill: oklch(0.746 0.16 232.661);
        --status-todo: oklch(0.556 0 0);
        --status-planned: oklch(0.707 0.165 254.624);
        --status-progress: oklch(0.828 0.189 84.429);
        --status-review: oklch(0.702 0.183 293.541);
        --status-done: oklch(0.765 0.177 163.223);
        --heat-0: oklch(0.269 0 0);
        --heat-1: oklch(0.378 0.077 168.94);
        --heat-2: oklch(0.508 0.118 165.612);
        --heat-3: oklch(0.696 0.17 162.48);
        --heat-4: oklch(0.845 0.143 164.978);
        --select-chevron: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23a1a1a1' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E");
    }
}

:root[data-theme="dark"] {
    color-scheme: dark;
    --background: oklch(0.145 0 0);
    --foreground: oklch(0.985 0 0);
    --card: oklch(0.205 0 0);
    --card-foreground: oklch(0.985 0 0);
    --popover: oklch(0.205 0 0);
    --popover-foreground: oklch(0.985 0 0);
    --primary: oklch(0.922 0 0);
    --primary-foreground: oklch(0.205 0 0);
    --secondary: oklch(0.269 0 0);
    --secondary-foreground: oklch(0.985 0 0);
    --muted: oklch(0.269 0 0);
    --muted-foreground: oklch(0.708 0 0);
    --accent: oklch(0.269 0 0);
    --accent-foreground: oklch(0.985 0 0);
    --destructive: oklch(0.704 0.191 22.216);
    --border: oklch(1 0 0 / 10%);
    --input: oklch(1 0 0 / 15%);
    --ring: oklch(0.556 0 0);
    --chart-1: oklch(0.488 0.243 264.376);
    --chart-2: oklch(0.696 0.17 162.48);
    --chart-3: oklch(0.769 0.188 70.08);
    --chart-4: oklch(0.627 0.265 303.9);
    --chart-5: oklch(0.645 0.246 16.439);
    --sidebar: oklch(0.205 0 0);
    --sidebar-foreground: oklch(0.985 0 0);
    --sidebar-primary: oklch(0.488 0.243 264.376);
    --sidebar-primary-foreground: oklch(0.985 0 0);
    --sidebar-accent: oklch(0.269 0 0);
    --sidebar-accent-foreground: oklch(0.985 0 0);
    --sidebar-border: oklch(1 0 0 / 10%);
    --sidebar-ring: oklch(0.556 0 0);
    --shadow-xs: 0 1px 2px 0 rgb(0 0 0 / 0.3);
    --shadow-sm: 0 1px 3px 0 rgb(0 0 0 / 0.4), 0 1px 2px -1px rgb(0 0 0 / 0.4);
    --input-bg: color-mix(in oklab, var(--input) 30%, transparent);
    --outline-bg: color-mix(in oklab, var(--input) 30%, transparent);
    --outline-hover: color-mix(in oklab, var(--input) 50%, transparent);
    --ghost-hover: color-mix(in oklab, var(--accent) 50%, transparent);
    --overlay: rgb(0 0 0 / 0.6);
    --link: oklch(0.707 0.165 254.624);
    --ok: oklch(0.792 0.209 151.711);
    --ok-soft: oklch(0.266 0.065 152.934);
    --warn: oklch(0.828 0.189 84.429);
    --danger: oklch(0.704 0.191 22.216);
    --danger-soft: oklch(0.258 0.092 26.042);
    --violet: oklch(0.702 0.183 293.541);
    --sky-fill: oklch(0.746 0.16 232.661);
    --status-todo: oklch(0.556 0 0);
    --status-planned: oklch(0.707 0.165 254.624);
    --status-progress: oklch(0.828 0.189 84.429);
    --status-review: oklch(0.702 0.183 293.541);
    --status-done: oklch(0.765 0.177 163.223);
    --heat-0: oklch(0.269 0 0);
    --heat-1: oklch(0.378 0.077 168.94);
    --heat-2: oklch(0.508 0.118 165.612);
    --heat-3: oklch(0.696 0.17 162.48);
    --heat-4: oklch(0.845 0.143 164.978);
    --select-chevron: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23a1a1a1' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E");
}
