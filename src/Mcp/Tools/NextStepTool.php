<?php

declare(strict_types=1);

namespace Larapilot\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Larapilot\Services\NextStepService;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[IsReadOnly]
class NextStepTool extends Tool
{
    protected string $description = 'Where the Larapilot work stands and what comes next: the story in progress, its next task, the command and the skill that go on, uncommitted files, and what waits for a person. Call it first when a session opens or the user says "go on".';

    public function __construct(protected NextStepService $next) {}

    public function handle(Request $request): Response
    {
        return Response::json($this->next->where());
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [];
    }
}
