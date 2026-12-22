<?php

declare(strict_types=1);

namespace Larapilot\Services\Agent;

use Larapilot\Support\Ansi;

/**
 * A conversation written down as Markdown: what the person and the agent
 * said, and one line for each thing it did — to keep with a story, or to
 * hand to a colleague. The output of the tools stays out: it is long, and
 * it may hold what the project keeps to itself.
 */
class AgentTranscript
{
    public function __construct(
        protected AgentStore $store,
    ) {}

    /**
     * @param  array<string, mixed>  $conversation
     */
    public function markdown(array $conversation): string
    {
        $agent = AgentCatalog::get((string) $conversation['agent'])['label'];
        $blocks = ['# '.($conversation['title'] !== '' ? $conversation['title'] : 'Chat with '.$agent)];
        $blocks[] = $agent.($conversation['model'] !== '' ? ' · '.$conversation['model'] : '').' · '.substr((string) $conversation['created_at'], 0, 10);
        $steps = [];
        $offset = 0;

        do {
            $read = $this->store->read((string) $conversation['id'], $offset);
            $offset = $read['offset'];

            foreach ($read['events'] as $event) {
                if ($event['type'] === 'tool' && ! isset($event['parent']) && ! isset($event['partial'])) {
                    $summary = trim((string) preg_replace('/\s+/', ' ', (string) ($event['summary'] ?? '')));
                    $steps[] = '- '.($event['label'] ?? 'Tool').($summary !== '' ? ' '.$this->code(mb_substr($summary, 0, 200)) : '');

                    continue;
                }

                $said = $this->said($event, $agent);

                if ($said !== null) {
                    if ($steps !== []) {
                        $blocks[] = implode("\n", $steps);
                        $steps = [];
                    }

                    $blocks[] = $said;
                }
            }
        } while ($read['more']);

        if ($steps !== []) {
            $blocks[] = implode("\n", $steps);
        }

        return implode("\n\n", $blocks)."\n";
    }

    /**
     * @param  array<string, mixed>  $event
     */
    protected function said(array $event, string $agent): ?string
    {
        $text = is_string($event['text'] ?? null) ? trim(Ansi::strip($event['text'])) : '';

        switch ($event['type']) {
            case 'user':
                if (($event['quiet'] ?? false) === true) {
                    return null;
                }

                $files = array_map(fn (array $file): string => $this->code((string) ($file['label'] ?? '')), array_filter(is_array($event['files'] ?? null) ? $event['files'] : [], 'is_array'));

                return "## You\n\n".$text.($files !== [] ? "\n\nAttached: ".implode(', ', $files) : '');

            case 'text':
                return isset($event['parent']) || $text === '' ? null : "## {$agent}\n\n".$text;

            case 'answered':
                $answers = is_array($event['answers'] ?? null) ? $event['answers'] : [];

                return $answers === [] ? null : "## You\n\n".implode("\n", array_map(
                    static fn (string|int $question, mixed $answer): string => '- '.$question.' **'.(is_string($answer) ? $answer : '').'**',
                    array_keys($answers),
                    $answers
                ));

            case 'compact':
                return '*The conversation was summed up here to make room.*';

            case 'notice':
                return $text === '' ? null : '> '.str_replace("\n", "\n> ", $text);

            default:
                return null;
        }
    }

    /**
     * Text as Markdown code, with a fence longer than any it holds.
     */
    protected function code(string $text): string
    {
        preg_match_all('/`+/', $text, $ticks);
        $fence = str_repeat('`', max([0, ...array_map('strlen', $ticks[0])]) + 1);
        $space = strlen($fence) > 1 ? ' ' : '';

        return $fence.$space.$text.$space.$fence;
    }
}
