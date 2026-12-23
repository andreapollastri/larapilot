<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Artisan;
use Larapilot\Services\TestDatabaseService;
use Larapilot\Services\VerifyService;
use Larapilot\Support\DotenvVariables;

/**
 * Write the files that say which database the tests use, for the length of
 * one test: `phpunit.xml`, `.env.testing`, and what `.env` puts in the
 * environment of the process, as Laravel does when it boots.
 *
 * @param  array<string, string|null>  $files  file → content
 * @param  array<string, string>  $loaded  the variables `.env` sets
 */
function withTestDatabase(array $files, array $loaded, Closure $callback): void
{
    $env = app()->environmentFilePath();
    $files[basename($env)] = implode("\n", array_map(static fn (string $name, string $value): string => "{$name}={$value}", array_keys($loaded), $loaded))."\n";
    $before = [];

    foreach ($files as $file => $content) {
        $path = base_path($file);
        $before[$path] = is_file($path) ? file_get_contents($path) : null;

        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }

        file_put_contents($path, (string) $content);
    }

    foreach ($loaded as $name => $value) {
        putenv("{$name}={$value}");
        $_ENV[$name] = $_SERVER[$name] = $value;
    }

    try {
        $callback();
    } finally {
        foreach ($before as $path => $content) {
            $content === null ? @unlink($path) : file_put_contents($path, $content);
        }

        foreach (array_keys($loaded) as $name) {
            putenv($name);
            unset($_ENV[$name], $_SERVER[$name]);
        }
    }
}

function phpunitXml(string $php = ''): string
{
    return '<?xml version="1.0"?><phpunit><php><env name="APP_ENV" value="testing"/>'.$php.'</php></phpunit>';
}

const RESETTING_TEST = <<<'PHP'
<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('AC-1 opens the dashboard')->group('US-001');
PHP;

const DEVELOPMENT = ['APP_ENV' => 'local', 'DB_CONNECTION' => 'mysql', 'DB_DATABASE' => 'shop'];

it('starts the tests of a story without the variables of .env', function (): void {
    $this->artisan('larapilot:install')->assertSuccessful();
    addSpec();

    $script = base_path('.larapilot/tmp-env.php');
    file_put_contents($script, '<?php echo json_encode(["env" => getenv("APP_ENV"), "database" => getenv("DB_DATABASE"), "job" => getenv("DB_PASSWORD"), "path" => getenv("PATH") !== false]);');
    config()->set('larapilot.verify.command', escapeshellarg(PHP_BINARY).' '.escapeshellarg($script));

    withTestDatabase([], [...DEVELOPMENT, 'DB_PASSWORD' => 'from-dotenv'], function (): void {
        // The shell, or the CI job, set this one: it is not what .env says.
        putenv('DB_PASSWORD=from-the-job');
        $_ENV['DB_PASSWORD'] = $_SERVER['DB_PASSWORD'] = 'from-the-job';

        $report = app(VerifyService::class)->verify('US-001');

        expect(json_decode($report['run']['output_tail'], true))->toBe([
            'env' => false,
            'database' => false,
            'job' => 'from-the-job',
            'path' => true,
        ]);
    });
});

it('starts a run hook without the variables of .env', function (): void {
    $this->artisan('larapilot:install')->assertSuccessful();
    enableHooks();
    addSpec();
    planSpec();
    $this->artisan('larapilot:spec-start', ['code' => 'US-001'])->assertSuccessful();
    writeHooks(['task.done' => ['before' => [['run' => 'printf "%s|%s" "${DB_DATABASE:-none}" "$LARAPILOT_HOOK_TASK" > .larapilot/hook-env.txt']]]]);

    withTestDatabase([], DEVELOPMENT, function (): void {
        [$exit] = hookCall('larapilot:task-done', ['code' => 'US-001', 'taskId' => 'TASK-01']);

        expect($exit)->toBe(0)
            ->and((string) file_get_contents(base_path('.larapilot/hook-env.txt')))->toBe('none|TASK-01');
    });
});

it('takes a value .env writes with another variable for its own', function (): void {
    withTestDatabase([], ['APP_NAME' => 'shop', 'DB_CONNECTION' => 'mysql'], function (): void {
        file_put_contents(app()->environmentFilePath(), "APP_NAME=shop\nDB_DATABASE=\"\${APP_NAME}_dev\"\n");
        putenv('DB_DATABASE=shop_dev');
        $_ENV['DB_DATABASE'] = $_SERVER['DB_DATABASE'] = 'shop_dev';

        try {
            expect(DotenvVariables::withheld())->toMatchArray(['APP_NAME' => false, 'DB_DATABASE' => false])
                ->and(DotenvVariables::outside('DB_DATABASE'))->toBeNull();
        } finally {
            putenv('DB_DATABASE');
            unset($_ENV['DB_DATABASE'], $_SERVER['DB_DATABASE']);
        }
    });
});

