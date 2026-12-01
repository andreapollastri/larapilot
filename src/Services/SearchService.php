<?php

declare(strict_types=1);

namespace Larapilot\Services;

use Illuminate\Support\Str;
use Symfony\Component\Finder\Finder;

/**
 * One search across everything Larapilot keeps: the stories and their
 * tasks, the PRD section by section, the decisions, the versions and
 * their notes, the documents under `.larapilot/docs/` and the research,
 * the mockups, the skills, the inception, and the settings.
 *
 * Every word of the query must be found (in any order, any case, with or
 * without accents); a code typed whole — US-012, TASK-03, EP-002, FR-004 —
 * puts its own item first. Each result says where it lives in the
 * dashboard and which area of the dashboard it belongs to, so a page can
 * leave out what the signed-in role does not see.
 */
class SearchService
{
    /**
     * The groups, in the order they are shown when they score alike.
     *
     * @var array<string, array{label: string, icon: string}>
     */
    public const GROUPS = [
        'stories' => ['label' => 'Stories', 'icon' => 'board'],
        'tasks' => ['label' => 'Tasks', 'icon' => 'check'],
        'prd' => ['label' => 'PRD', 'icon' => 'prd'],
        'decisions' => ['label' => 'Decisions', 'icon' => 'circle-check'],
        'versions' => ['label' => 'Versions', 'icon' => 'versions'],
        'documents' => ['label' => 'Documents', 'icon' => 'file'],
        'mockups' => ['label' => 'Mockups', 'icon' => 'design'],
        'inception' => ['label' => 'Inception', 'icon' => 'inception'],
        'skills' => ['label' => 'Skills', 'icon' => 'skills'],
        'settings' => ['label' => 'Settings', 'icon' => 'settings'],
    ];

    /** Folders under `.larapilot/` whose Markdown is searched as documents. */
    public const DOCUMENT_FOLDERS = ['docs', 'research'];

    /** @var list<array<string, mixed>>|null */
    protected ?array $index = null;

    public function __construct(
        protected ConfigService $config,
        protected SpecService $specs,
        protected PlanService $plans,
        protected PrdService $prd,
        protected DecisionService $decisions,
        protected ReleaseService $releases,
        protected MockupService $mockups,
        protected SkillLibraryService $skills,
        protected ChoicesService $choices,
    ) {}

    /**
     * @param  callable(string): bool|null  $allows  whether the reader sees an area of the dashboard
     * @param  list<string>|null  $only  the groups to search, null for all
     * @return array{query: string, total: int, groups: list<array{key: string, label: string, icon: string, total: int, results: list<array<string, mixed>>}>}
     */
    public function search(string $query, ?callable $allows = null, int $perGroup = 8, ?array $only = null): array
    {
        $query = trim((string) preg_replace('/\s+/u', ' ', $query));
        $words = $this->words($query);
        $empty = ['query' => $query, 'total' => 0, 'groups' => []];

        if ($words === [] || mb_strlen($query) < 2) {
            return $empty;
        }

        $whole = $this->normalize($query);
        $found = [];

        foreach ($this->index() as $item) {
            if ($only !== null && ! in_array($item['group'], $only, true)) {
                continue;
            }

            if ($allows !== null && ! $allows($item['area'])) {
                continue;
            }

            $score = $this->score($item, $words, $whole);

            if ($score <= 0) {
                continue;
            }

            $found[$item['group']][] = $item + ['score' => $score];
        }

        $groups = [];

        foreach ($found as $key => $items) {
            usort($items, static fn (array $a, array $b): int => [$b['score'], $a['title']] <=> [$a['score'], $b['title']]);

            $groups[] = [
                'key' => $key,
                'label' => self::GROUPS[$key]['label'],
                'icon' => self::GROUPS[$key]['icon'],
                'total' => count($items),
                'best' => $items[0]['score'],
                'results' => array_map(fn (array $item): array => $this->present($item, $words, $query), array_slice($items, 0, max(1, $perGroup))),
            ];
        }

        $order = array_flip(array_keys(self::GROUPS));
        usort($groups, static fn (array $a, array $b): int => [$b['best'] >= 1000 ? 1 : 0, $order[$a['key']]] <=> [$a['best'] >= 1000 ? 1 : 0, $order[$b['key']]]);

        return [
            'query' => $query,
            'total' => array_sum(array_column($groups, 'total')),
            'groups' => array_map(static function (array $group): array {
                unset($group['best']);

                return $group;
            }, $groups),
        ];
    }

