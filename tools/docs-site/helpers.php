<?php

declare(strict_types=1);

/** The order of the docs, by section: the sidebar, the pager, llms.txt. */
function nav_sections(): array
{
    return [
        'Start' => ['/docs/', '/docs/getting-started/', '/docs/how-it-works/', '/docs/use-cases/'],
        'Build' => ['/docs/stories/', '/docs/skills/', '/docs/releases/', '/docs/customize/'],
        'See' => ['/docs/dashboard/', '/docs/agent/', '/docs/access/', '/docs/economics/'],
        'Connect' => ['/docs/mcp-cli-api/', '/docs/integrations/', '/docs/security/'],
        'Reference' => ['/docs/configuration/', '/docs/upgrading/', '/docs/whats-new/'],
    ];
}

function docs_nav(array $pages): array
{
    $nav = [];
    foreach (nav_sections() as $section => $paths) {
        foreach ($paths as $path) {
            if (isset($pages[$path])) {
                $nav[$section][] = ['path' => $path, 'label' => $pages[$path]['nav'] ?? $pages[$path]['title']];
            }
        }
    }

    return $nav;
}

function flat_nav(): array
{
    $flat = [];
    foreach ($GLOBALS['docsNav'] as $section => $items) {
        foreach ($items as $item) {
            $flat[] = $item + ['section' => $section];
        }
    }

    return $flat;
}

