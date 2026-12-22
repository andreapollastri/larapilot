<?php

declare(strict_types=1);

namespace Larapilot\Services;

use Larapilot\Support\DotenvVariables;
use Larapilot\Support\StoryBody;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\PhpExecutableFinder;
use Symfony\Component\Process\Process;

/**
 * Proves a story against its acceptance criteria. The tests of the story
 * run as one Pest group named after it (`->group('US-001')`); each test
 * names the criterion it proves (`it('AC-2 refuses a wrong password')`).
 * The JUnit report becomes a table: criterion → tests → result. A
 * criterion proven by a benchmark or by a person needs its evidence file
 * under `{paths.test_results}/{code}/AC-n*.md`.
 *
 * The report is kept beside that evidence (`verify.json`, `verify.md`), and
 * `spec-review` reads it: a story whose criteria are numbered goes to
 * review only once every criterion is proven.
 */
class VerifyService
{
    public const DEFAULT_COMMAND = 'vendor/bin/pest --group={group} --log-junit={junit}';

    public function __construct(
        protected ConfigService $config,
        protected SpecService $specs,
    ) {}

    /**
     * Whether the tests run with the command Larapilot ships: one a project
     * wrote itself may choose the database on its own line.
     */
    public function runsDefaultCommand(): bool
    {
        return in_array(trim((string) config('larapilot.verify.command', '')), ['', self::DEFAULT_COMMAND], true);
    }

    public function directory(string $code): string
    {
        return rtrim((string) $this->config->setupInfo()['paths']['test_results'], '/').'/'.$code;
    }

    public function reportPath(string $code): string
    {
        return $this->directory($code).'/verify.json';
    }

    /**
     * The command that runs the tests of one story, its placeholders filled.
     */
    public function command(string $code, string $junit): string
    {
        $template = trim((string) config('larapilot.verify.command', '')) ?: self::DEFAULT_COMMAND;

        if ($template === self::DEFAULT_COMMAND) {
            $runner = ! is_file(base_path('vendor/bin/pest')) && is_file(base_path('vendor/bin/phpunit')) ? 'phpunit' : 'pest';

            // Through the PHP that runs this command: `vendor/bin/pest` is not
            // a program on Windows, and the `php` of the PATH may be another
            // version than the project's.
            $template = '{php} vendor/bin/'.$runner.' --group={group} --log-junit={junit}';
        }

        return strtr($template, [
            '{php}' => escapeshellarg($this->php()),
            '{group}' => escapeshellarg($code),
            '{junit}' => escapeshellarg($junit),
            '{code}' => escapeshellarg($code),
        ]);
    }

    /**
     * The PHP command line binary — also when this runs under a web SAPI
     * (the MCP server over HTTP), where `PHP_BINARY` is the FPM one.
     */
    protected function php(): string
    {
        $found = (new PhpExecutableFinder)->find(false);

        return is_string($found) && $found !== '' ? $found : 'php';
    }

    /**
     * Run the tests of the story (or read a JUnit report made elsewhere,
     * such as CI) and write the verification report.
     *
     * @return array<string, mixed>
     */
    public function verify(string $code, ?string $junit = null, int $timeout = 900): array
    {
        $spec = $this->specs->find($code);

        if ($spec === null) {
            throw new \RuntimeException("Spec {$code} not found.");
        }

        $criteria = StoryBody::criteria((string) ($spec['body'] ?? ''));
        $run = null;

        if ($junit === null) {
            $directory = $this->directory($code);

            if (! is_dir($directory)) {
                mkdir($directory, 0755, true);
            }

            $junit = $directory.'/junit.xml';

            if (is_file($junit)) {
                unlink($junit);
            }

            $command = $this->command($code, $junit);
            // Without the variables of `.env`: Laravel put them in this process,
            // and with them the tests would run on the development database.
            $process = Process::fromShellCommandline($command, base_path(), DotenvVariables::withheld(), null, $timeout > 0 ? $timeout : null);
            $started = microtime(true);
            $timedOut = false;

            try {
                $process->run();
            } catch (ProcessTimedOutException) {
                // A run cut short is a result, not a crash: the report says so.
                $timedOut = true;
            }

            $run = [
                'command' => $command,
                'exit_code' => $process->getExitCode(),
                'seconds' => round(microtime(true) - $started, 1),
                'timed_out' => $timedOut,
                'output_tail' => $this->tail($process->getOutput()."\n".$process->getErrorOutput()),
            ];
        }

        $cases = is_file($junit) ? $this->testCases((string) file_get_contents($junit)) : [];
        $report = $this->report($code, $criteria, $cases, $run, $junit);

        $this->write($code, $report);

        return $report;
    }

