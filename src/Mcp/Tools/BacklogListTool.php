<?php

declare(strict_types=1);

namespace Larapilot\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Larapilot\Services\SpecService;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
class BacklogListTool extends Tool
{
    protected string $description = 'List Larapilot backlog specs with optional status filter. Returns spec codes, titles, priorities, workflow status, and the PRD ids each spec cites — never the bodies: read one spec with the spec tool.';

    public function __construct(protected SpecService $specs) {}

    public function handle(Request $request): Response
    {
        $status = $request->string('status')->toString() ?: null;
        $limit = $request->integer('limit');
        $data = $this->specs->overview($status, $request->boolean('tldr'), $request->boolean('open'), $limit > 0 ? $limit : null);

        return Response::json($data);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'status' => $schema->string()->description('Optional workflow status filter (TODO, PLANNED, etc.)'),
            'open' => $schema->boolean()->description('Leave out the stories already done: they are counted in the summary'),
            'tldr' => $schema->boolean()->description('Add each story in one line'),
            'limit' => $schema->integer()->description('List only the first N stories'),
        ];
    }
}