it('refuses to verify a story when its tests would empty the development database', function (): void {
    $this->artisan('larapilot:install')->assertSuccessful();
    addSpec();

    withTestDatabase(['phpunit.xml' => phpunitXml('<!-- <env name="DB_CONNECTION" value="sqlite"/> -->'), 'tests/Feature/LoginTest.php' => RESETTING_TEST], DEVELOPMENT, function (): void {
        expect(Artisan::call('larapilot:verify', ['code' => 'US-001']))->toBe(4);

        $error = json_decode(Artisan::output(), true)['error'];

        expect($error['code'])->toBe('E_PRECONDITION')
            ->and($error['message'])->toContain('would empty the development database (shop)', 'tests/Feature/LoginTest.php', 'phpunit.xml names none')
            ->and($error['hint'])->toContain('<env name="DB_DATABASE" value=":memory:"/>', '--shared-database')
            ->and($error['details']['test_database']['resets'])->toBe(['tests/Feature/LoginTest.php'])
            ->and(app(VerifyService::class)->last('US-001'))->toBeNull();

        // A report made elsewhere is read: nothing is started here.
        $junit = junitReport(['it AC-1 opens the dashboard' => 'passed']);
        Artisan::call('larapilot:verify', ['code' => 'US-001', '--junit' => $junit]);
        expect(Artisan::output())->not->toContain('would empty');

        Artisan::call('larapilot:doctor');
        expect(json_decode(Artisan::output(), true)['data']['test_database'])->toMatchArray(['isolated' => false, 'database' => 'shop']);
        $this->artisan('larapilot:doctor', ['--human' => true])->expectsOutputToContain('would empty the development database');
    });
});

it('knows a database of the tests from the one of .env', function (array $files, array $loaded, bool $isolated, ?string $by): void {
    withTestDatabase($files, $loaded, function () use ($isolated, $by): void {
        expect(app(TestDatabaseService::class)->inspect())->toMatchArray(['isolated' => $isolated, 'by' => $by]);
    });
})->with([
    'sqlite in memory' => [['phpunit.xml' => phpunitXml('<env name="DB_CONNECTION" value="sqlite"/><env name="DB_DATABASE" value=":memory:"/>')], DEVELOPMENT, true, 'phpunit.xml'],
    'another database' => [['phpunit.xml' => phpunitXml('<server name="DB_DATABASE" value="shop_test"/>')], DEVELOPMENT, true, 'phpunit.xml'],
    'the same database, spelled out' => [['phpunit.xml' => phpunitXml('<env name="DB_DATABASE" value="shop"/>')], DEVELOPMENT, false, null],
    '.env.testing' => [['phpunit.xml' => phpunitXml(), '.env.testing' => "DB_CONNECTION=mysql\nDB_DATABASE=shop_test\n"], DEVELOPMENT, true, '.env.testing'],
    'a copy of .env' => [['phpunit.xml' => phpunitXml(), '.env.testing' => "DB_CONNECTION=mysql\nDB_DATABASE=shop\n"], DEVELOPMENT, false, null],
    'in memory, but a URL wins' => [['phpunit.xml' => phpunitXml('<env name="DB_DATABASE" value=":memory:"/>')], ['DB_CONNECTION' => 'mysql', 'DB_URL' => 'mysql://root:secret@db/shop'], false, null],
    'in memory, the URL emptied' => [['phpunit.xml' => phpunitXml('<env name="DB_URL" value=""/><env name="DB_DATABASE" value=":memory:"/>')], ['DB_CONNECTION' => 'mysql', 'DB_URL' => 'mysql://root:secret@db/shop'], true, 'phpunit.xml'],
    'nothing at all' => [['phpunit.xml' => phpunitXml()], DEVELOPMENT, false, null],
]);

it('does not take a commented trait or an import alone for a test that resets', function (): void {
    withTestDatabase([
        'tests/Pest.php' => "<?php\n\nuses(Tests\\TestCase::class)\n    // ->use(Illuminate\\Foundation\\Testing\\RefreshDatabase::class)\n    ->in('Feature');\n",
        'tests/Feature/ImportOnlyTest.php' => "<?php\n\n/* RefreshDatabase is not used. */\nuse Illuminate\\Foundation\\Testing\\RefreshDatabase;\n\nit('works');\n",
    ], DEVELOPMENT, function (): void {
        $database = app(TestDatabaseService::class);

        expect($database->resetting())->toBe([])
            ->and($database->inspect()['isolated'])->toBeFalse()
            // Nothing empties it: the tests may run.
            ->and($database->danger())->toBeNull();
    });
});

it('never prints the address of the database', function (): void {
    withTestDatabase(['phpunit.xml' => phpunitXml(), 'tests/Feature/LoginTest.php' => RESETTING_TEST], ['DB_CONNECTION' => 'mysql', 'DB_URL' => 'mysql://root:hunter2@db/shop'], function (): void {
        $danger = app(TestDatabaseService::class)->danger();

        expect($danger['database'])->toBe('the one of DB_URL')
            ->and(json_encode($danger))->not->toContain('hunter2');
    });
});

it('knows that a cached configuration leaves phpunit.xml unread', function (): void {
    withTestDatabase(['phpunit.xml' => phpunitXml('<env name="DB_DATABASE" value=":memory:"/>'), 'tests/Feature/LoginTest.php' => RESETTING_TEST], DEVELOPMENT, function (): void {
        $cached = app()->getCachedConfigPath();
        file_put_contents($cached, '<?php return [];');

        try {
            expect(app(TestDatabaseService::class)->danger()['hint'])->toBe('Run php artisan config:clear.');
        } finally {
            unlink($cached);
        }
    });
});
