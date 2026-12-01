<?php

declare(strict_types=1);

namespace Larapilot\Console\Commands;

use Larapilot\Services\ConfigService;
use Larapilot\Services\DecisionService;
use Larapilot\Services\SpecService;
use Larapilot\Support\LarapilotCommand;
use Larapilot\Support\StoryBody;

/**
 * Answers one open question of a story: the box is ticked and the answer
 * written beside it, and — with the decision journal on — the answer is a
 * decision, so a later choice that contradicts it is flagged. A story with
 * no question left open can be planned.
 */
class SpecAnswerCommand extends LarapilotCommand
{
    protected $signature = 'larapilot:spec-answer
                            {code : Spec code, e.g. US-001}
                            {question : The question id, e.g. Q-1 or Q-003; #2 for the second of the list}
                            {--answer= : The answer, as the person gave it}
                            {--source=askquestion : chat or askquestion}
                            {--skill= : The skill that asked}';

    protected $description = 'Answer an open question of a story';

    public function handle(SpecService $specs, ConfigService $config, DecisionService $decisions): int
    {
        $code = (string) $this->argument('code');
        $question = trim((string) $this->argument('question'));
        $answer = trim((string) $this->option('answer'));

        if ($answer === '') {
            return $this->failure('E_INVALID_INPUT', 'An --answer is required.', $this->exitForCode('E_INVALID_INPUT'));
        }

        $spec = $specs->find($code);

        if ($spec === null) {
            return $this->failure('E_NOT_FOUND', "Spec {$code} not found.", $this->exitForCode('E_NOT_FOUND'));
        }

        $body = (string) ($spec['body'] ?? '');
        $asked = null;

        foreach (StoryBody::openQuestions($body) as $open) {
            if (strcasecmp($open['id'], $question) === 0) {
                $asked = $open;
            }
        }

        if ($asked === null) {
            return $this->failure(
                'E_NOT_FOUND',
                "Spec {$code} has no open question {$question}.",
                $this->exitForCode('E_NOT_FOUND'),
                'php artisan larapilot:spec-show '.$code.' lists the open questions under story.open_questions.'
            );
        }

        $specs->update($code, ['body' => StoryBody::answer($body, $asked['id'], $answer)]);

        $decision = null;

        if ($config->decisionLogEnabled()) {
            try {
                $decision = $decisions->log([
                    'topic' => "{$code} {$asked['id']}",
                    'label' => $asked['text'],
                    'question' => $asked['text'],
                    'value' => $answer,
                    'source' => (string) $this->option('source'),
                    'skill' => (string) $this->option('skill'),
                    'spec' => $code,
                ]);
            } catch (\InvalidArgumentException) {
                $decision = null;
            }
        }

        $left = StoryBody::openQuestions((string) ($specs->find($code)['body'] ?? ''));

        return $this->success('spec_answer', [
            'code' => $code,
            'question' => $asked['id'],
            'answer' => $answer,
            'decision' => $decision['id'] ?? null,
            'open_questions' => array_column($left, 'id'),
            'plannable' => $left === [],
        ]);
    }
}
