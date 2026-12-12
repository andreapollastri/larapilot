<?php

/**
 * Builds larapilot.web.ap.it into docs/ (what Netlify publishes): the pages of pages/*.php in the
 * layout, the search index, the sitemap, robots.txt, llms.txt and llms-full.txt, the web manifest,
 * the map of the old one-page anchors, and the assets with a version in their address.
 *
 *   php tools/docs-site/build.php
 *
 * No dependency: PHP 8.1 and this folder. The diagrams (diagrams.mjs), the images (media.mjs), and the
 * social cards (og.mjs) are made by the Node scripts beside it, and only when they change.
 */

declare(strict_types=1);

const SITE = 'https://larapilot.web.ap.it';
const REPO = 'https://github.com/andreapollastri/larapilot';
const PACKAGIST = 'https://packagist.org/packages/andreapollastri/larapilot';

$src = __DIR__;
$out = dirname(__DIR__, 2).'/docs';
$version = (static function (): string {
    preg_match("/const VERSION = '([^']+)'/", (string) file_get_contents(dirname(__DIR__, 2).'/src/LarapilotServiceProvider.php'), $m);

    return $m[1] ?? '0.0.0';
})();
define('VERSION', $version);

require $src.'/helpers.php';

// ------------------------------------------------------------------ assets

$assets = [];
@mkdir($out.'/assets/fonts', 0755, true);
foreach (['site.css', 'site.js', 'legacy.js'] as $file) {
    $body = (string) file_get_contents($src.'/assets/'.$file);
    file_put_contents($out.'/assets/'.$file, $body);
    $assets[$file] = '/assets/'.$file.'?v='.substr(sha1($body), 0, 10);
}
foreach (glob($src.'/assets/fonts/*') ?: [] as $font) {
    copy($font, $out.'/assets/fonts/'.basename($font));
}
$GLOBALS['assets'] = $assets;

// ------------------------------------------------------------------ pages

$pages = [];
foreach (glob($src.'/pages/*.php') ?: [] as $file) {
    $page = require $file;
    $page['file'] = 'tools/docs-site/pages/'.basename($file);
    $pages[$page['path']] = $page;
}

$GLOBALS['docsNav'] = docs_nav($pages);
$GLOBALS['pages'] = $pages;
$search = [];
$full = [];

foreach ($pages as $path => $page) {
    $GLOBALS['page'] = $page;
    ob_start();
    ($page['body'])();
    $content = (string) ob_get_clean();
    $content = videos_for($path).$content;
    [$content, $toc] = anchor_headings($content, ($page['layout'] ?? 'docs') === 'docs');
    $page['toc'] = $toc;
    $GLOBALS['page'] = $page;

    ob_start();
    require $src.'/partials/layout.php';
    $html = (string) ob_get_clean();
    // Blank lines out, except inside <pre>, where they are content.
    $html = implode('', array_map(
        static fn (string $part): string => str_starts_with($part, '<pre') ? $part : (preg_replace("/\n\s*\n+/", "\n", $part) ?? $part),
        preg_split('/(<pre\b.*?<\/pre>)/s', $html, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$html]
    ));

    $target = $path === '/404.html' ? $out.'/404.html' : $out.rtrim($path, '/').'/index.html';
    @mkdir(dirname($target), 0755, true);
    file_put_contents($target, $html);

    if (($page['index'] ?? true) === true) {
        foreach (sections($content, $page) as $entry) {
            $search[] = $entry;
        }
        $full[] = '# '.($page['title'])."\n\nURL: ".SITE.$path."\n\n".($page['description'] ?? '')."\n\n".text_of($content, true);
    }
    echo str_pad($path, 34).' '.number_format(strlen($html) / 1024, 1)." KB\n";
}

