<?php

declare(strict_types=1);

/**
 * The whole suite, in several processes: php tools/test.php [processes] [--filter=…]
 *
 * Every process has a scratch application of its own (tests/Support/ScratchApp.php),
 * so the files can be shared out. What fails is printed whole; the rest is one line each.
 */

use Symfony\Component\Process\Process;

require __DIR__.'/../vendor/autoload.php';

$root = dirname(__DIR__);
$arguments = array_slice($argv, 1);
$processes = isset($arguments[0]) && ctype_digit($arguments[0]) ? max(1, (int) array_shift($arguments)) : 4;
$files = [];

foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/tests', FilesystemIterator::SKIP_DOTS)) as $file) {
    if (str_ends_with($file->getFilename(), 'Test.php')) {
        $files[substr($file->getPathname(), strlen($root) + 1)] = $file->getSize();
    }
}

// The largest first, each to the share with the least so far.
arsort($files);
$shares = array_fill(0, min($processes, count($files)), ['size' => 0, 'files' => []]);

foreach ($files as $file => $size) {
    $least = array_search(min(array_column($shares, 'size')), array_column($shares, 'size'), true);
    $shares[$least]['size'] += $size;
    $shares[$least]['files'][] = $file;
}

$started = microtime(true);
$running = [];

foreach ($shares as $index => $share) {
    $running[$index] = new Process([PHP_BINARY, 'vendor/bin/pest', '--colors=never', ...$arguments, ...$share['files']], $root, null, null, null);
    $running[$index]->start();
}

$failed = false;

while ($running !== []) {
    foreach ($running as $index => $process) {
        if ($process->isRunning()) {
            continue;
        }

        unset($running[$index]);
        $output = $process->getOutput().$process->getErrorOutput();
        // A share the filter leaves empty is not a failure.
        $empty = str_contains($output, 'No tests found');
        $ok = $process->isSuccessful() || $empty;
        $failed = $failed || ! $ok;

        if (! $ok) {
            echo $output, PHP_EOL;
        }

        preg_match('/Tests:.*/', $output, $total);
        printf("%s share %d of %d — %s\n", $ok ? '✓' : '✗', $index + 1, count($shares), $empty ? 'nothing to run' : ($total[0] ?? 'no summary'));
    }

    usleep(50_000);
}

printf("%s in %.1fs\n", $failed ? 'Failed' : 'Passed', microtime(true) - $started);

exit($failed ? 1 : 0);
