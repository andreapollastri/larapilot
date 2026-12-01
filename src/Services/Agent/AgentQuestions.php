<?php

declare(strict_types=1);

namespace Larapilot\Services\Agent;

/**
 * The questions an agent asks the person, as the chat draws them: one at a
 * time, each with its options and room for an answer of one's own.
 *
 * Claude Code asks through its `AskUserQuestion` tool, which waits for the
 * answer. Cursor and Codex have no such tool in their headless mode, so
 * they are told to end a reply with one fenced block —
 *
 *     ```larapilot-question
 *     {"questions":[{"header":"…","question":"…","options":[{"label":"…","description":"…"}]}]}
 *     ```
 *
 * — which the chat lifts out of the text and shows the same way; the
 * answer goes back as the next message.
 */
final class AgentQuestions
{
    public const FENCE = 'larapilot-question';

    /**
     * What an agent with no question tool is told, once, at the start of
     * its session.
     */
    public static function instructions(): string
    {
        return <<<'TEXT'
[Larapilot chat] You are working from the chat of the Larapilot dashboard, in the root of this project. The person reads your replies as Markdown and answers here.
When you need the person to choose before you can go on, end your reply with one fenced block like this, and stop:
```larapilot-question
{"questions":[{"header":"Short label","question":"The full question?","multiSelect":false,"options":[{"label":"First option","description":"What it means"},{"label":"Second option","description":"What it means"}]}]}
```
Valid JSON, one to four questions, two to four options each; the person can always write an answer of their own. The answers arrive as the next message. Ask in plain text when a choice of options does not fit.

TEXT;
    }

    /**
     * The questions of a tool call or of a block, kept to what the chat can draw.
     *
     * @return list<array{question: string, header: string, multiSelect: bool, options: list<array{label: string, description: string}>}>
     */
    public static function normalize(mixed $questions): array
    {
        $normalized = [];

        foreach (is_array($questions) ? $questions : [] as $question) {
            if (! is_array($question) || ! is_string($question['question'] ?? null) || trim($question['question']) === '') {
                continue;
            }

            $options = [];

            foreach (is_array($question['options'] ?? null) ? $question['options'] : [] as $option) {
                if (is_string($option) && trim($option) !== '') {
                    $option = ['label' => $option];
                }

                if (is_array($option) && is_string($option['label'] ?? null) && trim($option['label']) !== '') {
                    $options[] = [
                        'label' => mb_substr(trim($option['label']), 0, 200),
                        'description' => is_string($option['description'] ?? null) ? mb_substr(trim($option['description']), 0, 600) : '',
                    ];
                }
            }

            $normalized[] = [
                'question' => mb_substr(trim($question['question']), 0, 2000),
                'header' => is_string($question['header'] ?? null) ? mb_substr(trim($question['header']), 0, 60) : '',
                'multiSelect' => ($question['multiSelect'] ?? false) === true,
                'options' => array_slice($options, 0, 12),
            ];

            if (count($normalized) === 8) {
                break;
            }
        }

        return $normalized;
    }

    /**
     * A reply with its question block lifted out: the text that is left,
     * and the questions — none when the reply has no block, or not one
     * that reads.
     *
     * @return array{0: string, 1: list<array{question: string, header: string, multiSelect: bool, options: list<array{label: string, description: string}>}>}
     */
    public static function extract(string $text): array
    {
        if (preg_match('/^[ \t]*(`{3,}|~{3,})[ \t]*'.self::FENCE.'[ \t]*\R(.*?)\R[ \t]*\1[ \t]*$/ms', $text, $match, PREG_OFFSET_CAPTURE) !== 1) {
            return [$text, []];
        }

        $decoded = json_decode(trim($match[2][0]), true);
        $questions = self::normalize(is_array($decoded) ? ($decoded['questions'] ?? $decoded) : null);

        if ($questions === []) {
            return [$text, []];
        }

        return [trim(substr($text, 0, $match[0][1]).substr($text, $match[0][1] + strlen($match[0][0]))), $questions];
    }

    /**
     * The answers as the message an agent with no question tool reads.
     *
     * @param  list<array{question: string, header: string, multiSelect: bool, options: list<array{label: string, description: string}>}>  $questions
     * @param  array<string, string>  $answers  question → the label(s) chosen, or the person's own words
     */
    public static function message(array $questions, array $answers): string
    {
        $lines = [];

        foreach ($questions as $question) {
            $answer = trim($answers[$question['question']] ?? '');

            if ($answer !== '') {
                $lines[] = count($questions) === 1 ? $answer : '**'.($question['header'] !== '' ? $question['header'] : $question['question']).'** — '.$answer;
            }
        }

        return $lines === []
            ? 'I would rather not choose: go on with what you think is best, and tell me what you assumed.'
            : implode("\n", $lines);
    }

    /**
     * The answers a page sent — one per question, in their order — kept to
     * the questions asked and told by the text of each, as the agent reads them.
     *
     * @param  list<array{question: string, header: string, multiSelect: bool, options: list<array{label: string, description: string}>}>  $questions
     * @return array<string, string>
     */
    public static function answers(array $questions, mixed $given): array
    {
        $answers = [];

        foreach ($questions as $index => $question) {
            $answer = is_array($given) ? ($given[$index] ?? $given[$question['question']] ?? null) : null;

            if (is_array($answer)) {
                $answer = implode(', ', array_filter($answer, 'is_string'));
            }

            if (is_string($answer) && trim($answer) !== '') {
                $answers[$question['question']] = mb_substr(trim($answer), 0, 4000);
            }
        }

        return $answers;
    }
}
