# larapilot.web.ap.it — the docs site

The site Netlify publishes from `docs/` is **built**, not written by hand: change the sources here, run the
build, and commit both. This folder is left out of the Composer archive (`/tools/` in `.gitattributes`).

| Source | What it is |
| --- | --- |
| `pages/*.php` | One file per page: its address, title, description, social card, and body (HTML with the helpers below) |
| `partials/layout.php` | The shell of every page: head and SEO (canonical, Open Graph, Twitter, JSON-LD), header, docs sidebar and table of contents, footer, search |
| `helpers.php` | `code()`, `shot()`, `video()`, `diagram()`, `callout()`, `table()`, `cards()`, `install()`, `icon()`, `robot()`, and the order of the docs (`nav_sections()`) |
| `assets/` | `site.css`, `site.js`, `legacy.js` (the anchors of the one-page site before 6.0 and where they live now), and the fonts — Geist, Geist Mono, Caveat (OFL, subset to Latin) |
| `diagrams.mjs` → `diagrams/*.svg` | The hand-drawn diagrams, in rough.js strokes with fixed seeds; inlined in the pages so they take the colours of the theme and draw themselves when they scroll in |
| `diagrams.mjs --caveat=…` → `resources/views/shared/door-art.blade.php` | The drawing beside the dashboard's sign-in, in the same strokes, with the handwriting it uses embedded as a Caveat subset — pass the path of `Caveat[wght].ttf` (Google Fonts, OFL); needs Python with `fonttools` and `brotli` |
| `media.mjs` | The screenshots and the videos (`demo`, the tour; `agent`, the Agent page at work) into `docs/img/dashboard/` and `docs/video/`, a 1080-wide copy of each screenshot, and every icon from the robot |
| `og.mjs` | One 1200×630 social card per page (`docs/og/`), and the diagrams as transparent WebP for the README (`docs/img/diagrams/`) |

## Build

```bash
cd tools/docs-site
npm install                       # roughjs, sharp, playwright — only for the Node steps
node diagrams.mjs                 # when a diagram changed (add --caveat=…/Caveat[wght].ttf for the door)
node media.mjs --shots=/tmp/shots --video=/tmp/video   # when the screenshots or the video changed
php build.php                     # always: pages, search.json, sitemap.xml, robots.txt, llms.txt, llms-full.txt, manifest
node og.mjs --chrome="/Applications/Google Chrome.app/Contents/MacOS/Google Chrome"   # when a title changed
```

`php build.php` needs only PHP 8.1. It writes every page to `docs/<path>/index.html`, the search index the
⌘K dialog reads (`docs/search.json`), and `og-cards.json` for `og.mjs`. Preview with
`php -S 127.0.0.1:8090 -t docs` (or any static server), then open every page you changed in light and dark,
on a laptop and on a phone.

The screenshots and the videos come from **Fernway**, the demo app of `tools/docs-demo/` — see its README:
`bin/build.sh`, then `shots.mjs` and `agent.mjs` for the pictures and `video.mjs` for the two videos.

On a machine that cannot run the kit, the **docs-media** workflow (`.github/workflows/docs-media.yml`, started
by hand from the Actions tab) builds Fernway on a runner and leaves the raw pictures and videos on the
`docs-media-output` branch — one commit, replaced at every run. Fetch it, look at every picture, and go on from
`media.mjs`:

```bash
git fetch origin docs-media-output && git worktree add /tmp/docs-media FETCH_HEAD
node media.mjs --shots=/tmp/docs-media/shots --video=/tmp/docs-media/video && php build.php
```

## Writing a page

```php
<?php

return [
    'path' => '/docs/my-page/',                // the address; add it to nav_sections() in helpers.php
    'title' => 'My page',
    'description' => 'One sentence for search engines and the social card.',
    'lead' => 'The paragraph under the title.',
    'og' => ['title' => 'My page', 'kicker' => 'Docs · Build'],
    'body' => function () { ?>
<h2>A section</h2>
<p>Text, with <code>code</code>.</p>
<?= code('php artisan larapilot:doctor --human', 'bash') ?>
<?= shot('board', 'What the picture shows, for a screen reader', ['url' => 'fernway.test/larapilot']) ?>
<?= video('agent', 'What the video shows, for a screen reader', ['url' => 'fernway.test/larapilot/agent', 'caption' => 'A line under it.']) ?>
<?= diagram('loop') ?>
<?php },
];
```

- Every `<h2>` and `<h3>` gets an id (from its text, or the `id` you give it) and an entry in the table of contents and the search.
- Images and videos of `docs/` are cached for a week under their name, so the pages ask for them with the fingerprint of their content (`media()` in `helpers.php`, `?v=…`), and `build.php` rewrites the picture addresses of the root `README.md` the same way: run the build after `media.mjs`, and commit the README with `docs/`.
- A link to a section of another page is checked by nothing but you: keep the ids that `legacy.js` and the README point at.
- Screenshots are `docs/img/dashboard/<name>.webp`; `shot()` reads their size, so the page never jumps.
- A video is `docs/video/<name>.mp4` with `<name>-poster.webp`; `video()` frames it like a screenshot, and `site.js` plays it while it is on screen, pauses it under reduced motion, and gives it a pause button.
- `/assets/*` is cached for a year (`netlify.toml`): the CSS and JS carry a hash in their address, so a font that changes must change its file name too.

## Videos

The explainers and demos of the site (`docs/video/`) are rendered from `videos/`: see [videos/README.md](videos/README.md). The product sections of the home page (videos, security & GDPR, who it is for, works with) are the `mk_*()` helpers of `helpers.php`.
