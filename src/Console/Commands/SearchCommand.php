<?php

declare(strict_types=1);

namespace Larapilot\Console\Commands;

use Larapilot\Services\SearchService;
use Larapilot\Support\LarapilotCommand;

/**
 * Searches everything Larapilot keeps — stories, tasks, the PRD, decisions,
 * versions, documents, mockups, the inception, skills, settings — the
 * search of the dashboard, for an agent or a terminal.
 */
class SearchCommand extends LarapilotCommand
{
    protected $signature = 'larapilot:search
                            {query* : Words to find, all of them; a code (US-012, TASK-03, FR-004) comes first}
                            {--in= : One group: stories, tasks, prd, decisions, versions, documents, mockups, inception, skills, settings}
                            {--limit=5 : Results per group}';

    protected $description = 'Search stories, tasks, the PRD, decisions, versions, documents, and more';

    public function handle(SearchService $search): int
    {
        $query = trim(implode(' ', (array) $this->argument('query')));
        $in = $this->option('in');
        $only = null;

        if (is_string($in) && $in !== '') {
            if (! array_key_exists($in, SearchService::GROUPS)) {
                return $this->failure('E_INVALID_INPUT', "Unknown group {$in}.", $this->exitForCode('E_INVALID_INPUT'), 'One of: '.implode(', ', array_keys(SearchService::GROUPS)).'.');
            }

            $only = [$in];
        }

        if (mb_strlen($query) < 2) {
            return $this->failure('E_INVALID_INPUT', 'Search for at least two characters.', $this->exitForCode('E_INVALID_INPUT'));
        }

        $results = $search->search($query, null, max(1, min(50, (int) $this->option('limit'))), $only);

        return $this->success('search_results', [
            'query' => $results['query'],
            'total' => $results['total'],
            'groups' => array_map(static fn (array $group): array => [
                'group' => $group['key'],
                'total' => $group['total'],
                'results' => array_map(static fn (array $result): array => array_filter([
                    'title' => $result['title'],
                    'where' => $result['meta'],
                    'snippet' => $result['snippet'],
                    'url' => $result['url'],
                ], static fn (string $value): bool => $value !== ''), $group['results']),
            ], $results['groups']),
        ]);
    }
}