    /**
     * The last report written for the story, or null.
     *
     * @return array<string, mixed>|null
     */
    public function last(string $code): ?array
    {
        $path = $this->reportPath($code);

        if (! is_file($path)) {
            return null;
        }

        $report = json_decode((string) file_get_contents($path), true);

        return is_array($report) ? $report : null;
    }

    /**
     * Why the story cannot go to review yet, or null when it can: a story
     * with numbered criteria needs a report that proves every one of them,
     * written for the criteria the story has now.
     */
    public function reviewBlocker(string $code): ?string
    {
        $spec = $this->specs->find($code);
        $criteria = StoryBody::criteria((string) ($spec['body'] ?? ''));

        if (array_filter(array_column($criteria, 'id')) === []) {
            return null;
        }

        $report = $this->last($code);

        if ($report === null) {
            return "No verification yet: run php artisan larapilot:verify {$code}.";
        }

        if (($report['fingerprint'] ?? null) !== $this->fingerprint($criteria)) {
            return "The criteria changed since the last verification: run php artisan larapilot:verify {$code} again.";
        }

        if (($report['verified'] ?? false) !== true) {
            $open = array_map(
                static fn (array $row): string => $row['key'].' '.$row['result'],
                array_values(array_filter((array) ($report['criteria'] ?? []), static fn (array $row): bool => ! in_array($row['result'] ?? '', ['pass', 'evidence'], true)))
            );

            return 'Not every criterion is proven ('.implode(', ', $open).').';
        }

        return null;
    }

    /**
     * @param  list<array<string, mixed>>  $criteria
     * @param  list<array{name: string, class: string, file: string, status: string, time: float}>  $cases
     * @param  array<string, mixed>|null  $run
     * @return array<string, mixed>
     */
    public function report(string $code, array $criteria, array $cases, ?array $run, ?string $junit): array
    {
        $rows = [];
        $matched = [];
        $evidence = $this->evidence($code);

        foreach ($criteria as $criterion) {
            $key = (string) $criterion['key'];
            $tests = [];

            foreach ($cases as $index => $case) {
                if (preg_match('/(?<![\w-])'.preg_quote($key, '/').'(?![\w])/i', $case['name']) === 1) {
                    $tests[] = $case;
                    $matched[$index] = true;
                }
            }

            if ($criterion['verify'] === 'test') {
                $statuses = array_column($tests, 'status');
                $result = match (true) {
                    // A test this suite does not run — the frontend
                    // repository, a browser run — is proven by its evidence,
                    // like a benchmark. A test that ran always has the word.
                    $tests === [] => isset($evidence[$key]) ? 'evidence' : 'untested',
                    in_array('failed', $statuses, true) || in_array('error', $statuses, true) => 'fail',
                    in_array('passed', $statuses, true) => 'pass',
                    default => 'skipped',
                };
            } else {
                $result = isset($evidence[$key]) ? 'evidence' : 'missing';
            }

            $rows[] = [
                'key' => $key,
                'numbered' => $criterion['id'] !== null,
                'text' => $criterion['text'],
                'verify' => $criterion['verify'],
                'traces' => $criterion['traces'],
                'result' => $result,
                'tests' => array_map(static fn (array $case): array => [
                    'name' => $case['name'],
                    'status' => $case['status'],
                    'file' => $case['file'],
                ], $tests),
                'evidence' => $evidence[$key] ?? null,
            ];
        }

        $counts = array_count_values(array_column($rows, 'result'));
        $orphans = array_values(array_map(
            static fn (array $case): string => $case['name'],
            array_diff_key($cases, $matched)
        ));
        $failing = array_values(array_filter($cases, static fn (array $case): bool => in_array($case['status'], ['failed', 'error'], true)));

        return [
            'code' => $code,
            'at' => now()->toIso8601String(),
            'verified' => $rows !== [] && array_diff(array_column($rows, 'result'), ['pass', 'evidence']) === [] && $failing === [] && ($run['timed_out'] ?? false) !== true,
            'fingerprint' => $this->fingerprint($criteria),
            'counts' => [
                'criteria' => count($rows),
                'pass' => $counts['pass'] ?? 0,
                'fail' => $counts['fail'] ?? 0,
                'untested' => $counts['untested'] ?? 0,
                'skipped' => $counts['skipped'] ?? 0,
                'evidence' => $counts['evidence'] ?? 0,
                'missing' => $counts['missing'] ?? 0,
                'tests' => count($cases),
                'tests_failing' => count($failing),
            ],
            'criteria' => $rows,
            'tests_without_criterion' => $orphans,
            'junit' => $junit !== null ? $this->relative($junit) : null,
            'run' => $run,
        ];
    }

