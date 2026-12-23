<?php

declare(strict_types=1);

namespace Larapilot\Console\Commands;

use Larapilot\Services\SpecService;
use Larapilot\Services\TestDatabaseService;
use Larapilot\Services\VerifyService;
use Larapilot\Support\LarapilotCommand;

/**
 * Runs the tests of one story and says, criterion by criterion, what is
 * proven: `pest --group=US-XXX --log-junit`, each test matched to the
 * `AC-n` its name carries; benchmarks and manual checks by their evidence
 * file. The report is what `spec-review` reads.
 */
class VerifyCommand extends LarapilotCommand
{
    protected $signature = 'larapilot:verify
                            {code : Spec code, e.g. US-001}
                            {--junit= : Read this JUnit report (from CI) instead of running the tests}
                            {--timeout=900 : Seconds the test run may take; 0 for no limit}
                            {--shared-database : Run the tests even though they would empty the development database}';

    protected $description = 'Prove a story against its acceptance criteria';

    public function handle(VerifyService $verify, SpecService $specs, TestDatabaseService $database): int
    {
        $code = (string) $this->argument('code');

        if ($specs->find($code) === null) {
            return $this->failure('E_NOT_FOUND', "Spec {$code} not found.", $this->exitForCode('E_NOT_FOUND'));
        }

        $junit = $this->option('junit');

        if (is_string($junit) && $junit !== '' && ! is_file($junit)) {
            return $this->failure('E_INVALID_INPUT', "No JUnit report at {$junit}.", $this->exitForCode('E_INVALID_INPUT'));
        }

        // A story is verified many times a day, often by an agent: a run that
        // empties the database somebody works on is refused before it starts.
        $danger = ($junit === null || $junit === '') && $verify->runsDefaultCommand() && ! (bool) $this->option('shared-database')
            ? $database->danger()
            : null;

        if ($danger !== null) {
            return $this->failure(
                'E_PRECONDITION',
                $danger['message'],
                $this->exitForCode('E_PRECONDITION'),
                $danger['hint'].' --shared-database runs them anyway: only with the yes of whoever works on that database.',
                ['test_database' => ['database' => $danger['database'], 'resets' => $danger['resets']]]
            );
        }

        $report = $verify->verify($code, is_string($junit) && $junit !== '' ? $junit : null, max(0, (int) $this->option('timeout')));

        $data = [
            'code' => $code,
            'verified' => $report['verified'],
            'counts' => $report['counts'],
            'criteria' => array_map(static fn (array $row): array => array_filter([
                'key' => $row['key'],
                'verify' => $row['verify'],
                'result' => $row['result'],
                'tests' => array_map(static fn (array $test): string => $test['name'].' — '.$test['status'], $row['tests']),
                'evidence' => $row['evidence'],
            ], static fn (mixed $value): bool => $value !== null && $value !== []), $report['criteria']),
            'tests_without_criterion' => count($report['tests_without_criterion']),
            'report' => $verify->directory($code).'/verify.md',
        ];

        if ($report['counts']['criteria'] === 0) {
            return $this->failure(
                'E_PRECONDITION',
                "Spec {$code} has no acceptance criteria to verify.",
                $this->exitForCode('E_PRECONDITION'),
                'Write them under **Acceptance Criteria** as numbered EARS lines (/larapilot-spec).',
                $data
            );
        }

        if (! $report['verified']) {
            $hints = [];

            if (($report['run']['timed_out'] ?? false) === true) {
                $hints[] = 'The test run was stopped at the timeout: pass --timeout= with more seconds (0 for no limit).';
            } elseif ($report['counts']['tests'] === 0 && is_array($report['run'] ?? null) && ($report['run']['exit_code'] ?? 0) !== 0) {
                // No report at all: the runner did not start, or crashed. Its last lines say why.
                $hints[] = 'The test command wrote no report (exit '.$report['run']['exit_code'].'): '.trim((string) preg_replace('/\s+/', ' ', mb_substr((string) ($report['run']['output_tail'] ?? ''), -400)));
            }

            if ($report['counts']['tests'] === 0) {
                $hints[] = "No test ran in the group {$code}: tag the story's tests ->group('{$code}') and name each after its criterion, it('AC-1 …').";
            }

            if ($report['counts']['untested'] > 0) {
                $hints[] = 'Every verify: test criterion needs a test whose name carries its id — or, when its test runs outside this suite (the frontend repository, a browser run), its evidence: '.$verify->directory($code).'/AC-n.md (the command, where it ran, the result).';
            }

            if ($report['counts']['missing'] > 0) {
                $hints[] = 'A benchmark or manual criterion needs its evidence: '.$verify->directory($code).'/AC-n.md (what was measured or checked, by whom, when, the result).';
            }

            if ($report['counts']['tests_failing'] > 0) {
                $hints[] = $report['counts']['tests_failing'].' test(s) of the story fail.';
            }

            return $this->failure(
                'E_PRECONDITION',
                "Spec {$code} is not verified.",
                $this->exitForCode('E_PRECONDITION'),
                implode(' ', $hints),
                $data
            );
        }

        return $this->success('verify_result', $data);
    }
}
