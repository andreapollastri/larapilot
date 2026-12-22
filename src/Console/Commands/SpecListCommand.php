<?php

declare(strict_types=1);

namespace Larapilot\Console\Commands;

use Larapilot\Services\SpecService;
use Larapilot\Services\VersionService;
use Larapilot\Support\LarapilotCommand;

class SpecListCommand extends LarapilotCommand
{
    protected $signature = 'larapilot:spec-list
                            {--status= : Filter by workflow status}
                            {--release= : Filter by version: x.y.z, several comma-separated, or none}
                            {--open : Leave out the stories already done: they are counted in the summary}
                            {--limit= : List only the first N}
                            {--tldr : Add the TL;DR of each story — the story in a line}
                            {--full : Every field of every spec, bodies and status history included}';

    protected $description = 'List backlog specs and summary metadata';

    public function handle(SpecService $specs, VersionService $versions): int
    {
        $status = $this->option('status');
        $limit = $this->option('limit');

        if ($limit !== null && (! ctype_digit((string) $limit) || (int) $limit < 1)) {
            return $this->failure('E_INVALID_INPUT', '--limit takes a whole number, 1 or more.', $this->exitForCode('E_INVALID_INPUT'));
        }

        $asked = $versions->enabled() ? trim((string) ($this->option('release') ?? '')) : '';
        $limit = $limit === null ? null : (int) $limit;
        // A version is picked after the list is made: the limit counts its stories, not the backlog's.
        $data = $this->option('full')
            ? $specs->list($status)
            : $specs->overview($status, (bool) $this->option('tldr'), (bool) $this->option('open'), $asked === '' ? $limit : null);

        if (! $versions->enabled()) {
            return $this->success('spec_list', $data);
        }

        // Each spec says the version it targets.
        $assigned = $versions->assignments();
        $selected = $asked !== '' ? $versions->selection($asked) : [];

        if ($asked !== '' && $selected === []) {
            return $this->failure(
                'E_NOT_FOUND',
                "No version {$asked} in the release ledger.",
                $this->exitForCode('E_NOT_FOUND'),
                'List the versions with: php artisan larapilot:release-list'
            );
        }

        $items = [];

        foreach ($data['items'] as $item) {
            $item['release'] = $assigned[(string) ($item['code'] ?? '')] ?? null;

            if ($selected === [] || in_array($item['release'] ?? VersionService::NONE, $selected, true)) {
                $items[] = $item;
            }
        }

        $data['items'] = $asked !== '' && $limit !== null ? array_slice($items, 0, $limit) : $items;

        // The summary stays the backlog's: `last_code` numbers the next spec.
        if ($selected !== []) {
            $data['release'] = ['versions' => $selected, 'count' => count($items)];
        }

        return $this->success('spec_list', $data);
    }
}
