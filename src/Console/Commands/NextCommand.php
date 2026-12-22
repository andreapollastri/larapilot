<?php

declare(strict_types=1);

namespace Larapilot\Console\Commands;

use Larapilot\Services\NextStepService;
use Larapilot\Support\LarapilotCommand;

class NextCommand extends LarapilotCommand
{
    protected $signature = 'larapilot:next
                            {--human : Print a few plain lines instead of the JSON envelope}
                            {--session-start : As --human, for the session-start hook of an agent: reads its JSON on stdin}';

    protected $description = 'Where the work stands and what comes next: the story, its task, and the command that goes on';

    public function handle(NextStepService $next): int
    {
        $hook = (bool) $this->option('session-start');
        $step = $next->where();

        if ($hook) {
            // Nothing to say where Larapilot is not used yet.
            if (($step['state'] ?? '') === 'install') {
                return self::SUCCESS;
            }

            $this->line('Larapilot — where the work stands (from the workflow files; go on only when the user asks):');
        }

        if (! $hook && ! (bool) $this->option('human')) {
            return $this->success('next_step', $step);
        }

        foreach (self::lines($step) as $line) {
            $this->line($line);
        }

        if ($hook && $this->compacted()) {
            $this->line('The conversation was compacted: call larapilot:context with --fresh before going on with a skill, its rules are not in the summary.');
        }

        return self::SUCCESS;
    }

    /**
     * Whether the hook runs after a compaction: Claude Code says why the
     * session starts in the JSON it writes on stdin.
     */
    protected function compacted(): bool
    {
        if (! defined('STDIN') || stream_isatty(STDIN)) {
            return false;
        }

        // A caller that leaves the pipe open must not hang the session.
        $read = [STDIN];
        $none = null;

        if (stream_select($read, $none, $none, 1) !== 1) {
            return false;
        }

        $event = json_decode((string) fgets(STDIN, 1_048_576), true);

        return is_array($event) && ($event['source'] ?? null) === 'compact';
    }

    /**
     * The answer as a person reads it — and as a session hook hands it to an
     * agent, which is why it carries no colours and no table.
     *
     * @param  array<string, mixed>  $step
     * @return list<string>
     */
    public static function lines(array $step): array
    {
        $lines = [(string) $step['say']];
        $story = (array) ($step['story'] ?? []);

        if ($story !== []) {
            $lines[] = 'Story: '.implode(' · ', array_filter([
                trim(($story['code'] ?? '').' '.($story['title'] ?? '')),
                $story['status'] ?? null,
                isset($story['release']) ? 'v'.$story['release'] : null,
                isset($story['tasks']) ? $story['tasks']['done'].'/'.$story['tasks']['total'].' tasks' : null,
            ]));
        }

        if (isset($step['command'])) {
            $lines[] = 'Next: '.$step['command'];
        }

        if (isset($step['skill'])) {
            $lines[] = 'Skill: /'.$step['skill'].(isset($story['code']) ? ' '.$story['code'] : '');
        }

        if (isset($step['git'])) {
            $lines[] = 'Git: '.($step['git']['branch'] ?? 'no branch')
                .($step['git']['uncommitted'] > 0 ? ' · '.$step['git']['uncommitted'].' uncommitted '.($step['git']['uncommitted'] === 1 ? 'file' : 'files') : ' · clean');
        }

        if (isset($step['backlog'])) {
            $lines[] = 'Backlog: '.implode(' · ', array_map(
                static fn (string $status, int $count): string => $count.' '.$status,
                array_keys($step['backlog']),
                $step['backlog']
            ));
        }

        foreach ((array) ($step['attention'] ?? []) as $row) {
            $lines[] = 'Note: '.$row['say'];
        }

        return $lines;
    }
}
