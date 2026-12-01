<?php

declare(strict_types=1);

namespace Larapilot\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Larapilot\Services\SearchService;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
class SearchTool extends Tool
{
    protected string $description = 'Search everything Larapilot keeps: stories, plan tasks, PRD sections, decisions, versions, documents under .larapilot/docs and research, mockups, inception, skills, settings. Every word must be found; a code (US-012, TASK-03, FR-004) comes first.';

    public function __construct(protected SearchService $search) {}

    public function handle(Request $request): Response
    {
        $query = trim($request->string('query')->toString());

        if (mb_strlen($query) < 2) {
            return Response::error('Search for at least two characters.');
        }

        $in = $request->string('in')->toString();
        $only = $in !== '' && array_key_exists($in, SearchService::GROUPS) ? [$in] : null;
        $results = $this->search->search($query, null, 5, $only);

        return Response::json([
            'query' => $results['query'],
            'total' => $results['total'],
            'groups' => array_map(static fn (array $group): array => [
                'group' => $group['key'],
                'total' => $group['total'],
                'results' => array_map(static fn (array $result): array => [
                    'title' => $result['title'],
                    'where' => $result['meta'],
                    'snippet' => $result['snippet'],
                ], $group['results']),
            ], $results['groups']),
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string()->description('Words to find, or a code such as US-012, TASK-03, FR-004')->required(),
            'in' => $schema->string()->description('Only one group: '.implode(', ', array_keys(SearchService::GROUPS))),
        ];
    }
}