file_put_contents($out.'/search.json', json_encode($search, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

// ------------------------------------------------------------------ sitemap, robots, llms, manifest

$today = date('Y-m-d');
$urls = '';
foreach ($pages as $path => $page) {
    if (($page['index'] ?? true) !== true) {
        continue;
    }
    $priority = $path === '/' ? '1.0' : (str_starts_with($path, '/docs/') && substr_count($path, '/') === 3 ? '0.8' : '0.9');
    $urls .= "  <url><loc>".SITE.$path."</loc><lastmod>{$today}</lastmod><priority>{$priority}</priority></url>\n";
}
file_put_contents($out.'/sitemap.xml', "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n{$urls}</urlset>\n");
file_put_contents($out.'/robots.txt', "User-agent: *\nAllow: /\n\nSitemap: ".SITE."/sitemap.xml\n");

$llms = "# Larapilot\n\n> Larapilot is an open-source Laravel package (andreapollastri/larapilot, MIT) for spec-driven development with AI agents through Laravel Boost: an idea becomes a PRD, stories with wireframes, diagrams and numbered EARS acceptance criteria, a technical plan per story, code an agent writes task by task, tests that prove every criterion, and a release — every artifact a file in `.larapilot/`, with a dashboard the app serves at `/larapilot`. Version ".VERSION.".\n\n"
    ."Every Artisan command answers one JSON envelope (`{\"schema\":\"larapilot/v1\",\"kind\":…,\"data\":…}`); `php artisan larapilot:context {skill}` gives an agent the files a skill needs; the `larapilot` MCP server (stdio: `php artisan mcp:start larapilot`; HTTP: `POST /larapilot/mcp`) reads the backlog, a spec, the search, and diagnostics. The whole documentation as one text file: ".SITE."/llms-full.txt\n";
foreach (nav_sections() as $section => $paths) {
    $llms .= "\n## {$section}\n\n";
    foreach ($paths as $p) {
        if (isset($pages[$p])) {
            $llms .= '- ['.$pages[$p]['title'].']('.SITE.$p.'): '.($pages[$p]['description'] ?? '')."\n";
        }
    }
}
$llms .= "\n## Elsewhere\n\n- [Source and README](".REPO."): the package on GitHub\n- [Changelog](".REPO."/blob/main/CHANGELOG.md)\n- [Packagist](".PACKAGIST.")\n- [Studio](https://studio.web.ap.it/): Larapilot on a server for the whole team\n";
file_put_contents($out.'/llms.txt', $llms);
// The README shows the screenshots and diagrams of the site: give each the fingerprint of the file it shows,
// so GitHub's image proxy and the browsers fetch a picture again when it changes.
$readme = dirname(__DIR__, 2).'/README.md';
file_put_contents($readme, preg_replace_callback(
    '~'.preg_quote(SITE, '~').'(/(?:img|video)/[A-Za-z0-9._/-]+\.(?:webp|png|jpg|mp4))(?:\?v=[0-9a-f]+)?~',
    fn (array $m): string => SITE.media($m[1]),
    (string) file_get_contents($readme),
));

file_put_contents($out.'/llms-full.txt', preg_replace('/[ \t]+$/m', '', "# Larapilot ".VERSION." — the documentation\n\nSource: ".SITE."/\n\n".implode("\n\n---\n\n", $full)."\n"));

file_put_contents($out.'/site.webmanifest', json_encode([
    'name' => 'Larapilot',
    'short_name' => 'Larapilot',
    'description' => 'Spec-driven AI development for Laravel.',
    'start_url' => '/',
    'display' => 'standalone',
    'background_color' => '#fafaf7',
    'theme_color' => '#0a0a0a',
    'icons' => [
        ['src' => '/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png'],
        ['src' => '/icon-512.png', 'sizes' => '512x512', 'type' => 'image/png'],
        ['src' => '/icon-maskable.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
    ],
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n");

// The social cards og.mjs draws: one per page.
$cards = [];
foreach ($pages as $path => $page) {
    $cards[] = ['slug' => og_slug($path), 'title' => $page['og']['title'] ?? $page['title'], 'kicker' => $page['og']['kicker'] ?? ($page['section'] ?? 'Larapilot'), 'path' => $path];
}
@mkdir($out.'/og', 0755, true);
file_put_contents($src.'/og-cards.json', json_encode($cards, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n");

echo "\n".count($pages)." pages, ".count($search)." search entries → docs/\n";