    /**
     * Everything there is to find, read once per request.
     *
     * @return list<array<string, mixed>>
     */
    public function index(): array
    {
        if ($this->index !== null) {
            return $this->index;
        }

        $items = [];

        foreach (['stories', 'prd', 'decisions', 'versions', 'documents', 'mockups', 'inception', 'skills', 'settings'] as $source) {
            try {
                array_push($items, ...$this->{$source}());
            } catch (\Throwable) {
                // A source that cannot be read leaves the others to be searched.
            }
        }

        return $this->index = $items;
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function stories(): array
    {
        $items = [];

        foreach ($this->specs->allSpecs() as $spec) {
            $code = strtoupper(trim((string) ($spec['code'] ?? '')));

            if ($code === '') {
                continue;
            }

            $title = trim((string) ($spec['title'] ?? ''));
            $epic = is_array($spec['epic'] ?? null) ? $spec['epic'] : [];
            $epicLabel = trim(((string) ($epic['code'] ?? '')).' '.((string) ($epic['title'] ?? '')));
            $url = route('larapilot.dashboard.spec', ['code' => $code]);

            $items[] = [
                'group' => 'stories',
                'area' => 'board',
                'codes' => array_values(array_filter([$code, strtoupper((string) ($epic['code'] ?? ''))])),
                'title' => "{$code} — {$title}",
                'meta' => implode(' · ', array_filter([(string) ($spec['status'] ?? ''), $epicLabel, (string) ($spec['release'] ?? '')])),
                'body' => (string) ($spec['body'] ?? ''),
                'url' => $url,
            ];

            $plan = $this->plans->read($code);

            if (is_string($plan['plan_body'] ?? null) && trim($plan['plan_body']) !== '') {
                $items[] = [
                    'group' => 'tasks',
                    'area' => 'board',
                    'codes' => [$code],
                    'title' => "{$code} — Technical plan",
                    'meta' => $title,
                    'body' => $plan['plan_body'],
                    'url' => $url.'#plan',
                ];
            }

            foreach (is_array($plan['tasks'] ?? null) ? $plan['tasks'] : [] as $task) {
                if (! is_array($task)) {
                    continue;
                }

                $id = strtoupper(trim((string) ($task['id'] ?? '')));

                $items[] = [
                    'group' => 'tasks',
                    'area' => 'board',
                    'codes' => array_values(array_filter([$id, $id !== '' ? "{$code} {$id}" : null])),
                    'title' => trim("{$id} — ".(string) ($task['title'] ?? '')),
                    'meta' => implode(' · ', array_filter([$code, (string) ($task['status'] ?? ''), (string) ($task['type'] ?? '')])),
                    'body' => (string) ($task['body'] ?? ''),
                    'url' => $url.($id !== '' ? '#'.$id : ''),
                ];
            }
        }

        return $items;
    }

    /**
     * The PRD, one item per section (## and ###), each with its anchor.
     *
     * @return list<array<string, mixed>>
     */
    protected function prd(): array
    {
        $content = $this->prd->read();

        if ($content === null || trim($content) === '') {
            return [];
        }

        $items = [];
        $title = 'PRD';
        $id = '';
        $lines = [];
        $fenced = false;
        /** @param list<string> $lines */
        $flush = function (string $title, string $id, array $lines) use (&$items): void {
            $body = trim(implode("\n", $lines));

            if ($body === '' && $id === '') {
                return;
            }

            $items[] = [
                'group' => 'prd',
                'area' => 'prd',
                // A section headed by its id — `### FR-004 — Export` — is that id.
                'codes' => $this->ids($title),
                'title' => $title,
                'meta' => 'PRD',
                'body' => $body,
                'url' => route('larapilot.dashboard.prd').($id !== '' ? '#'.$id : ''),
            ];
        };

        foreach (preg_split('/\R/', $content) ?: [] as $line) {
            if (preg_match('/^\s*(```|~~~)/', $line) === 1) {
                $fenced = ! $fenced;
            }

            if (! $fenced && preg_match('/^(#{2,3})\s+(.+)$/', $line, $match) === 1) {
                $flush($title, $id, $lines);
                $title = trim($match[2]);
                $id = Str::slug($title);
                $lines = [];

                continue;
            }

            $lines[] = $line;
        }

        $flush($title, $id, $lines);

        return $items;
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function decisions(): array
    {
        $items = [];

        foreach ($this->decisions->entries() as $entry) {
            $id = (string) ($entry['id'] ?? '');
            $spec = strtoupper(trim((string) ($entry['spec'] ?? '')));
            $label = trim((string) ($entry['label'] ?? $entry['topic'] ?? ''));
            $value = trim((string) ($entry['value'] ?? ''));

            $items[] = [
                'group' => 'decisions',
                'area' => $spec !== '' ? 'board' : 'prd',
                'codes' => array_values(array_filter([$spec])),
                'title' => $label !== '' ? "{$label}: {$value}" : $value,
                'meta' => implode(' · ', array_filter([$spec !== '' ? $spec : 'Project', (string) ($entry['skill'] ?? ''), substr((string) ($entry['ts'] ?? ''), 0, 10)])),
                'body' => implode("\n", array_filter([(string) ($entry['question'] ?? ''), (string) ($entry['topic'] ?? ''), (string) ($entry['reason'] ?? '')])),
                'url' => ($spec !== '' ? route('larapilot.dashboard.spec', ['code' => $spec]) : route('larapilot.dashboard.prd')).($id !== '' ? '#decision-'.$id : ''),
            ];
        }

        return $items;
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function versions(): array
    {
        $items = [];
        $notes = rtrim($this->config->absolutePath((string) ($this->config->setupInfo()['paths']['release_notes'] ?? '.larapilot/docs/releases/')), '/');

        foreach ($this->releases->list() as $release) {
            $version = (string) ($release['version'] ?? '');

            if ($version === '') {
                continue;
            }

            $file = $notes.'/'.$version.'.md';

            $items[] = [
                'group' => 'versions',
                'area' => 'versions',
                'codes' => ['V'.ltrim(strtoupper($version), 'V'), ltrim($version, 'vV')],
                'title' => trim("v{$version} — ".(string) ($release['title'] ?? '')),
                'meta' => implode(' · ', array_filter([(string) ($release['status'] ?? ''), implode(', ', array_map('strval', (array) ($release['specs'] ?? [])))])),
                'body' => is_file($file) ? (string) file_get_contents($file) : '',
                'url' => route('larapilot.dashboard.versions.show', ['version' => $version]),
            ];
        }

        return $items;
    }

    /**
     * Markdown and text under `.larapilot/docs/` and `.larapilot/research/` —
     * domain docs, the handbook, reviews, security reports, upgrade reports,
     * briefs, verification tables — minus the PRD and the release notes,
     * which have their own groups.
     *
     * @return list<array<string, mixed>>
     */
    protected function documents(): array
    {
        $root = rtrim($this->config->absolutePath('.larapilot'), '/');
        $skip = array_filter([
            realpath($this->prd->path()) ?: null,
            realpath($this->config->absolutePath((string) ($this->config->setupInfo()['paths']['release_notes'] ?? ''))) ?: null,
        ]);
        $items = [];

        foreach (self::DOCUMENT_FOLDERS as $folder) {
            $directory = $root.'/'.$folder;

            if (! is_dir($directory)) {
                continue;
            }

            $finder = (new Finder)->files()->in($directory)->name(['*.md', '*.markdown', '*.txt'])->ignoreDotFiles(true)->size('< 1M')->sortByName();

            foreach ($finder as $file) {
                $real = (string) $file->getRealPath();

                if (in_array($real, $skip, true) || array_filter($skip, static fn (string $path): bool => is_dir($path) && str_starts_with($real, $path.'/')) !== []) {
                    continue;
                }

                $relative = $folder.'/'.str_replace('\\', '/', $file->getRelativePathname());
                $content = (string) file_get_contents($real);
                $heading = preg_match('/^#\s+(.+)$/m', $content, $match) === 1 ? trim($match[1]) : null;

                $items[] = [
                    'group' => 'documents',
                    'area' => 'documents',
                    'codes' => [],
                    'title' => $heading ?? Str::headline(pathinfo($relative, PATHINFO_FILENAME)),
                    'meta' => '.larapilot/'.$relative,
                    'body' => $content,
                    'url' => route('larapilot.dashboard.document', ['path' => $relative]),
                ];
            }
        }

        return $items;
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function mockups(): array
    {
        $items = [];

        foreach ($this->mockups->catalog()['items'] as $flow) {
            $code = (string) ($flow['code'] ?? '');
            $specUrl = $flow['has_spec'] ?? false ? route('larapilot.dashboard.spec', ['code' => $code]).'#mockups' : route('larapilot.dashboard.design');

            foreach ((array) ($flow['screens'] ?? []) as $screen) {
                if (! is_array($screen)) {
                    continue;
                }

                $items[] = [
                    'group' => 'mockups',
                    'area' => 'design',
                    'codes' => array_values(array_filter([strtoupper($code)])),
                    'title' => trim((string) ($screen['label'] ?? $screen['file'] ?? '')),
                    'meta' => trim($code.' — '.(string) ($flow['title'] ?? '')),
                    'body' => (string) ($screen['file'] ?? ''),
                    'url' => is_string($screen['url'] ?? null) && $screen['url'] !== '' ? $screen['url'] : $specUrl,
                ];
            }
        }

        return $items;
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function inception(): array
    {
        $items = [];

        foreach ((array) ($this->choices->dashboard()['inception'] ?? []) as $key => $value) {
            $text = is_scalar($value) ? (string) $value : implode(', ', array_map(static fn (mixed $part): string => is_scalar($part) ? (string) $part : (string) json_encode($part), (array) $value));

            $items[] = [
                'group' => 'inception',
                'area' => 'inception',
                'codes' => [],
                'title' => Str::headline((string) $key),
                'meta' => 'Inception',
                'body' => $text,
                'url' => route('larapilot.dashboard.inception'),
            ];
        }

        return $items;
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function skills(): array
    {
        $library = $this->skills->all();
        $items = [];
        $seen = [];

        foreach (['custom', 'packaged', 'project'] as $group) {
            foreach ((array) ($library[$group] ?? []) as $skill) {
                $name = (string) ($skill['name'] ?? '');

                if ($name === '' || isset($seen[strtolower($name)])) {
                    continue;
                }

                $seen[strtolower($name)] = true;

                $items[] = [
                    'group' => 'skills',
                    'area' => 'skills',
                    'codes' => ['/'.$name, $name],
                    'title' => '/'.$name,
                    'meta' => $group === 'custom' ? 'Your skill' : ($group === 'packaged' ? 'Larapilot' : 'Project'),
                    'body' => (string) ($skill['description'] ?? ''),
                    'url' => route('larapilot.dashboard.skill', ['name' => $name]),
                ];
            }
        }

        return $items;
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function settings(): array
    {
        $items = [];

        foreach ($this->config->settings() as $key => $value) {
            $shown = is_bool($value) ? ($value ? 'YES' : 'NO') : (is_scalar($value) ? (string) $value : '');

            $items[] = [
                'group' => 'settings',
                'area' => 'settings',
                'codes' => [(string) $key, str_replace('_', ' ', (string) $key)],
                'title' => Str::headline((string) $key),
                'meta' => "{$key}: {$shown}",
                'body' => str_replace('_', ' ', (string) $key),
                'url' => route('larapilot.dashboard.settings').'#setting-'.$key,
            ];
        }

        return $items;
    }

    /**
     * @param  array<string, mixed>  $item
     * @param  list<string>  $words
     */
    protected function score(array $item, array $words, string $whole): int
    {
        $title = $this->normalize((string) $item['title']);
        $meta = $this->normalize((string) $item['meta']);
        $body = $this->normalize((string) $item['body']);
        $haystack = $title.' '.$meta.' '.$body;
        $score = 0;

        foreach ($words as $word) {
            if (! str_contains($haystack, $word)) {
                return 0;
            }

            $score += (str_contains($title, $word) ? 10 : 0)
                + (str_contains($meta, $word) ? 4 : 0)
                + min(5, substr_count($body, $word));
        }

        foreach ((array) $item['codes'] as $code) {
            if ($this->normalize((string) $code) === $whole) {
                $score += 1000;

                break;
            }
        }

        if (count($words) > 1 && str_contains($title, $whole)) {
            $score += 30;
        } elseif (count($words) > 1 && str_contains($body, $whole)) {
            $score += 8;
        }

        return $score;
    }

    /**
     * What a page shows of a result: the title, where it is, a snippet of
     * the text around the first word found, and where it opens.
     *
     * @param  array<string, mixed>  $item
     * @param  list<string>  $words
     * @return array<string, mixed>
     */
    protected function present(array $item, array $words, string $query): array
    {
        $snippet = $this->snippet((string) $item['body'], $words);
        $url = (string) $item['url'];

        // A document opens with the words of the search marked.
        if ($item['group'] === 'documents') {
            $url .= '?'.http_build_query(['q' => $query]);
        }

        return [
            'title' => (string) $item['title'],
            'meta' => (string) $item['meta'],
            'snippet' => $snippet,
            'title_html' => $this->highlight((string) $item['title'], $words),
            'snippet_html' => $this->highlight($snippet, $words),
            'url' => $url,
            'area' => (string) $item['area'],
        ];
    }

    /**
     * @param  list<string>  $words
     */
    protected function snippet(string $body, array $words, int $length = 180): string
    {
        // The prose of a story reads better than its headings, the source of its diagrams, and the
        // lines of its wireframes: the snippet comes from the prose when a word of the search is there.
        $prose = (string) preg_replace(['/```.*?(?:```|$)/s', '/^\s{0,3}#{1,6}\s.*$/m', '/^\s*\*\*[^*\n]{1,60}\*\*\s*$/m', '/[\x{2500}-\x{257F}]+/u'], ' ', $body);

        foreach ($words as $word) {
            if (mb_stripos($this->normalize($prose), $word) !== false) {
                $body = $prose;
                break;
            }
        }

        $text = trim((string) preg_replace(
            ['/```[a-z]*\R?/i', '/<!--.*?-->/s', '/^[ \t|:\-]*-{3,}[ \t|:\-]*$/m', '/^\s{0,3}#{1,6}\s*/m', '/^\s*(?:[-*+]|\d+\.)\s+(?:\[[ xX]\]\s*)?|^\s*>\s?/m', '/\*\*|__|`/', '/\|/', '/\s+/u'],
            ['', ' ', ' ', '', '', '', ' ', ' '],
            $body
        ));

        if ($text === '') {
            return '';
        }

        $position = null;

        foreach ($words as $word) {
            $at = mb_stripos($this->normalize($text), $word);

            if ($at !== false && ($position === null || $at < $position)) {
                $position = $at;
            }
        }

        $start = max(0, (int) $position - 50);
        $excerpt = mb_substr($text, $start, $length);

        if ($start > 0) {
            $excerpt = '…'.ltrim((string) preg_replace('/^\S*\s/u', '', $excerpt));
        }

        if ($start + $length < mb_strlen($text)) {
            $excerpt = rtrim((string) preg_replace('/\s\S*$/u', '', $excerpt)).'…';
        }

        return $excerpt;
    }

    /**
     * The text escaped, with every word of the query marked. A word typed
     * without its accents marks the letters it stands for.
     *
     * @param  list<string>  $words
     */
    public function highlight(string $text, array $words): string
    {
        if ($words === [] || $text === '') {
            return e($text);
        }

        $patterns = array_map(static fn (string $word): string => (string) preg_replace_callback(
            '/[aeiounc]/',
            static fn (array $letter): string => match ($letter[0]) {
                'a' => '[aàáâãäå]',
                'e' => '[eèéêë]',
                'i' => '[iìíîï]',
                'o' => '[oòóôõö]',
                'u' => '[uùúûü]',
                'n' => '[nñ]',
                'c' => '[cç]',
                default => $letter[0],
            },
            preg_quote($word, '/')
        ), $words);

        usort($patterns, static fn (string $a, string $b): int => strlen($b) <=> strlen($a));

        $pieces = preg_split('/('.implode('|', $patterns).')/iu', $text, -1, PREG_SPLIT_DELIM_CAPTURE);

        if ($pieces === false) {
            return e($text);
        }

        $html = '';

        foreach ($pieces as $index => $piece) {
            $html .= $index % 2 === 1 ? '<mark>'.e($piece).'</mark>' : e($piece);
        }

        return $html;
    }

    /**
     * @return list<string>
     */
    protected function words(string $query): array
    {
        return array_values(array_unique(array_filter(
            explode(' ', $this->normalize($query)),
            static fn (string $word): bool => $word !== ''
        )));
    }

    public function normalize(string $text): string
    {
        return mb_strtolower(Str::ascii($text));
    }

    /**
     * The ids a PRD carries: FR-001, NFR-002, J-003, Q-004, EP-001, US-001.
     *
     * @return list<string>
     */
    protected function ids(string $text): array
    {
        preg_match_all('/\b(?:FR|NFR|J|Q|EP|US|BUG|CR)-\d+\b/', $text, $matches);

        return array_slice(array_values(array_unique($matches[0])), 0, 1);
    }
}