function e(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function asset(string $file): string
{
    return $GLOBALS['assets'][$file] ?? '/assets/'.$file;
}

function slugify(string $text): string
{
    $text = strtolower(trim(strip_tags(html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8'))));
    $text = (string) preg_replace('/[^a-z0-9]+/', '-', $text);

    return trim($text, '-') ?: 'section';
}

function og_slug(string $path): string
{
    return $path === '/' ? 'home' : (trim(str_replace(['/docs/', '/'], ['', '-'], $path), '-') ?: 'docs');
}

/** Inline icons, 24px grid, stroke — the lucide shapes the dashboard uses. */
function icon(string $name, string $class = ''): string
{
    $p = [
        'arrow' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'github' => '<path d="M15 22v-4a4.8 4.8 0 0 0-1-3.5c3 0 6-2 6-5.5.08-1.25-.27-2.48-1-3.5.28-1.15.28-2.35 0-3.5 0 0-1 0-3 1.5-2.64-.5-5.36-.5-8 0C6 2 5 2 5 2c-.3 1.15-.3 2.35 0 3.5A5.403 5.403 0 0 0 4 9c0 3.5 3 5.5 6 5.5-.39.49-.68 1.05-.85 1.65-.17.6-.22 1.23-.15 1.85v4"/><path d="M9 18c-4.51 2-5-2-7-2"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/>',
        'sun' => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>',
        'moon' => '<path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/>',
        'menu' => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        'copy' => '<rect width="13" height="13" x="9" y="9" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>',
        'check' => '<path d="M20 6 9 17l-5-5"/>',
        'play' => '<path d="M7 4v16l13-8z"/>',
        'pause' => '<path d="M7 4h3v16H7zM14 4h3v16h-3z"/>',
        'info' => '<circle cx="12" cy="12" r="9"/><path d="M12 16v-4M12 8h.01"/>',
        'alert' => '<path d="m21.7 18-8-14a2 2 0 0 0-3.4 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.7-3Z"/><path d="M12 9v4M12 17h.01"/>',
        'spark' => '<path d="M12 3l1.9 5.8L20 11l-6.1 2.2L12 19l-1.9-5.8L4 11l6.1-2.2Z"/>',
        'book' => '<path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/>',
        'edit' => '<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/>',
        'external' => '<path d="M15 3h6v6M10 14 21 3M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>',
    ][$name] ?? '';

    return '<svg class="'.e($class).'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$p.'</svg>';
}

/** The robot of Larapilot, in one colour, its face cut out. */
function robot(string $class = '', bool $square = true): string
{
    static $n = 0;
    $id = 'rb'.(++$n);
    $face = '<circle cx="12.7" cy="15.6" r="2" fill="#000"/><circle cx="19.3" cy="15.6" r="2" fill="#000"/><rect x="12.3" y="20.3" width="7.4" height="1.7" rx=".85" fill="#000"/>';
    $head = '<circle cx="16" cy="4.9" r="1.6"/><path d="M16 6.5v3" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/><rect x="4.6" y="14.2" width="2.8" height="5.2" rx="1.2"/><rect x="24.6" y="14.2" width="2.8" height="5.2" rx="1.2"/><rect x="7.4" y="9.4" width="17.2" height="15.8" rx="3.6" mask="url(#'.$id.')"/>';
    if ($square) {
        return '<svg class="'.e($class).'" viewBox="0 0 32 32" aria-hidden="true"><rect width="32" height="32" rx="7.5" fill="currentColor"/><g style="fill:var(--bg)"><circle cx="16" cy="4.9" r="1.6"/><rect x="15.2" y="6" width="1.6" height="3.8" rx=".8"/><rect x="4.6" y="14.2" width="2.8" height="5.2" rx="1.2"/><rect x="24.6" y="14.2" width="2.8" height="5.2" rx="1.2"/><rect x="7.4" y="9.4" width="17.2" height="15.8" rx="3.6"/></g><g fill="currentColor"><circle cx="12.7" cy="15.6" r="2"/><circle cx="19.3" cy="15.6" r="2"/><rect x="12.3" y="20.3" width="7.4" height="1.7" rx=".85"/></g></svg>';
    }

    return '<svg class="'.e($class).'" viewBox="0 0 32 32" aria-hidden="true"><defs><mask id="'.$id.'" maskUnits="userSpaceOnUse" x="0" y="0" width="32" height="32"><rect width="32" height="32" fill="#fff"/>'.$face.'</mask></defs><g fill="currentColor">'.$head.'</g></svg>';
}

/** A hand-drawn arrow for an annotation (aria-hidden). */
function scribble(int $variant = 1): string
{
    $d = [
        1 => 'M6 40 C 24 34, 44 22, 62 8 M50 6 L63 7 L60 20',
        2 => 'M4 8 C 22 10, 44 22, 60 40 M47 40 L61 41 L60 28',
        3 => 'M66 40 C 46 36, 26 24, 8 8 M8 22 L7 8 L20 7',
    ][$variant];

    return '<svg viewBox="0 0 70 48" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="'.$d.'"/></svg>';
}

function code(string $text, string $lang = 'bash', ?string $title = null): string
{
    $title ??= ['bash' => 'Terminal', 'json' => 'JSON', 'yaml' => 'YAML', 'php' => 'PHP', 'dotenv' => '.env', 'text' => 'Text', 'markdown' => 'Markdown'][$lang] ?? $lang;
    $html = highlight(rtrim($text, "\n"), $lang);

    return '<div class="code"><div class="code-bar"><span>'.e($title).'</span><button type="button" class="copy" data-copy aria-label="Copy">'.icon('copy', 'cp').icon('check', 'ok').'</button></div><pre><code>'.$html.'</code></pre></div>';
}

function highlight(string $text, string $lang): string
{
    $lines = explode("\n", $text);
    $out = [];
    foreach ($lines as $line) {
        $out[] = match ($lang) {
            'bash' => hl_bash($line),
            'dotenv' => hl_comment($line, '#', static fn (string $s): string => preg_replace('/^([A-Z0-9_]+)(=)/', '<span class="k">$1</span>$2', e($s)) ?? e($s)),
            'yaml' => hl_comment($line, '#', static fn (string $s): string => preg_replace('/^(\s*-?\s*)([\w.\-]+)(:)/', '$1<span class="k">$2</span>$3', e($s)) ?? e($s)),
            'json' => preg_replace(['/(&quot;[^&]*?&quot;)(\s*:)/', '/(:\s*)(&quot;.*?&quot;)/'], ['<span class="k">$1</span>$2', '$1<span class="s">$2</span>'], e($line)) ?? e($line),
            'php' => hl_comment($line, '//', static fn (string $s): string => preg_replace(["/('[^']*')/", '/\b(function|return|use|class|public|fn|it|expect|new)\b/'], ['<span class="s">$1</span>', '<span class="f">$1</span>'], e($s)) ?? e($s)),
            default => e($line),
        };
    }

    return implode("\n", $out);
}

function hl_comment(string $line, string $mark, callable $rest): string
{
    $pos = strpos($line, $mark);
    if ($pos !== false && ($mark !== '#' || $pos === 0 || $line[$pos - 1] === ' ')) {
        return $rest(substr($line, 0, $pos)).'<span class="c">'.e(substr($line, $pos)).'</span>';
    }

    return $rest($line);
}

function hl_bash(string $line): string
{
    return hl_comment($line, '#', static function (string $s): string {
        $s = e($s);
        $s = (string) preg_replace('/(&quot;.*?&quot;|&#039;.*?&#039;)/', '<span class="s">$1</span>', $s);
        $s = (string) preg_replace('/(^|\s)(php artisan|composer|vendor\/bin\/\w+|claude|npm|node|git)(?=\s|$)/', '$1<span class="k">$2</span>', $s);
        $s = (string) preg_replace('/(\s)(--?[a-z][\w-]*)/', '$1<span class="f">$2</span>', $s);

        return $s;
    });
}

/**
 * The address of an image or a video of docs/, with the fingerprint of its content: /img/ and /video/ are
 * cached for a week, so a picture that changes under the same name would stay old for that long.
 */
function media(string $path): string
{
    $file = dirname(__DIR__, 2).'/docs'.$path;

    return is_file($file) ? $path.'?v='.substr((string) sha1_file($file), 0, 10) : $path;
}

/** A screenshot of the dashboard, framed, with its 1080 and full sizes. */
function shot(string $name, string $alt, array $o = []): string
{
    $file = dirname(__DIR__, 2).'/docs/img/dashboard/'.$name.'.webp';
    [$w, $h] = is_file($file) ? (getimagesize($file) ?: [2160, 1350]) : [2160, 1350];
    $small = is_file(dirname($file).'/'.$name.'-1080.webp');
    $src = media('/img/dashboard/'.$name.'.webp');
    $srcset = $small ? ' srcset="'.media('/img/dashboard/'.$name.'-1080.webp').' 1080w, '.$src.' '.$w.'w" sizes="'.e($o['sizes'] ?? '(max-width: 980px) 100vw, 780px').'"' : '';
    $img = '<img src="'.$src.'"'.$srcset.' width="'.$w.'" height="'.$h.'" alt="'.e($alt).'"'.(($o['eager'] ?? false) ? ' fetchpriority="high"' : ' loading="lazy"').' decoding="async">';
    $url = $o['url'] ?? 'fernway.test/larapilot';
    $inner = ($o['link'] ?? true) ? '<a href="'.$src.'" data-zoom aria-label="'.e('Open the full screenshot: '.$alt).'">'.$img.'</a>' : $img;
    $frame = '<div class="frame">'.($url === false ? '' : '<div class="frame-bar" aria-hidden="true"><i></i><i></i><i></i><span>'.e($url).'</span></div>').$inner.'</div>';
    if ($o['bare'] ?? false) {
        return $frame;
    }

    return '<figure class="shot'.(isset($o['class']) ? ' '.e($o['class']) : '').'">'.$frame.(isset($o['caption']) ? '<figcaption>'.$o['caption'].'</figcaption>' : '').'</figure>';
}

/** A video of docs/video/, framed like a screenshot: it plays while it is on screen, with a pause button. */
function video(string $name, string $label, array $o = []): string
{
    $url = $o['url'] ?? 'fernway.test/larapilot';
    $frame = '<div class="frame" data-video>'.($url === false ? '' : '<div class="frame-bar" aria-hidden="true"><i></i><i></i><i></i><span>'.e($url).'</span></div>')
        .'<video autoplay muted loop playsinline preload="metadata" poster="'.media('/video/'.$name.'-poster.webp').'" width="1920" height="1200" aria-label="'.e($label).'">'
        .'<source src="'.media('/video/'.$name.'.mp4').'" type="video/mp4"></video>'
        .'<button type="button" class="video-toggle" aria-label="Pause the demo">'.icon('pause', 'pause').icon('play', 'play').'<span class="label">Pause</span></button></div>';
    if ($o['bare'] ?? false) {
        return $frame;
    }

    return '<figure class="shot'.(isset($o['class']) ? ' '.e($o['class']) : '').'">'.$frame.(isset($o['caption']) ? '<figcaption>'.$o['caption'].'</figcaption>' : '').'</figure>';
}

/** A hand-drawn diagram, inline so it takes the colours of the theme and draws itself. */
function diagram(string $name, ?string $caption = null, string $class = ''): string
{
    $dir = __DIR__.'/diagrams/';
    $svg = trim((string) file_get_contents($dir.$name.'.svg'));
    $mobile = is_file($dir.$name.'-mobile.svg') ? trim((string) file_get_contents($dir.$name.'-mobile.svg')) : null;
    $body = $mobile ? '<div class="d-desktop">'.$svg.'</div><div class="d-mobile">'.$mobile.'</div>' : $svg;

    return '<figure class="diagram '.e($class).'">'.$body.($caption ? '<figcaption>'.$caption.'</figcaption>' : '').'</figure>';
}

function callout(string $html, string $kind = 'note'): string
{
    $icon = ['note' => 'info', 'tip' => 'spark', 'warn' => 'alert'][$kind] ?? 'info';

    return '<div class="callout '.e($kind).'">'.icon($icon).'<div>'.$html.'</div></div>';
}

/** @param list<string> $head  @param list<list<string>> $rows  cells are HTML */
function table(array $head, array $rows): string
{
    $h = '<tr>'.implode('', array_map(static fn (string $c): string => '<th>'.$c.'</th>', $head)).'</tr>';
    $b = implode('', array_map(static fn (array $r): string => '<tr>'.implode('', array_map(static fn (string $c): string => '<td>'.$c.'</td>', $r)).'</tr>', $rows));

    return '<div class="table-wrap"><table><thead>'.$h.'</thead><tbody>'.$b.'</tbody></table></div>';
}

/** @param list<array{0:string,1:string,2:string}> $items  [href, title, text] */
function cards(array $items): string
{
    return '<div class="cards">'.implode('', array_map(static fn (array $i): string => '<a class="card" href="'.e($i[0]).'"><strong class="card-title">'.$i[1].'</strong><p>'.$i[2].'</p></a>', $items)).'</div>';
}

function install(string $command = 'composer require andreapollastri/larapilot --dev', string $id = ''): string
{
    return '<div class="install"><span class="prompt" aria-hidden="true">$</span><code'.($id ? ' id="'.e($id).'"' : '').'>'.e($command).'</code><button type="button" class="copy" data-copy aria-label="Copy">'.icon('copy', 'cp').icon('check', 'ok').'</button></div>';
}

/** Gives every h2/h3 an id and an anchor; returns the HTML and the table of contents. */
function anchor_headings(string $html, bool $links = true): array
{
    $toc = [];
    $seen = [];
    $html = (string) preg_replace_callback('/<h([23])(\s[^>]*)?>(.*?)<\/h\1>/s', static function (array $m) use (&$toc, &$seen, $links): string {
        $attrs = $m[2] ?? '';
        if (preg_match('/\sid="([^"]+)"/', $attrs, $id) === 1) {
            $slug = $id[1];
        } else {
            $slug = slugify($m[3]);
            $base = $slug;
            $i = 2;
            while (isset($seen[$slug])) {
                $slug = $base.'-'.$i++;
            }
            $attrs .= ' id="'.$slug.'"';
        }
        $seen[$slug] = true;
        if (! str_contains($attrs, 'data-notoc')) {
            // The words of the heading: an entity in it (&amp;) is written again by whoever prints them.
            $toc[] = ['level' => (int) $m[1], 'id' => $slug, 'text' => html_entity_decode(trim(strip_tags($m[3])), ENT_QUOTES | ENT_HTML5, 'UTF-8')];
        }

        return '<h'.$m[1].$attrs.'>'.$m[3].($links ? '<a class="anchor" href="#'.$slug.'" aria-label="Link to this section">#</a>' : '').'</h'.$m[1].'>';
    }, $html);

    return [$html, $toc];
}

function text_of(string $html, bool $keepCode = false): string
{
    $html = (string) preg_replace(['/<svg.*?<\/svg>/s', '/<script.*?<\/script>/s', '/<a class="anchor"[^>]*>#<\/a>/', '/<button.*?<\/button>/s'], ' ', $html);
    if (! $keepCode) {
        $html = (string) preg_replace('/<pre.*?<\/pre>/s', ' ', $html);
    }
    $html = (string) preg_replace(['/<\/(p|li|h[1-6]|tr|div|pre|figcaption|summary)>/', '/<br\s*\/?>/'], "\n", $html);
    $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $text = (string) preg_replace("/[ \t]+/", ' ', $text);

    return trim((string) preg_replace("/\n\s*\n+/", "\n\n", $text));
}

/** The search entries of a page: its top, and each h2/h3 section. */
function sections(string $html, array $page): array
{
    $parts = preg_split('/(<h[23][^>]*id="[^"]+"[^>]*>.*?<\/h[23]>)/s', $html, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [];
    $entries = [['t' => $page['title'], 'h' => '', 'u' => $page['path'], 'x' => trim(($page['description'] ?? '').' '.mb_substr(text_of($parts[0] ?? ''), 0, 260)), 'top' => in_array($page['path'], ['/docs/getting-started/', '/docs/how-it-works/', '/docs/stories/', '/docs/skills/', '/docs/dashboard/', '/docs/mcp-cli-api/', '/docs/configuration/', '/docs/upgrading/'], true)]];
    for ($i = 1; $i < count($parts); $i += 2) {
        preg_match('/id="([^"]+)"/', $parts[$i], $id);
        $entries[] = ['t' => $page['title'], 'h' => trim(text_of($parts[$i])), 'u' => $page['path'].'#'.$id[1], 'x' => mb_substr(text_of($parts[$i + 1] ?? '', true), 0, 320)];
    }

    return array_values(array_filter($entries, static fn (array $e): bool => $e['x'] !== '' || $e['h'] !== ''));
}

function json_ld(array $data): string
{
    return '<script type="application/ld+json">'.json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG).'</script>';
}

/**
 * The videos of videos/videos.json, rendered by videos/render.py into docs/video/: hand-drawn explainers
 * ("kind": "explainer") and demos of the real panel or terminal ("kind": "demo"), each with its music and sound.
 * A page never shows the same video twice, and never two big players in a row:
 *
 *   video_playlist(['a', 'b', 'c'])   the home page: one big player and the list of the others beside it
 *   video_card('a')                   a compact card (poster, title, length) that plays in a dialog
 *   video_cards(['a', 'b'])           a row of cards
 *   explainer('a')                    one player with its title and summary under it
 *   videos_for('/docs/x/')            the cards of the videos whose "pages" list this address (build.php)
 *
 * Every page that shows a video gets its schema.org VideoObject, transcript included (video_ld(), in the layout).
 */
function video_meta(?string $id = null): array
{
    static $all = null;
    $all ??= json_decode((string) file_get_contents(__DIR__.'/videos/videos.json'), true, 512, JSON_THROW_ON_ERROR);

    return $id === null ? $all : ($all[$id] ?? throw new RuntimeException("no video {$id} in videos/videos.json"));
}

function video_dur(float $s): string
{
    $s = (int) round($s);

    return intdiv($s, 60).':'.str_pad((string) ($s % 60), 2, '0', STR_PAD_LEFT);
}

/** "Explainer" or the label of a demo ("Demo · Web panel"). */
function video_kind(string $id): string
{
    $v = video_meta($id);

    return ($v['kind'] ?? 'explainer') === 'demo' ? ($v['label'] ?? 'Demo') : 'Explainer';
}

/** The data a script needs to play a video anywhere: [data-*] attributes. */
/** The small picture of a card: docs/video/<id>-thumb.jpg when there is one, else the poster. */
function video_thumb(string $id): string
{
    return is_file(dirname(__DIR__, 2).'/docs/video/'.$id.'-thumb.jpg') ? media('/video/'.$id.'-thumb.jpg') : media('/video/'.$id.'.jpg');
}

function video_attrs(string $id): string
{
    $v = video_meta($id);
    $GLOBALS['videos_used'][$id] = true;

    return 'data-id="'.e($id).'" data-src="'.e(media('/video/'.$id.'.mp4')).'" data-poster="'.e(media('/video/'.$id.'.jpg')).'" data-title="'.e($v['title']).'" data-summary="'.e($v['summary']).'" data-meta="'.e(video_kind($id).' · '.video_dur((float) ($v['seconds'] ?? 0))).'"';
}

function video_player(string $id): string
{
    $v = video_meta($id);
    $GLOBALS['videos_used'][$id] = true;
    $dur = video_dur((float) ($v['seconds'] ?? 0));

    return '<div class="xv-frame"><video playsinline preload="none" poster="'.media('/video/'.$id.'.jpg').'" width="1280" height="720" aria-label="'.e($v['title'].': '.$v['summary']).'">'
        .'<source src="'.media('/video/'.$id.'.mp4').'" type="video/mp4"></video>'
        .'<button type="button" class="xv-play" aria-label="Play with sound: '.e($v['title']).', '.$dur.'"><span class="xv-pl">'.icon('play').'</span><span class="xv-meta">'.e(video_kind($id)).' · '.$dur.'</span></button></div>';
}

function explainer(string $id, array $o = []): string
{
    $v = video_meta($id);
    $cap = $o['caption'] ?? '<b>'.e($v['title']).'</b> '.e($v['summary']);

    return '<figure class="xv'.(isset($o['class']) ? ' '.e($o['class']) : '').'" data-xv>'.video_player($id).'<figcaption>'.$cap.'</figcaption></figure>';
}

function video_card(string $id, string $class = ''): string
{
    $v = video_meta($id);

    return '<button type="button" class="xv-card'.($class ? ' '.e($class) : '').'" data-xv-open '.video_attrs($id).' aria-label="Play the video with sound: '.e($v['title']).'">'
        .'<span class="xv-thumb"><img src="'.video_thumb($id).'" alt="" loading="lazy" width="640" height="360"><i>'.icon('play').'</i><em>'.video_dur((float) ($v['seconds'] ?? 0)).'</em></span>'
        .'<span class="xv-card-text"><small>'.e(video_kind($id)).'</small><b>'.e($v['title']).'</b><span>'.e($v['summary']).'</span></span></button>';
}

/** @param list<string> $ids */
function video_cards(array $ids): string
{
    return $ids ? '<div class="xv-cards">'.implode('', array_map(static fn (string $id): string => video_card($id), $ids)).'</div>' : '';
}

/** @param list<string> $ids  the first one is on stage; the others wait in the list beside it */
function video_playlist(array $ids): string
{
    $first = $ids[0];
    if (count($ids) === 1) {
        return '<div class="xv-solo">'.explainer($first).'</div>';
    }
    $list = '';
    foreach ($ids as $i => $id) {
        $v = video_meta($id);
        $list .= '<li><button type="button" data-xv-pick '.video_attrs($id).($i === 0 ? ' aria-current="true"' : '').'>'
            .'<span class="xv-thumb"><img src="'.video_thumb($id).'" alt="" loading="lazy" width="640" height="360"><em>'.video_dur((float) ($v['seconds'] ?? 0)).'</em></span>'
            .'<span class="xv-card-text"><small>'.e(video_kind($id)).'</small><b>'.e($v['title']).'</b><span>'.e($v['summary']).'</span></span></button></li>';
    }
    $v = video_meta($first);

    return '<div class="xv-playlist" data-xv-playlist><figure class="xv xv-stage" data-xv>'.video_player($first)
        .'<figcaption><b data-xv-title>'.e($v['title']).'</b> <span data-xv-summary>'.e($v['summary']).'</span></figcaption></figure>'
        .'<ol class="xv-list" aria-label="Videos">'.$list.'</ol></div>';
}

function video_lib(string $kind = ''): string
{
    $ids = array_values(array_filter(array_keys(video_meta()), static fn (string $id): bool => $kind === '' || (video_meta($id)['kind'] ?? 'explainer') === $kind));

    return video_cards($ids);
}

/** schema.org VideoObject for every video the current page shows; resets the list for the next page. */
function video_ld(): array
{
    $out = [];
    foreach (array_keys($GLOBALS['videos_used'] ?? []) as $id) {
        $v = video_meta($id);
        $s = (int) round((float) ($v['seconds'] ?? 0));
        $out[] = ['@type' => 'VideoObject', '@id' => SITE.'/video/'.$id.'.mp4#video', 'name' => $v['title'], 'description' => $v['summary'],
            'thumbnailUrl' => SITE.'/video/'.$id.'.jpg', 'contentUrl' => SITE.'/video/'.$id.'.mp4', 'uploadDate' => $v['uploaded'] ?? '2026-12-12',
            'duration' => 'PT'.intdiv($s, 60).'M'.($s % 60).'S', 'inLanguage' => 'en', 'transcript' => $v['transcript'], 'isFamilyFriendly' => true];
    }
    $GLOBALS['videos_used'] = [];

    return $out;
}

/** The videos whose "pages" in videos.json list this address, as compact cards at the top of its content (build.php). */
function videos_for(string $path): string
{
    $ids = array_keys(array_filter(video_meta(), static fn (array $v): bool => in_array($path, $v['pages'] ?? [], true)));

    return video_cards($ids);
}

/*
 * The product sections of the home page (pages/home.php), the same on every site of the family:
 *   mk_videos($head, $ids)        the videos: one player and the list beside it
 *   mk_trust($head, $pillars, $video)   ownership, GDPR, security: three cards and the card of a video
 *   mk_audiences($head, $cards)   who it is for: developers, agencies, hosting providers, sysadmins
 *   mk_family($head, $cards)      the products it connects to (Cipi, Studio…), only where a connector exists
 */
function mk_icon(string $name): string
{
    $p = [
        'shield' => '<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/>',
        'lock' => '<rect width="18" height="11" x="3" y="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
        'server' => '<rect width="20" height="8" x="2" y="2" rx="2"/><rect width="20" height="8" x="2" y="14" rx="2"/><path d="M6 6h.01M6 18h.01"/>',
        'scale' => '<path d="m16 16 3-8 3 8c-.87.65-1.92 1-3 1s-2.13-.35-3-1Z"/><path d="m2 16 3-8 3 8c-.87.65-1.92 1-3 1s-2.13-.35-3-1Z"/><path d="M7 21h10M12 3v18M3 7h2c2 0 5-1 7-2 2 1 5 2 7 2h2"/>',
        'code' => '<path d="m16 18 6-6-6-6M8 6l-6 6 6 6"/>',
        'building' => '<rect width="16" height="20" x="4" y="2" rx="2"/><path d="M9 22v-4h6v4M8 6h.01M16 6h.01M12 6h.01M12 10h.01M12 14h.01M16 10h.01M16 14h.01M8 10h.01M8 14h.01"/>',
        'cloud' => '<path d="M17.5 19H9a7 7 0 1 1 6.71-9h1.79a4.5 4.5 0 1 1 0 9Z"/>',
        'terminal' => '<path d="m4 17 6-6-6-6M12 19h8"/>',
        'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
        'plug' => '<path d="M12 22v-5M9 8V2M15 8V2M18 8v5a4 4 0 0 1-4 4h-4a4 4 0 0 1-4-4V8Z"/>',
        'check' => '<path d="M20 6 9 17l-5-5"/>',
        'arrow' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
    ][$name] ?? '';

    return '<svg class="mk-ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$p.'</svg>';
}

function mk_head(array $h): string
{
    return '<div class="section-head reveal"><span class="eyebrow">'.e($h[0]).'</span><h2>'.$h[1].'</h2>'.(isset($h[2]) ? '<p>'.$h[2].'</p>' : '').'</div>';
}

function mk_ticks(array $items): string
{
    return '<ul class="mk-ticks">'.implode('', array_map(static fn (string $i): string => '<li>'.mk_icon('check').'<span>'.$i.'</span></li>', $items)).'</ul>';
}

/** @param list<string> $ids  the videos of the home page, the first one on stage; none of them shown again on the page */
function mk_videos(array $head, array $ids, string $class = 'section'): string
{
    return '<section class="'.$class.'" id="videos"><div class="wrap">'.mk_head($head).'<div class="reveal">'.video_playlist($ids).'</div></div></section>';
}

/** @param list<array{0:string,1:string,2:string,3:list<string>}> $pillars  [icon, title, text, ticks] */
function mk_trust(array $head, array $pillars, ?string $video = null, string $class = 'section section-alt'): string
{
    $cards = '';
    foreach ($pillars as [$ic, $t, $p, $ticks]) {
        $cards .= '<div class="card mk-card reveal">'.mk_icon($ic).'<h3>'.e($t).'</h3><p>'.$p.'</p>'.mk_ticks($ticks).'</div>';
    }

    return '<section class="'.$class.'" id="trust"><div class="wrap">'.mk_head($head).'<div class="trio mk-trio">'.$cards.'</div>'
        .($video ? '<div class="xv-cards xv-cards-wide reveal">'.video_card($video).'</div>' : '').'</div></section>';
}

/** @param list<array{0:string,1:string,2:string,3:list<string>}> $cards  [icon, who, text, ticks] */
function mk_audiences(array $head, array $cards, string $class = 'section'): string
{
    $html = '';
    foreach ($cards as [$ic, $t, $p, $ticks]) {
        $html .= '<div class="card mk-aud reveal">'.mk_icon($ic).'<span class="mk-for">For</span><h3>'.e($t).'</h3><p>'.$p.'</p>'.mk_ticks($ticks).'</div>';
    }

    return '<section class="'.$class.'" id="for"><div class="wrap">'.mk_head($head).'<div class="mk-auds">'.$html.'</div></div></section>';
}

/** @param list<array{0:string,1:string,2:string,3:string}> $cards  [name, url, what it does with this product, link text] */
function mk_family(array $head, array $cards, string $class = 'section section-alt'): string
{
    $html = '';
    foreach ($cards as [$name, $url, $p, $link]) {
        $html .= '<a class="card mk-fam reveal" href="'.e($url).'">'.mk_icon('plug').'<h3>'.e($name).'</h3><p>'.$p.'</p><span class="mk-more">'.e($link).' '.mk_icon('arrow').'</span></a>';
    }

    return '<section class="'.$class.'" id="works-with"><div class="wrap">'.mk_head($head).'<div class="mk-fams">'.$html.'</div></div></section>';
}