    /**
     * @return list<array{name: string, class: string, file: string, status: string, time: float}>
     */
    public function testCases(string $xml): array
    {
        if (trim($xml) === '') {
            return [];
        }

        $previous = libxml_use_internal_errors(true);
        $document = simplexml_load_string($xml);
        libxml_use_internal_errors($previous);

        if ($document === false) {
            return [];
        }

        $cases = [];

        foreach ($document->xpath('//testcase') ?: [] as $case) {
            $status = 'passed';

            if (isset($case->failure)) {
                $status = 'failed';
            } elseif (isset($case->error)) {
                $status = 'error';
            } elseif (isset($case->skipped)) {
                $status = 'skipped';
            }

            $cases[] = [
                'name' => (string) ($case['name'] ?? ''),
                'class' => (string) ($case['class'] ?? $case['classname'] ?? ''),
                'file' => $this->relative((string) ($case['file'] ?? '')),
                'status' => $status,
                'time' => (float) ($case['time'] ?? 0),
            ];
        }

        return $cases;
    }

    /**
     * @param  list<array<string, mixed>>  $criteria
     */
    public function fingerprint(array $criteria): string
    {
        return substr(sha1((string) json_encode(array_map(
            static fn (array $criterion): array => [$criterion['key'], $criterion['verify'], $criterion['text']],
            $criteria
        ))), 0, 12);
    }

    /**
     * A human-readable copy of the report, kept beside it.
     *
     * @param  array<string, mixed>  $report
     */
    public function markdown(array $report): string
    {
        $lines = [
            "# Verification — {$report['code']}",
            '',
            '- **Verified:** '.(($report['verified'] ?? false) ? 'yes' : 'no'),
            '- **At:** '.$report['at'],
            '- **Tests:** '.$report['counts']['tests'].' ('.$report['counts']['tests_failing'].' failing)',
        ];

        if (is_array($report['run'] ?? null)) {
            $lines[] = '- **Command:** `'.$report['run']['command'].'`';
        }

        $lines[] = '';
        $lines[] = '| Criterion | Verified by | Result | Tests / evidence |';
        $lines[] = '| --- | --- | --- | --- |';

        foreach ($report['criteria'] as $row) {
            $proof = $row['verify'] === 'test'
                ? implode('<br>', array_map(static fn (array $test): string => str_replace('|', '\|', $test['name']).' — '.$test['status'], $row['tests']))
                : (string) ($row['evidence'] ?? '');

            $lines[] = '| **'.$row['key'].'** '.str_replace('|', '\|', (string) $row['text']).' | '.$row['verify'].' | '.$row['result'].' | '.($proof !== '' ? $proof : '—').' |';
        }

        if ($report['tests_without_criterion'] !== []) {
            $lines[] = '';
            $lines[] = '**Tests that name no criterion:** '.count($report['tests_without_criterion']);
        }

        return implode("\n", $lines)."\n";
    }

    /**
     * @param  array<string, mixed>  $report
     */
    protected function write(string $code, array $report): void
    {
        $directory = $this->directory($code);

        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        file_put_contents($this->reportPath($code), json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n");
        file_put_contents($directory.'/verify.md', $this->markdown($report));
    }

    /**
     * Evidence files of the story, by criterion: `AC-3.md`, `AC-3-p95.md` …
     *
     * @return array<string, string>
     */
    protected function evidence(string $code): array
    {
        $files = [];

        foreach (glob($this->directory($code).'/AC-*') ?: [] as $path) {
            if (is_file($path) && preg_match('/^(AC-\d+[a-z]?)(?![\d])/i', basename($path), $match) === 1) {
                $files[strtoupper($match[1])] ??= $this->relative($path);
            }
        }

        return $files;
    }

    protected function relative(string $path): string
    {
        $root = rtrim(base_path(), '/').'/';

        return str_starts_with($path, $root) ? substr($path, strlen($root)) : $path;
    }

    protected function tail(string $output, int $lines = 25): string
    {
        $all = preg_split('/\R/', trim($output)) ?: [];

        return implode("\n", array_slice($all, -$lines));
    }
}
