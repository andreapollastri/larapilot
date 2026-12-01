@php
    // Who is at the keyboard: the signed-in user, or — on a developer's own
    // machine — an implicit admin. The menu shows the pages of their role.
    $access = app(\Larapilot\Services\Auth\DashboardSession::class);
    $accessPolicy = $access->policy();
    $actor = $access->actor();
    $configService = app(\Larapilot\Services\ConfigService::class);

    $navigation = [
        'Workflow' => [
            ['route' => 'larapilot.dashboard.index', 'active' => ['larapilot.dashboard.index', 'larapilot.dashboard.spec'], 'label' => 'Board', 'icon' => 'board'],
            ['route' => 'larapilot.dashboard.prd', 'active' => ['larapilot.dashboard.prd'], 'label' => 'PRD', 'icon' => 'prd'],
            ['route' => 'larapilot.dashboard.inception', 'active' => ['larapilot.dashboard.inception'], 'label' => 'Inception', 'icon' => 'inception'],
            ['route' => 'larapilot.dashboard.plan', 'active' => ['larapilot.dashboard.plan'], 'label' => 'Plan', 'icon' => 'plan'],
            ['route' => 'larapilot.dashboard.versions', 'active' => ['larapilot.dashboard.versions*'], 'label' => 'Versions', 'icon' => 'versions', 'area' => 'versions'],
            ['route' => 'larapilot.dashboard.roadmap', 'active' => ['larapilot.dashboard.roadmap*'], 'label' => 'Roadmap', 'icon' => 'roadmap', 'area' => 'roadmap'],
            ['route' => 'larapilot.dashboard.design', 'active' => ['larapilot.dashboard.design*'], 'label' => 'Design', 'icon' => 'design'],
        ],
        'Workspace' => [
            ['route' => 'larapilot.dashboard.about', 'active' => ['larapilot.dashboard.about'], 'label' => 'About', 'icon' => 'about'],
            ['route' => 'larapilot.dashboard.updates', 'active' => ['larapilot.dashboard.updates'], 'label' => 'Updates', 'icon' => 'refresh', 'area' => 'updates'],
            ['route' => 'larapilot.dashboard.settings', 'active' => ['larapilot.dashboard.settings'], 'label' => 'Settings', 'icon' => 'settings'],
            ['route' => 'larapilot.dashboard.skills', 'active' => ['larapilot.dashboard.skill*'], 'label' => 'Skills', 'icon' => 'skills'],
            ['route' => 'larapilot.dashboard.mcp', 'active' => ['larapilot.dashboard.mcp*'], 'label' => 'MCP servers', 'icon' => 'mcp', 'area' => 'mcp'],
            ['route' => 'larapilot.dashboard.files', 'active' => ['larapilot.dashboard.files*'], 'label' => 'File manager', 'icon' => 'files', 'when' => $configService->fileManagerBrowsable()],
            ['route' => 'larapilot.dashboard.database', 'active' => ['larapilot.dashboard.database*'], 'label' => 'Database', 'icon' => 'database', 'when' => $configService->databaseViewerBrowsable()],
            ['route' => 'larapilot.dashboard.logs', 'active' => ['larapilot.dashboard.logs*'], 'label' => 'Logs', 'icon' => 'logs', 'when' => $configService->logViewerBrowsable()],
            ['route' => 'larapilot.dashboard.laravel', 'active' => ['larapilot.dashboard.laravel*'], 'label' => 'Laravel', 'icon' => 'laravel', 'when' => $configService->laravelViewerBrowsable()],
            ['route' => 'larapilot.dashboard.git', 'active' => ['larapilot.dashboard.git'], 'label' => 'Git', 'icon' => 'git'],
        ],
        'Insights' => [
            ['route' => 'larapilot.dashboard.forecast', 'active' => ['larapilot.dashboard.forecast*'], 'label' => 'Forecast', 'icon' => 'forecast', 'area' => 'forecast'],
            ['route' => 'larapilot.dashboard.usage', 'active' => ['larapilot.dashboard.usage'], 'label' => 'Usage', 'icon' => 'usage'],
            ['route' => 'larapilot.dashboard.economics', 'active' => ['larapilot.dashboard.economics*'], 'label' => 'Economics', 'icon' => 'economics'],
            ['route' => 'larapilot.dashboard.security', 'active' => ['larapilot.dashboard.security*'], 'label' => 'Security', 'icon' => 'shield'],
            ['route' => 'larapilot.dashboard.sbom', 'active' => ['larapilot.dashboard.sbom*'], 'label' => 'SBOM', 'icon' => 'package'],
            ['route' => 'larapilot.dashboard.errors', 'active' => ['larapilot.dashboard.errors*'], 'label' => 'Errors', 'icon' => 'bug'],
        ],
        'Reference' => [
            ['route' => 'larapilot.api.docs', 'active' => ['larapilot.api.*'], 'label' => 'API', 'icon' => 'api'],
            ['route' => 'larapilot.dashboard.docs', 'active' => ['larapilot.dashboard.docs'], 'label' => 'Docs', 'icon' => 'docs'],
        ],
        'Access' => [
            ['route' => 'larapilot.dashboard.users', 'active' => ['larapilot.dashboard.users*'], 'label' => 'Users', 'icon' => 'users', 'area' => 'users'],
            ['route' => 'larapilot.dashboard.api-token', 'active' => ['larapilot.dashboard.api-token*'], 'label' => 'API token', 'icon' => 'key', 'area' => 'api-token'],
            ['route' => 'larapilot.dashboard.anonymization', 'active' => ['larapilot.dashboard.anonymization*'], 'label' => 'Anonymization', 'icon' => 'mask', 'area' => 'anonymization'],
        ],
    ];

    // The menu of this role: the pages it opens, nothing else.
    foreach ($navigation as $group => $items) {
        $navigation[$group] = array_values(array_filter(
            $items,
            static fn (array $item): bool => ($item['when'] ?? true)
                && Route::has($item['route'])
                && $access->allows($item['area'] ?? $accessPolicy->areaOfRoute($item['route']) ?? '')
        ));
    }

    $navigation = array_filter($navigation, static fn (array $items): bool => $items !== []);

    // Where we are, for the breadcrumb.
    $crumbGroup = null;

    foreach ($navigation as $group => $items) {
        foreach ($items as $item) {
            if (request()->routeIs(...$item['active'])) {
                $crumbGroup = $group;
                $crumbPage = $item;
                break 2;
            }
        }
    }

    if ($crumbGroup === null && request()->routeIs('larapilot.dashboard.account*')) {
        $crumbGroup = 'Access';
    }
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#fafafa" media="(prefers-color-scheme: light)">
    <meta name="theme-color" content="#171717" media="(prefers-color-scheme: dark)">
    <title>@yield('title', 'Larapilot') — Dashboard</title>
    @include('larapilot::shared.favicon')
    @include('larapilot::shared.theme-boot')
    <style>
        @include('larapilot::shared.tokens')

        :root {
            --sidebar-width: 16rem;
            --sidebar-width-icon: 3rem;
            --header-height: 3.5rem;
            --gutter: 16px;
        }

        *, *::before, *::after { box-sizing: border-box; border-color: var(--border); }

        html { -webkit-text-size-adjust: 100%; scroll-padding-top: calc(var(--header-height) + 16px); }

        body {
            margin: 0;
            font-family: var(--font-sans);
            font-size: 0.875rem;
            line-height: 1.5;
            background: var(--background);
            color: var(--foreground);
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
            text-rendering: optimizeLegibility;
            font-feature-settings: "cv11", "ss01";
        }

        h1, h2, h3, h4 { letter-spacing: -0.015em; line-height: 1.25; font-weight: 600; }

        a { color: var(--link); text-decoration: none; }
        a:hover { text-decoration: underline; text-underline-offset: 4px; }

        code, pre, kbd { font-family: var(--font-mono); }

        code {
            font-size: 0.85em;
            padding: 0.15em 0.35em;
            border-radius: var(--radius-sm);
            background: var(--muted);
            color: var(--foreground);
        }

        kbd, .kbd {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 2px;
            min-width: 1.25rem;
            height: 1.25rem;
            padding: 0 0.3rem;
            border-radius: var(--radius-sm);
            background: var(--muted);
            color: var(--muted-foreground);
            font-family: var(--font-sans);
            font-size: 0.75rem;
            font-weight: 500;
            line-height: 1;
            pointer-events: none;
            user-select: none;
        }

        ::selection { background: color-mix(in oklab, var(--primary) 18%, transparent); }

        :focus-visible {
            outline: 2px solid var(--ring);
            outline-offset: 2px;
            border-radius: var(--radius-sm);
        }

        [hidden] { display: none !important; }

        * { scrollbar-width: thin; scrollbar-color: color-mix(in oklab, var(--foreground) 18%, transparent) transparent; }

        .icon { width: 16px; height: 16px; flex: none; display: block; }
        .logo { width: 16px; height: 16px; flex: none; display: block; }

        .sr-only {
            position: absolute;
            width: 1px;
            height: 1px;
            padding: 0;
            margin: -1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
            white-space: nowrap;
            border: 0;
        }

        .skip {
            position: absolute;
            left: 12px;
            top: -60px;
            z-index: 80;
            padding: 8px 12px;
            border-radius: var(--radius-md);
            background: var(--primary);
            color: var(--primary-foreground);
            font-weight: 500;
        }

        .skip:focus { top: 12px; }

        /* ---- shell: sidebar-07, collapsible to icons, inset content ---- */

        .app { min-height: 100vh; min-height: 100dvh; }

        .sidebar {
            position: fixed;
            inset: 0 auto 0 0;
            z-index: 50;
            display: flex;
            flex-direction: column;
            gap: 8px;
            width: min(86vw, 18rem);
            padding: 8px;
            background: var(--sidebar);
            color: var(--sidebar-foreground);
            border-right: 1px solid var(--sidebar-border);
            overflow: hidden;
            transform: translateX(-102%);
            visibility: hidden;
            transition: transform 0.2s ease, visibility 0s linear 0.2s;
        }

        :root[data-nav="open"] .sidebar {
            transform: none;
            visibility: visible;
            transition: transform 0.2s ease;
            box-shadow: var(--shadow-xl);
        }

        .sidebar-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            flex: none;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 8px;
            min-width: 0;
            flex: 1 1 auto;
            height: 3rem;
            padding: 8px;
            border-radius: var(--radius-md);
            color: var(--sidebar-foreground);
            text-decoration: none;
        }

        .brand:hover { background: var(--sidebar-accent); color: var(--sidebar-accent-foreground); text-decoration: none; }

        .brand-mark {
            display: grid;
            place-items: center;
            width: 2rem;
            height: 2rem;
            flex: none;
            border-radius: var(--radius-lg);
            background: var(--primary);
            color: var(--primary-foreground);
        }

        .brand-mark .logo { width: 22px; height: 22px; }

        .brand-text { display: grid; flex: 1; min-width: 0; line-height: 1.2; text-align: left; }
        .brand-name { font-size: 0.875rem; font-weight: 600; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .brand-sub { color: var(--muted-foreground); font-size: 0.75rem; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }

        .scrim {
            position: fixed;
            inset: 0;
            z-index: 40;
            border: 0;
            padding: 0;
            background: var(--overlay);
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.2s ease;
        }

        :root[data-nav="open"] .scrim { opacity: 1; pointer-events: auto; }
        :root[data-nav="open"] body { overflow: hidden; }

        .sidebar-scroll {
            display: flex;
            flex-direction: column;
            flex: 1;
            min-height: 0;
            overflow-x: hidden;
            overflow-y: auto;
            overscroll-behavior: contain;
            margin: 0 -8px;
            padding: 0 8px;
        }

        .nav { display: flex; flex-direction: column; gap: 4px; }
        .nav-group { display: flex; flex-direction: column; gap: 1px; padding: 4px 0; }

        .nav-label {
            display: flex;
            align-items: center;
            height: 2rem;
            padding: 0 8px;
            color: color-mix(in oklab, var(--sidebar-foreground) 70%, transparent);
            font-size: 0.75rem;
            font-weight: 500;
            white-space: nowrap;
            transition: margin 0.2s ease, opacity 0.2s ease;
        }

        .nav a {
            display: flex;
            align-items: center;
            gap: 8px;
            height: 2rem;
            padding: 0 8px;
            border-radius: var(--radius-md);
            color: var(--sidebar-foreground);
            font-size: 0.875rem;
            white-space: nowrap;
            overflow: hidden;
            text-decoration: none;
            transition: width 0.2s ease, padding 0.2s ease, background-color 0.12s ease;
        }

        .nav a:hover { background: var(--sidebar-accent); color: var(--sidebar-accent-foreground); text-decoration: none; }

        .nav a.active {
            background: var(--sidebar-accent);
            color: var(--sidebar-accent-foreground);
            font-weight: 500;
        }

        .nav-ico { display: grid; place-items: center; flex: none; }

        .sidebar-foot { display: flex; flex-direction: column; gap: 4px; flex: none; }

        .sidebar-meta {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 4px 4px 4px 8px;
        }

        .version { color: var(--muted-foreground); font-size: 0.75rem; font-variant-numeric: tabular-nums; }
        a.version:hover { color: var(--sidebar-foreground); }

        .theme-switch {
            display: inline-flex;
            padding: 2px;
            gap: 2px;
            border-radius: var(--radius-md);
            background: var(--muted);
        }

        .theme-switch button {
            display: grid;
            place-items: center;
            width: 1.75rem;
            height: 1.5rem;
            padding: 0;
            border: 0;
            border-radius: var(--radius-sm);
            background: transparent;
            color: var(--muted-foreground);
            cursor: pointer;
        }

        .theme-switch button .icon { width: 14px; height: 14px; }
        .theme-switch button:hover { color: var(--foreground); }

        .theme-switch button[aria-pressed="true"] {
            background: var(--background);
            color: var(--foreground);
            box-shadow: var(--shadow-xs);
        }

        /* NavUser — in the header, top right */
        .who { position: relative; }

        .who > summary { list-style: none; }
        .who > summary::-webkit-details-marker { display: none; }

        .who-link, .who-local {
            display: flex;
            align-items: center;
            gap: 8px;
            min-width: 0;
            height: 2.25rem;
            padding: 2px 6px 2px 2px;
            border-radius: 999px;
            color: var(--foreground);
            text-decoration: none;
        }

        .who-link { cursor: pointer; }
        .who-link:hover, .who[open] > .who-link { background: var(--accent); color: var(--accent-foreground); text-decoration: none; }

        .who-avatar {
            display: grid;
            place-items: center;
            flex: none;
            width: 2rem;
            height: 2rem;
            border-radius: 999px;
            background: var(--primary);
            color: var(--primary-foreground);
            font-size: 0.8125rem;
            font-weight: 600;
        }

        .who-local .who-avatar { background: var(--muted); color: var(--muted-foreground); }
        .who-local .who-avatar .icon { width: 15px; height: 15px; }

        .who-text { display: none; min-width: 0; max-width: 11rem; line-height: 1.2; text-align: left; }
        .who-name, .who-name-local { font-size: 0.8125rem; font-weight: 500; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .who-role { color: var(--muted-foreground); font-size: 0.6875rem; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .who-caret { color: var(--muted-foreground); }
        .who-caret .icon { width: 14px; height: 14px; transform: rotate(90deg); }

        @media (min-width: 900px) {
            .who-text { display: grid; }
        }

        .menu .who-text { display: grid; max-width: none; }

        .menu {
            position: absolute;
            right: 0;
            top: calc(100% + 6px);
            z-index: 60;
            width: 15rem;
            padding: 4px;
            border: 1px solid var(--border);
            border-radius: var(--radius-md);
            background: var(--popover);
            color: var(--popover-foreground);
            box-shadow: var(--shadow-md);
        }

        .menu-label { display: flex; align-items: center; gap: 8px; padding: 6px 8px; font-size: 0.875rem; }
        .menu-sep { height: 1px; margin: 4px -4px; background: var(--border); }
        .menu form { margin: 0; }

        .menu-item {
            display: flex;
            align-items: center;
            gap: 8px;
            width: 100%;
            min-height: 2rem;
            padding: 6px 8px;
            border: 0;
            border-radius: var(--radius-sm);
            background: transparent;
            color: inherit;
            font: inherit;
            font-size: 0.875rem;
            text-align: left;
            text-decoration: none;
            cursor: pointer;
        }

        .menu-item:hover, .menu-item:focus-visible { background: var(--accent); color: var(--accent-foreground); text-decoration: none; outline: none; }
        .menu-item .icon { color: var(--muted-foreground); }
        .menu-item.danger { color: var(--destructive); }
        .menu-item.danger .icon { color: currentColor; }

        /* the inset: header + main */
        .inset { display: flex; flex-direction: column; min-width: 0; min-height: 100vh; min-height: 100dvh; background: var(--background); }

        .topbar {
            position: sticky;
            top: 0;
            z-index: 30;
            display: flex;
            align-items: center;
            gap: 8px;
            height: var(--header-height);
            padding: 0 var(--gutter);
            padding-top: env(safe-area-inset-top);
            border-bottom: 1px solid var(--border);
            background: color-mix(in oklab, var(--background) 85%, transparent);
            -webkit-backdrop-filter: saturate(1.5) blur(10px);
            backdrop-filter: saturate(1.5) blur(10px);
        }

        .topbar-sep { width: 1px; height: 1rem; margin: 0 4px; background: var(--border); flex: none; }

        .crumbs { display: flex; align-items: center; gap: 6px; min-width: 0; margin: 0; padding: 0; list-style: none; color: var(--muted-foreground); font-size: 0.875rem; }
        .crumbs li { white-space: nowrap; }
        .crumbs li:last-child { min-width: 0; overflow: hidden; text-overflow: ellipsis; color: var(--foreground); font-weight: 500; }
        .crumbs .crumb-sep { color: color-mix(in oklab, var(--muted-foreground) 70%, transparent); }
        .crumbs .crumb-group, .crumbs .crumb-sep { display: none; }

        @media (min-width: 640px) {
            .crumbs .crumb-group, .crumbs .crumb-sep { display: inline; }
        }

        .topbar-actions { display: flex; align-items: center; gap: 6px; margin-left: auto; }

        .search-trigger {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            height: 2.25rem;
            padding: 0 6px 0 10px;
            border: 1px solid var(--border);
            border-radius: var(--radius-md);
            background: var(--outline-bg);
            color: var(--muted-foreground);
            font: inherit;
            font-size: 0.875rem;
            box-shadow: var(--shadow-xs);
            cursor: pointer;
        }

        .search-trigger:hover { background: var(--outline-hover); color: var(--accent-foreground); }
        .search-trigger .search-text { display: none; }
        .search-trigger kbd { display: none; }

        @media (min-width: 768px) {
            .search-trigger { width: 15rem; }
            .search-trigger .search-text { display: inline; flex: 1; text-align: left; }
            .search-trigger kbd { display: inline-flex; }
        }

        .main {
            width: 100%;
            max-width: 1280px;
            margin: 0 auto;
            padding: 20px var(--gutter) 48px;
            min-width: 0;
            flex: 1;
        }

        .main.is-wide { max-width: none; }

        @media (min-width: 640px) {
            :root { --gutter: 24px; }
            .main { padding-top: 24px; }
        }

        @media (min-width: 1024px) {
            :root { --gutter: 32px; }

            body { background: var(--sidebar); }

            .scrim, .sidebar .sidebar-close { display: none; }

            .sidebar {
                width: var(--sidebar-width);
                transform: none;
                visibility: visible;
                transition: width 0.2s ease;
                border-right: 0;
                box-shadow: none !important;
            }

            .app { padding-left: var(--sidebar-width); transition: padding 0.2s ease; }

            .inset {
                min-height: calc(100vh - 16px);
                min-height: calc(100dvh - 16px);
                margin: 8px 8px 8px 0;
                border-radius: var(--radius-xl);
                box-shadow: var(--shadow-sm);
                outline: 1px solid color-mix(in oklab, var(--border) 60%, transparent);
            }

            .topbar { border-radius: var(--radius-xl) var(--radius-xl) 0 0; }

            :root[data-sidebar="collapsed"] .app { padding-left: var(--sidebar-width-icon); }
            :root[data-sidebar="collapsed"] .sidebar { width: var(--sidebar-width-icon); }
            :root[data-sidebar="collapsed"] .nav-label { margin-top: -2rem; opacity: 0; pointer-events: none; }
            :root[data-sidebar="collapsed"] .nav a { width: 2rem; padding: 0 8px; }
            :root[data-sidebar="collapsed"] .brand { width: 2rem; height: 2rem; padding: 0; }
            :root[data-sidebar="collapsed"] .brand-text,
            :root[data-sidebar="collapsed"] .sidebar-meta { display: none; }
        }

        /* ---- page scaffolding ---- */

        .page-head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px 20px;
            flex-wrap: wrap;
            margin-bottom: 24px;
        }

        .page-head > :first-child { min-width: 0; flex: 1 1 320px; }

        .page-head h2 {
            margin: 0 0 4px;
            font-size: 1.5rem;
            font-weight: 600;
            letter-spacing: -0.025em;
        }

        .page-actions { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }

        .sub, .hint { color: var(--muted-foreground); }

        .sub {
            margin: 0;
            font-size: 0.875rem;
            line-height: 1.6;
            max-width: 78ch;
        }

        .page-head .sub + .sub { margin-top: 8px; }

        .hint { font-size: 0.8125rem; line-height: 1.5; }

        .sub a, .hint a { text-decoration: underline; text-decoration-color: color-mix(in oklab, currentColor 35%, transparent); text-underline-offset: 3px; }
        .sub a:hover, .hint a:hover { text-decoration-color: currentColor; }

        .eyebrow {
            color: var(--muted-foreground);
            font-size: 0.75rem;
            font-weight: 500;
            letter-spacing: 0;
        }

        .stack { display: flex; flex-direction: column; gap: 16px; }

        /* ---- components: shadcn/ui new-york-v4 in plain CSS ---- */

        /* Card */
        .card {
            background: var(--card);
            color: var(--card-foreground);
            border: 1px solid var(--border);
            border-radius: var(--radius-xl);
            box-shadow: var(--shadow-xs);
        }

        .panel { padding: 16px; }

        @media (min-width: 640px) {
            .panel { padding: 24px; }
        }

        /* Button */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            height: 2.25rem;
            padding: 0 16px;
            border-radius: var(--radius-md);
            border: 1px solid transparent;
            background: var(--primary);
            color: var(--primary-foreground);
            font: inherit;
            font-size: 0.875rem;
            font-weight: 500;
            line-height: 1;
            text-decoration: none;
            white-space: nowrap;
            box-shadow: var(--shadow-xs);
            cursor: pointer;
            transition: background-color 0.12s ease, color 0.12s ease, border-color 0.12s ease, box-shadow 0.12s ease;
        }

        .btn:hover { background: color-mix(in oklab, var(--primary) 90%, transparent); text-decoration: none; }
        .btn:focus-visible { outline: none; border-color: var(--ring); box-shadow: 0 0 0 3px color-mix(in oklab, var(--ring) 50%, transparent); }
        .btn .icon { width: 16px; height: 16px; }

        /* variant="outline" — the dashboard's secondary action */
        .btn.ghost,
        .btn.outline {
            border-color: var(--border);
            background: var(--outline-bg);
            color: var(--foreground);
        }

        .btn.ghost:hover,
        .btn.outline:hover { background: var(--outline-hover); color: var(--accent-foreground); }

        .btn.secondary { background: var(--secondary); color: var(--secondary-foreground); }
        .btn.secondary:hover { background: color-mix(in oklab, var(--secondary) 80%, transparent); }

        .btn.plain { background: transparent; color: var(--foreground); box-shadow: none; }
        .btn.plain:hover { background: var(--ghost-hover); color: var(--accent-foreground); }

        .btn.danger { border-color: transparent; background: var(--destructive); color: #fff; }
        .btn.danger:hover { background: color-mix(in oklab, var(--destructive) 90%, transparent); }
        .btn.danger:focus-visible { box-shadow: 0 0 0 3px color-mix(in oklab, var(--destructive) 25%, transparent); }

        .btn.small { height: 2rem; gap: 6px; padding: 0 12px; font-size: 0.8125rem; border-radius: var(--radius-md); }
        .btn.large { height: 2.5rem; padding: 0 24px; }
        .btn.block { width: 100%; }

        .btn.is-disabled,
        .btn[disabled] {
            opacity: 0.5;
            pointer-events: none;
            box-shadow: none;
        }

        .icon-btn {
            display: inline-grid;
            place-items: center;
            width: 2.25rem;
            height: 2.25rem;
            flex: none;
            padding: 0;
            border: 1px solid var(--border);
            border-radius: var(--radius-md);
            background: var(--outline-bg);
            color: var(--foreground);
            box-shadow: var(--shadow-xs);
            cursor: pointer;
            font: inherit;
        }

        .icon-btn:hover { background: var(--outline-hover); color: var(--accent-foreground); }

        .icon-btn.ghost { border-color: transparent; background: transparent; box-shadow: none; width: 2rem; height: 2rem; }
        .icon-btn.ghost:hover { background: var(--ghost-hover); }

        /* Field, Label, Input, Select, Textarea */
        .field {
            display: grid;
            gap: 8px;
            min-width: 0;
            color: var(--foreground);
            font-size: 0.875rem;
            font-weight: 500;
            line-height: 1.2;
        }

        .control,
        .field input[type="search"],
        .field input[type="text"],
        .field input[type="email"],
        .field input[type="password"],
        .field input[type="number"],
        .field input[type="url"],
        .field input[type="date"],
        .field select,
        .field textarea {
            width: 100%;
            min-width: 0;
            height: 2.25rem;
            padding: 4px 12px;
            border: 1px solid var(--input);
            border-radius: var(--radius-md);
            background: var(--input-bg);
            color: var(--foreground);
            font: inherit;
            font-size: 0.875rem;
            font-weight: 400;
            line-height: 1.5;
            letter-spacing: normal;
            text-transform: none;
            box-shadow: var(--shadow-xs);
            transition: border-color 0.12s ease, box-shadow 0.12s ease;
        }

        textarea.control,
        .field textarea { height: auto; min-height: 4rem; padding: 8px 12px; }

        .control::placeholder,
        .field input::placeholder,
        .field textarea::placeholder { color: var(--muted-foreground); }

        .control:focus,
        .control:focus-visible,
        .field input:focus,
        .field select:focus,
        .field textarea:focus {
            outline: none;
            border-color: var(--ring);
            box-shadow: 0 0 0 3px color-mix(in oklab, var(--ring) 50%, transparent);
        }

        .control[aria-invalid="true"] { border-color: var(--destructive); box-shadow: 0 0 0 3px color-mix(in oklab, var(--destructive) 20%, transparent); }

        input[type="checkbox"], input[type="radio"] { accent-color: var(--primary); }

        /* the native arrow sits flush against a custom border: draw our own chevron instead */
        select:not([multiple]):not([size]) {
            -webkit-appearance: none;
            appearance: none;
            padding-right: 32px;
            background-image: var(--select-chevron);
            background-repeat: no-repeat;
            background-position: right 10px center;
            background-size: 16px 16px;
            text-overflow: ellipsis;
        }

        .toolbar {
            display: flex;
            flex-wrap: wrap;
            align-items: end;
            gap: 12px;
        }

        /* SectionCards (dashboard-01) */
        .metrics {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
            margin-bottom: 24px;
        }

        @media (min-width: 720px) {
            .metrics { grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 16px; }
        }

        .metric {
            padding: 16px;
            min-width: 0;
            background: linear-gradient(to top, color-mix(in oklab, var(--primary) 4%, var(--card)), var(--card));
        }

        @media (min-width: 720px) {
            .metric { padding: 20px 24px; }
        }

        .metric-label {
            color: var(--muted-foreground);
            font-size: 0.875rem;
            font-weight: 400;
        }

        .metric-value {
            margin-top: 6px;
            font-size: 1.5rem;
            font-weight: 600;
            line-height: 1.15;
            letter-spacing: -0.025em;
            font-variant-numeric: tabular-nums;
            overflow-wrap: anywhere;
        }

        @media (min-width: 720px) {
            .metric-value { font-size: 1.75rem; }
        }

        .metric-note { margin-top: 6px; color: var(--muted-foreground); font-size: 0.8125rem; line-height: 1.45; }

        /* Badge, variant="outline" with a status dot (dashboard-01, tasks) */
        .badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            width: fit-content;
            padding: 2px 8px;
            border: 1px solid var(--border);
            border-radius: var(--radius-md);
            font-size: 0.75rem;
            font-weight: 500;
            line-height: 1.35;
            white-space: nowrap;
            color: var(--muted-foreground);
            --tone: var(--status-todo);
        }

        .badge::before {
            content: '';
            width: 7px;
            height: 7px;
            flex: none;
            border-radius: 999px;
            background: var(--tone);
        }

        .badge-todo { --tone: var(--status-todo); }
        .badge-planned { --tone: var(--status-planned); }
        .badge-in-progress { --tone: var(--status-progress); }
        .badge-review { --tone: var(--status-review); }
        .badge-done { --tone: var(--status-done); }

        .priority {
            display: inline-flex;
            align-items: center;
            padding: 1px 6px;
            border-radius: var(--radius-sm);
            font-size: 0.75rem;
            font-weight: 500;
            line-height: 1.4;
            --tone: var(--warn-fill);
            background: color-mix(in oklab, var(--tone) 14%, transparent);
            color: color-mix(in oklab, var(--tone) 60%, var(--foreground));
        }

        .priority-critical, .priority-high { --tone: var(--danger-fill); }
        .priority-medium { --tone: var(--warn-fill); }
        .priority-low { --tone: var(--ok-fill); }

        .points {
            display: inline-flex;
            align-items: center;
            padding: 1px 6px;
            border-radius: var(--radius-sm);
            background: var(--secondary);
            color: var(--secondary-foreground);
            font-size: 0.75rem;
            font-weight: 500;
            line-height: 1.4;
            font-variant-numeric: tabular-nums;
        }

        /* Toggle chips */
        .chips { display: flex; flex-wrap: wrap; gap: 6px; }

        .chip {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            min-height: 1.75rem;
            padding: 2px 10px;
            border-radius: var(--radius-md);
            border: 1px solid var(--border);
            background: var(--outline-bg);
            color: var(--muted-foreground);
            font-size: 0.8125rem;
            line-height: 1.3;
        }

        a.chip:hover { background: var(--outline-hover); color: var(--accent-foreground); text-decoration: none; }

        .chip.current {
            border-color: var(--input);
            background: var(--accent);
            color: var(--accent-foreground);
            font-weight: 500;
        }

        .chip.live {
            border-color: color-mix(in oklab, var(--ok-fill) 40%, var(--border));
            background: color-mix(in oklab, var(--ok-fill) 10%, transparent);
            color: var(--ok);
            font-weight: 500;
        }

        .chip.stale {
            border-color: color-mix(in oklab, var(--warn-fill) 45%, var(--border));
            background: color-mix(in oklab, var(--warn-fill) 12%, transparent);
            color: var(--warn);
            font-weight: 500;
        }

        /* Alert */
        .flash {
            display: flex;
            flex-direction: column;
            gap: 4px;
            margin-bottom: 16px;
            padding: 12px 16px;
            border-radius: var(--radius-lg);
            border: 1px solid var(--border);
            background: var(--card);
            color: var(--card-foreground);
            font-size: 0.875rem;
            --tone: var(--foreground);
        }

        .flash:has(> .flash-icon) {
            display: grid;
            grid-template-columns: 16px minmax(0, 1fr);
            column-gap: 12px;
            align-items: start;
        }

        .flash > .flash-icon { grid-row: span 2; margin-top: 2px; color: var(--tone); }
        .flash--success { --tone: var(--ok); border-color: color-mix(in oklab, var(--ok-fill) 35%, var(--border)); }
        .flash--warn { --tone: var(--warn); color: var(--warn); border-color: color-mix(in oklab, var(--warn-fill) 40%, var(--border)); }
        .flash--error { --tone: var(--destructive); color: var(--destructive); border-color: color-mix(in oklab, var(--destructive) 35%, var(--border)); }
        .flash strong { font-weight: 500; }

        .flash ul {
            margin: 0;
            padding-left: 1.1rem;
            color: var(--muted-foreground);
            font-size: 0.8125rem;
            word-break: break-word;
        }

        /* Table */
        .table-wrap {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        .table { width: 100%; border-collapse: collapse; font-size: 0.875rem; caption-side: bottom; }
        .table th { height: 2.5rem; padding: 0 8px; text-align: left; vertical-align: middle; font-weight: 500; color: var(--foreground); white-space: nowrap; border-bottom: 1px solid var(--border); }
        .table td { padding: 8px; vertical-align: middle; border-bottom: 1px solid var(--border); }
        .table tbody tr:hover { background: color-mix(in oklab, var(--muted) 50%, transparent); }
        .table tbody tr:last-child td { border-bottom: 0; }

        /* Progress */
        .bar-track {
            height: 8px;
            border-radius: 999px;
            background: color-mix(in oklab, var(--primary) 18%, transparent);
            overflow: hidden;
        }

        .bar-fill {
            height: 100%;
            border-radius: inherit;
            background: var(--primary);
        }

        /* Empty */
        .empty {
            padding: 48px 24px;
            text-align: center;
            color: var(--muted-foreground);
            text-wrap: balance;
        }

        .empty p { margin: 0 auto; max-width: 60ch; }

        /* Separator */
        .separator { height: 1px; margin: 16px 0; border: 0; background: var(--border); }

        /* Typography */
        .markdown { font-size: 0.9375rem; line-height: 1.7; overflow-wrap: anywhere; }
        .markdown > :first-child { margin-top: 0; }
        .markdown > :last-child { margin-bottom: 0; }

        .markdown a { text-decoration: underline; text-decoration-color: color-mix(in oklab, currentColor 35%, transparent); text-underline-offset: 3px; }
        .markdown a:hover { text-decoration-color: currentColor; }

        .markdown h1, .markdown h2, .markdown h3, .markdown h4 { scroll-margin-top: calc(var(--header-height) + 16px); }
        .markdown h1 { margin: 0 0 1rem; font-size: 1.75rem; font-weight: 700; letter-spacing: -0.025em; }

        .markdown h2 {
            margin: 2.25rem 0 0.75rem;
            padding-bottom: 0.4rem;
            border-bottom: 1px solid var(--border);
            font-size: 1.3rem;
            letter-spacing: -0.02em;
        }

        .markdown h3 { margin: 1.6rem 0 0.5rem; font-size: 1.08rem; }
        .markdown h4 { margin: 1.3rem 0 0.4rem; font-size: 0.95rem; }
        .markdown p { margin: 0.75rem 0; }
        .markdown ul, .markdown ol { margin: 0.75rem 0; padding-left: 1.4rem; }
        .markdown li { margin: 0.3rem 0; }
        .markdown hr { border: 0; border-top: 1px solid var(--border); margin: 1.8rem 0; }
        .markdown img { max-width: 100%; height: auto; border-radius: var(--radius-md); }

        .markdown blockquote {
            margin: 1rem 0;
            padding: 2px 0 2px 16px;
            border-left: 2px solid var(--border);
            color: var(--muted-foreground);
            font-style: italic;
        }

        .markdown pre {
            margin: 1rem 0;
            padding: 14px 16px;
            border-radius: var(--radius-lg);
            border: 1px solid var(--border);
            background: var(--muted);
            overflow-x: auto;
            font-size: 0.8125rem;
            line-height: 1.6;
        }

        .markdown pre code { padding: 0; background: transparent; font-size: inherit; }

        .markdown table {
            display: block;
            width: 100%;
            margin: 1rem 0;
            border-collapse: collapse;
            overflow-x: auto;
            font-size: 0.875rem;
        }

        .markdown th, .markdown td {
            padding: 8px 12px;
            border: 1px solid var(--border);
            text-align: left;
            vertical-align: top;
        }

        .markdown th { background: var(--muted); font-weight: 600; }

        /* a table scrolls inside its own frame before a word is cut in two */
        .markdown th, .markdown td { overflow-wrap: normal; word-break: normal; }
        .markdown td { min-width: 6.5rem; }
        .markdown :is(th, td) code { white-space: nowrap; }

        .markdown .checklist { list-style: none; padding-left: 0; }
        .markdown .checklist label { display: flex; align-items: flex-start; gap: 8px; }
        .markdown .checklist input { margin-top: 0.35em; }

        /* task lists: the box stands in for the bullet */
        .markdown ul:has(> li > input[type="checkbox"]) { list-style: none; padding-left: 0.15rem; }
        .markdown li > input[type="checkbox"] { margin: 0 8px 0 0; vertical-align: -1px; }

        .footer-note {
            margin: 40px 0 0;
            text-align: center;
            color: var(--muted-foreground);
            font-size: 0.75rem;
        }

        /* ---- Command (⌘K) ---- */

        .cmdk {
            position: fixed;
            inset: 0;
            z-index: 90;
            display: grid;
            justify-items: center;
            align-items: start;
            padding: 12vh 16px 16px;
        }

        .cmdk-scrim { position: fixed; inset: 0; border: 0; padding: 0; background: var(--overlay); cursor: default; }

        .cmdk-panel {
            position: relative;
            display: flex;
            flex-direction: column;
            width: min(100%, 32rem);
            max-height: min(28rem, 76vh);
            overflow: hidden;
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            background: var(--popover);
            color: var(--popover-foreground);
            box-shadow: var(--shadow-xl);
            animation: cmdk-in 0.14s ease-out;
        }

        @keyframes cmdk-in { from { opacity: 0; transform: translateY(-4px) scale(0.98); } }

        .cmdk-input { display: flex; align-items: center; gap: 8px; height: 3rem; padding: 0 12px; border-bottom: 1px solid var(--border); }
        .cmdk-input .icon { color: var(--muted-foreground); }

        .cmdk-input input {
            flex: 1;
            min-width: 0;
            height: 100%;
            border: 0;
            background: transparent;
            color: inherit;
            font: inherit;
            font-size: 0.875rem;
            outline: none;
        }

        .cmdk-input input::placeholder { color: var(--muted-foreground); }

        .cmdk-list { flex: 1; overflow-y: auto; padding: 4px; overscroll-behavior: contain; }
        .cmdk-heading { padding: 8px 8px 4px; color: var(--muted-foreground); font-size: 0.75rem; font-weight: 500; }

        .cmdk-item {
            display: flex;
            align-items: center;
            gap: 8px;
            width: 100%;
            min-height: 2.25rem;
            padding: 6px 8px;
            border: 0;
            border-radius: var(--radius-sm);
            background: transparent;
            color: inherit;
            font: inherit;
            font-size: 0.875rem;
            text-align: left;
            text-decoration: none;
            cursor: pointer;
        }

        .cmdk-item .icon { color: var(--muted-foreground); }
        .cmdk-item:hover { text-decoration: none; }
        .cmdk-item[aria-selected="true"] { background: var(--accent); color: var(--accent-foreground); }
        .cmdk-item[aria-selected="true"] .icon { color: var(--accent-foreground); }
        .cmdk-hint { margin-left: auto; color: var(--muted-foreground); font-size: 0.75rem; }
        .cmdk-empty { padding: 24px 8px; text-align: center; color: var(--muted-foreground); font-size: 0.875rem; }

        .cmdk-foot {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 8px 12px;
            border-top: 1px solid var(--border);
            color: var(--muted-foreground);
            font-size: 0.75rem;
        }

        .cmdk-foot span { display: inline-flex; align-items: center; gap: 4px; }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation-duration: 0.01ms !important;
                transition-duration: 0.01ms !important;
                scroll-behavior: auto !important;
            }
        }

        @media print {
            body { background: #fff; }
            .sidebar, .scrim, .topbar, .footer-note, .cmdk { display: none !important; }
            .app { padding-left: 0 !important; }
            .inset { margin: 0 !important; box-shadow: none !important; outline: 0 !important; }
            .card { box-shadow: none; }
        }
    </style>
    <noscript>
        <style>
            /* Without scripts the drawer cannot open: lay the menu out in the page. */
            .sidebar-toggle, .search-trigger, [data-theme-toggle] { display: none !important; }
            .sidebar { position: static; width: auto; transform: none; visibility: visible; border-right: 0; border-bottom: 1px solid var(--border); }
            .theme-switch { display: none; }
            @media (min-width: 1024px) {
                .sidebar { position: fixed; width: var(--sidebar-width); border-bottom: 0; }
            }
        </style>
    </noscript>
    @stack('styles')
</head>
<body>
    <a class="skip" href="#main">Skip to content</a>

    <div class="app">
        <button type="button" class="scrim" data-nav-close tabindex="-1" aria-label="Close menu"></button>

        <aside class="sidebar" id="sidebar" aria-label="Larapilot">
            <div class="sidebar-head">
                <a class="brand" href="{{ route('larapilot.dashboard.index') }}" title="Larapilot">
                    <span class="brand-mark" aria-hidden="true">@include('larapilot::shared.logo')</span>
                    <span class="brand-text">
                        <span class="brand-name">Larapilot</span>
                        <span class="brand-sub">Dashboard</span>
                    </span>
                </a>
                <button type="button" class="icon-btn ghost sidebar-close" data-nav-close aria-label="Close menu">
                    @include('larapilot::dashboard.partials.icon', ['name' => 'close'])
                </button>
            </div>

            <div class="sidebar-scroll">
                <nav class="nav" aria-label="Dashboard">
                    @foreach ($navigation as $group => $items)
                        <div class="nav-group">
                            <div class="nav-label">{{ $group }}</div>
                            @foreach ($items as $item)
                                @php $isActive = request()->routeIs(...$item['active']); @endphp
                                <a href="{{ route($item['route']) }}" title="{{ $item['label'] }}" @class(['active' => $isActive]) @if ($isActive) aria-current="page" @endif><span class="nav-ico">@include('larapilot::dashboard.partials.icon', ['name' => $item['icon']])</span>{{ $item['label'] }}</a>
                            @endforeach
                        </div>
                    @endforeach
                </nav>
            </div>

            <div class="sidebar-foot">
                <div class="sidebar-meta">
                    <a class="version" href="https://larapilot.web.ap.it" target="_blank" rel="noopener noreferrer" title="Larapilot — site and documentation">v{{ \Larapilot\LarapilotServiceProvider::VERSION }}</a>
                    <div class="theme-switch" role="group" aria-label="Theme">
                        <button type="button" data-theme-set="auto" aria-pressed="true" title="Match the system" aria-label="Match the system">
                            @include('larapilot::dashboard.partials.icon', ['name' => 'auto'])
                        </button>
                        <button type="button" data-theme-set="light" aria-pressed="false" title="Light" aria-label="Light theme">
                            @include('larapilot::dashboard.partials.icon', ['name' => 'sun'])
                        </button>
                        <button type="button" data-theme-set="dark" aria-pressed="false" title="Dark" aria-label="Dark theme">
                            @include('larapilot::dashboard.partials.icon', ['name' => 'moon'])
                        </button>
                    </div>
                </div>

            </div>
        </aside>

        <div class="inset">
            <header class="topbar">
                <button type="button" class="icon-btn ghost sidebar-toggle" data-sidebar-toggle aria-label="Toggle the sidebar" aria-controls="sidebar" aria-expanded="false" title="Toggle the sidebar (Ctrl/⌘ B)">
                    @include('larapilot::dashboard.partials.icon', ['name' => 'panel-left'])
                </button>
                <span class="topbar-sep" aria-hidden="true"></span>
                <nav aria-label="Breadcrumb" style="min-width: 0">
                    <ol class="crumbs">
                        @if ($crumbGroup !== null)
                            <li class="crumb-group">{{ $crumbGroup }}</li>
                            <li class="crumb-sep" aria-hidden="true">/</li>
                        @endif
                        <li aria-current="page">@yield('title', 'Larapilot')</li>
                    </ol>
                </nav>
                <div class="topbar-actions">
                    <button type="button" class="search-trigger" data-cmdk-open aria-haspopup="dialog" aria-controls="cmdk">
                        @include('larapilot::dashboard.partials.icon', ['name' => 'search'])
                        <span class="search-text">Go to a page…</span>
                        <kbd data-cmdk-kbd>Ctrl K</kbd>
                        <span class="sr-only">Search pages</span>
                    </button>
                    <button type="button" class="icon-btn ghost" data-theme-toggle aria-label="Switch between light and dark" title="Switch between light and dark">
                        <span data-theme-icon="light">@include('larapilot::dashboard.partials.icon', ['name' => 'moon'])</span>
                        <span data-theme-icon="dark" hidden>@include('larapilot::dashboard.partials.icon', ['name' => 'sun'])</span>
                    </button>
                    @if ($actor !== null && ! $actor['implicit'] && Route::has('larapilot.dashboard.account'))
                        <span class="topbar-sep" aria-hidden="true"></span>
                        <details class="who" data-menu>
                            <summary class="who-link" title="{{ $actor['name'] }} — your account and sign out">
                                <span class="who-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr((string) $actor['name'], 0, 1)) }}</span>
                                <span class="who-text">
                                    <span class="who-name">{{ $actor['name'] }}</span>
                                    <span class="who-role">{{ \Larapilot\Services\Auth\AccessPolicy::roleLabel($actor['role']) }}{{ $actor['totp'] ? ' · 2FA' : '' }}{{ ($actor['passkey'] ?? false) ? ' · Passkey' : '' }}</span>
                                </span>
                                <span class="who-caret">@include('larapilot::dashboard.partials.icon', ['name' => 'chevron'])</span>
                            </summary>
                            <div class="menu" role="menu">
                                <div class="menu-label">
                                    <span class="who-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr((string) $actor['name'], 0, 1)) }}</span>
                                    <span class="who-text">
                                        <span class="who-name">{{ $actor['name'] }}</span>
                                        <span class="who-role">{{ \Larapilot\Services\Auth\AccessPolicy::roleLabel($actor['role']) }} · {{ $actor['passkey'] ?? false ? 'signed in with a passkey' : 'signed in with the password' }}</span>
                                    </span>
                                </div>
                                <div class="menu-sep"></div>
                                <a class="menu-item" role="menuitem" href="{{ route('larapilot.dashboard.account') }}">@include('larapilot::dashboard.partials.icon', ['name' => 'user'])Account</a>
                                @if (Route::has('larapilot.dashboard.account.passkeys'))
                                    <a class="menu-item" role="menuitem" href="{{ route('larapilot.dashboard.account') }}#passkeys">@include('larapilot::dashboard.partials.icon', ['name' => 'passkey'])Passkeys</a>
                                @endif
                                <div class="menu-sep"></div>
                                <form method="post" action="{{ route('larapilot.auth.logout') }}">
                                    @csrf
                                    <button type="submit" class="menu-item danger" role="menuitem" title="Sign out">@include('larapilot::dashboard.partials.icon', ['name' => 'logout'])Sign out</button>
                                </form>
                            </div>
                        </details>
                    @elseif ($actor !== null && $actor['implicit'])
                        <span class="topbar-sep" aria-hidden="true"></span>
                        <span class="who-local" title="APP_ENV={{ app()->environment() }}: no sign-in here, whoever reaches the dashboard acts as an admin">
                            <span class="who-avatar" aria-hidden="true">@include('larapilot::dashboard.partials.icon', ['name' => 'user'])</span>
                            <span class="who-text"><span class="who-name-local">Local admin</span><span class="who-role">Open on this machine</span></span>
                        </span>
                    @endif
                </div>
            </header>

            <main class="main @yield('main-class')" id="main">
                @foreach (['larapilot_success' => 'success', 'larapilot_error' => 'error'] as $flashKey => $flashTone)
                    @if (session($flashKey))
                        <div class="flash flash--{{ $flashTone }}" role="{{ $flashTone === 'error' ? 'alert' : 'status' }}">
                            <span class="flash-icon">@include('larapilot::dashboard.partials.icon', ['name' => $flashTone === 'error' ? 'circle-alert' : 'circle-check'])</span>
                            <strong>{{ session($flashKey) }}</strong>
                            @if (is_array(session('larapilot_details')) && session('larapilot_details') !== [])
                                <ul>
                                    @foreach (session('larapilot_details') as $flashDetail)
                                        <li>{{ $flashDetail }}</li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    @endif
                @endforeach

                @yield('content')

                <p class="footer-note">A view of <code>.larapilot/</code>. Open on a developer's machine; behind a sign-in everywhere else; hidden in production unless <code>LARAPILOT_FORCE_IN_PROD</code> says otherwise.</p>
            </main>
        </div>
    </div>

    {{-- Command (⌘K): every page this role opens, and the theme. --}}
    <div class="cmdk" id="cmdk" role="dialog" aria-modal="true" aria-label="Go to a page" hidden>
        <button type="button" class="cmdk-scrim" data-cmdk-close tabindex="-1" aria-label="Close"></button>
        <div class="cmdk-panel">
            <div class="cmdk-input">
                @include('larapilot::dashboard.partials.icon', ['name' => 'search'])
                <input type="text" id="cmdk-query" placeholder="Type a page or a command…" autocomplete="off" spellcheck="false" role="combobox" aria-expanded="true" aria-controls="cmdk-list" aria-autocomplete="list">
            </div>
            <div class="cmdk-list" id="cmdk-list" role="listbox" aria-label="Pages">
                @foreach ($navigation as $group => $items)
                    <div class="cmdk-group" role="group" aria-label="{{ $group }}">
                        <div class="cmdk-heading" aria-hidden="true">{{ $group }}</div>
                        @foreach ($items as $item)
                            <a class="cmdk-item" role="option" href="{{ route($item['route']) }}" data-cmdk-text="{{ mb_strtolower($item['label'].' '.$group) }}">@include('larapilot::dashboard.partials.icon', ['name' => $item['icon']])<span>{{ $item['label'] }}</span></a>
                        @endforeach
                    </div>
                @endforeach
                <div class="cmdk-group" role="group" aria-label="Preferences">
                    <div class="cmdk-heading" aria-hidden="true">Preferences</div>
                    <button type="button" class="cmdk-item" role="option" data-cmdk-theme="light" data-cmdk-text="light theme appearance">@include('larapilot::dashboard.partials.icon', ['name' => 'sun'])<span>Light theme</span></button>
                    <button type="button" class="cmdk-item" role="option" data-cmdk-theme="dark" data-cmdk-text="dark theme appearance">@include('larapilot::dashboard.partials.icon', ['name' => 'moon'])<span>Dark theme</span></button>
                    <button type="button" class="cmdk-item" role="option" data-cmdk-theme="auto" data-cmdk-text="system theme appearance auto">@include('larapilot::dashboard.partials.icon', ['name' => 'auto'])<span>Match the system</span></button>
                    <button type="button" class="cmdk-item" role="option" data-cmdk-sidebar data-cmdk-text="toggle sidebar collapse expand">@include('larapilot::dashboard.partials.icon', ['name' => 'panel-left'])<span>Toggle the sidebar</span><span class="cmdk-hint">Ctrl/⌘ B</span></button>
                </div>
            </div>
            <div class="cmdk-empty" hidden>No page matches.</div>
            <div class="cmdk-foot" aria-hidden="true">
                <span><kbd>↑</kbd><kbd>↓</kbd> to move</span>
                <span><kbd>↵</kbd> to open</span>
                <span><kbd>esc</kbd> to close</span>
            </div>
        </div>
    </div>

    <script>
        (function () {
            var root = document.documentElement;
            var THEME = 'larapilot-theme';
            var SIDEBAR = 'larapilot-sidebar';
            var dark = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;
            var desktop = window.matchMedia ? window.matchMedia('(min-width: 1024px)') : null;
            var isMac = /Mac|iPhone|iPad/.test(navigator.platform || navigator.userAgent || '');

            function store(key, value) {
                try {
                    if (value === null) {
                        localStorage.removeItem(key);
                    } else {
                        localStorage.setItem(key, value);
                    }
                } catch (error) {}
            }

            // ---- theme ----

            function saved() {
                try {
                    var value = localStorage.getItem(THEME);

                    return value === 'light' || value === 'dark' ? value : 'auto';
                } catch (error) {
                    return 'auto';
                }
            }

            function shown(mode) {
                return mode === 'auto' ? (dark && dark.matches ? 'dark' : 'light') : mode;
            }

            function paint(mode) {
                document.querySelectorAll('[data-theme-set]').forEach(function (button) {
                    button.setAttribute('aria-pressed', button.getAttribute('data-theme-set') === mode ? 'true' : 'false');
                });

                document.querySelectorAll('[data-theme-icon]').forEach(function (icon) {
                    icon.hidden = icon.getAttribute('data-theme-icon') !== shown(mode);
                });
            }

            function apply(mode) {
                if (mode === 'auto') {
                    root.removeAttribute('data-theme');
                } else {
                    root.setAttribute('data-theme', mode);
                }

                store(THEME, mode === 'auto' ? null : mode);
                paint(mode);
            }

            document.querySelectorAll('[data-theme-set]').forEach(function (button) {
                button.addEventListener('click', function () {
                    apply(button.getAttribute('data-theme-set'));
                });
            });

            document.querySelectorAll('[data-theme-toggle]').forEach(function (button) {
                button.addEventListener('click', function () {
                    apply(shown(saved()) === 'dark' ? 'light' : 'dark');
                });
            });

            if (dark && dark.addEventListener) {
                dark.addEventListener('change', function () {
                    paint(saved());
                });
            }

            paint(saved());

            // ---- sidebar: a sheet on a phone, collapsible to icons on a desk ----

            var toggle = document.querySelector('[data-sidebar-toggle]');
            var sidebar = document.getElementById('sidebar');

            function setNav(open) {
                if (open) {
                    root.setAttribute('data-nav', 'open');
                } else {
                    root.removeAttribute('data-nav');
                }

                if (toggle) {
                    toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
                }

                if (open && sidebar) {
                    var first = sidebar.querySelector('.nav a.active') || sidebar.querySelector('.nav a');

                    if (first) {
                        first.focus({ preventScroll: true });
                    }
                } else if (toggle && toggle.offsetParent !== null) {
                    toggle.focus({ preventScroll: true });
                }
            }

            function setCollapsed(collapsed) {
                if (collapsed) {
                    root.setAttribute('data-sidebar', 'collapsed');
                } else {
                    root.removeAttribute('data-sidebar');
                }

                store(SIDEBAR, collapsed ? 'collapsed' : null);

                if (toggle) {
                    toggle.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
                }
            }

            function toggleSidebar() {
                if (desktop && desktop.matches) {
                    setCollapsed(root.getAttribute('data-sidebar') !== 'collapsed');
                } else {
                    setNav(root.getAttribute('data-nav') !== 'open');
                }
            }

            if (toggle) {
                toggle.addEventListener('click', toggleSidebar);

                if (desktop && desktop.matches) {
                    toggle.setAttribute('aria-expanded', root.getAttribute('data-sidebar') === 'collapsed' ? 'false' : 'true');
                }
            }

            document.querySelectorAll('[data-nav-close]').forEach(function (button) {
                button.addEventListener('click', function () {
                    setNav(false);
                });
            });

            // ---- the user menu closes on a click outside, or Escape ----

            var menus = document.querySelectorAll('details[data-menu]');

            document.addEventListener('click', function (event) {
                menus.forEach(function (menu) {
                    if (menu.open && !menu.contains(event.target)) {
                        menu.open = false;
                    }
                });
            });

            // ---- command (⌘K) ----

            var cmdk = document.getElementById('cmdk');
            var query = document.getElementById('cmdk-query');
            var items = cmdk ? Array.prototype.slice.call(cmdk.querySelectorAll('.cmdk-item')) : [];
            var groups = cmdk ? Array.prototype.slice.call(cmdk.querySelectorAll('.cmdk-group')) : [];
            var empty = cmdk ? cmdk.querySelector('.cmdk-empty') : null;
            var opener = null;

            document.querySelectorAll('[data-cmdk-kbd]').forEach(function (kbd) {
                kbd.textContent = isMac ? '⌘K' : 'Ctrl K';
            });

            function visible() {
                return items.filter(function (item) { return !item.hidden; });
            }

            function select(item) {
                items.forEach(function (other) {
                    other.setAttribute('aria-selected', other === item ? 'true' : 'false');
                });

                if (item) {
                    item.scrollIntoView({ block: 'nearest' });
                    query.setAttribute('aria-activedescendant', item.id);
                }
            }

            function filter() {
                var words = query.value.toLowerCase().trim().split(/\s+/).filter(Boolean);

                items.forEach(function (item) {
                    var text = item.getAttribute('data-cmdk-text') || '';

                    item.hidden = !words.every(function (word) { return text.indexOf(word) !== -1; });
                });

                groups.forEach(function (group) {
                    group.hidden = !group.querySelector('.cmdk-item:not([hidden])');
                });

                var shownItems = visible();
                empty.hidden = shownItems.length > 0;
                select(shownItems[0] || null);
            }

            function openCmdk() {
                if (!cmdk) {
                    return;
                }

                opener = document.activeElement;
                cmdk.hidden = false;
                query.value = '';
                filter();
                query.focus();
                document.body.style.overflow = 'hidden';
            }

            function closeCmdk() {
                if (!cmdk || cmdk.hidden) {
                    return;
                }

                cmdk.hidden = true;
                document.body.style.overflow = '';

                if (opener && opener.focus) {
                    opener.focus({ preventScroll: true });
                }
            }

            function run(item) {
                if (!item) {
                    return;
                }

                if (item.hasAttribute('data-cmdk-theme')) {
                    apply(item.getAttribute('data-cmdk-theme'));
                    closeCmdk();
                } else if (item.hasAttribute('data-cmdk-sidebar')) {
                    closeCmdk();
                    toggleSidebar();
                } else if (item.href) {
                    window.location.href = item.href;
                }
            }

            items.forEach(function (item, index) {
                item.id = 'cmdk-item-' + index;
                item.addEventListener('mousemove', function () {
                    if (item.getAttribute('aria-selected') !== 'true') {
                        select(item);
                    }
                });
                item.addEventListener('click', function (event) {
                    if (!item.href) {
                        event.preventDefault();
                        run(item);
                    }
                });
            });

            if (query) {
                query.addEventListener('input', filter);
                query.addEventListener('keydown', function (event) {
                    var shownItems = visible();
                    var current = shownItems.indexOf(cmdk.querySelector('.cmdk-item[aria-selected="true"]'));

                    if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                        event.preventDefault();

                        if (shownItems.length) {
                            var step = event.key === 'ArrowDown' ? 1 : -1;
                            select(shownItems[(current + step + shownItems.length) % shownItems.length]);
                        }
                    } else if (event.key === 'Enter') {
                        event.preventDefault();
                        run(shownItems[current] || shownItems[0]);
                    } else if (event.key === 'Tab') {
                        event.preventDefault();
                    }
                });
            }

            document.querySelectorAll('[data-cmdk-open]').forEach(function (button) {
                button.addEventListener('click', openCmdk);
            });

            document.querySelectorAll('[data-cmdk-close]').forEach(function (button) {
                button.addEventListener('click', closeCmdk);
            });

            // ---- keys ----

            document.addEventListener('keydown', function (event) {
                var key = (event.key || '').toLowerCase();

                if ((event.metaKey || event.ctrlKey) && !event.altKey && key === 'k') {
                    event.preventDefault();

                    if (cmdk && cmdk.hidden) {
                        openCmdk();
                    } else {
                        closeCmdk();
                    }

                    return;
                }

                if ((event.metaKey || event.ctrlKey) && !event.altKey && key === 'b') {
                    event.preventDefault();
                    toggleSidebar();

                    return;
                }

                if (event.key === 'Escape') {
                    if (cmdk && !cmdk.hidden) {
                        closeCmdk();
                    } else if (root.getAttribute('data-nav') === 'open') {
                        setNav(false);
                    } else {
                        menus.forEach(function (menu) { menu.open = false; });
                    }
                }
            });
        })();
    </script>
    @include('larapilot::shared.mermaid')
    @stack('scripts')
</body>
</html>
