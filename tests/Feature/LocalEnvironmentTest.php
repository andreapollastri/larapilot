<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;
use Larapilot\Services\ConfigService;
use Larapilot\Services\Mcp\McpCatalog;
use Larapilot\Services\Stack\LocalEnvironment;
use Larapilot\Services\Stack\VersionPins;

/**
 * The environment of a developer's machine as the tests make it up: the PHP
 * this process runs on, the variables it was given, the commands on PATH.
 *
 * @param  array<string, string>  $variables
 * @param  list<string>  $commands
 */
function localEnvironment(string $php = '/usr/bin/php', array $variables = [], array $commands = []): LocalEnvironment
{
    $environment = new class($php, $variables, $commands) extends LocalEnvironment
    {
        /**
         * @param  array<string, string>  $variables
         * @param  list<string>  $commands
         */
        public function __construct(private string $binary, private array $variables, private array $commands) {}

        protected function php(): string
        {
            return $this->binary;
        }

        protected function variable(string $name): ?string
        {
            return $this->variables[$name] ?? null;
        }

        protected function has(string $command): bool
        {
            return in_array($command, $this->commands, true);
        }
    };

    app()->instance(LocalEnvironment::class, $environment);

    return $environment;
}

/**
 * @param  array<string, string>  $files
 */
function projectWith(array $files): string
{
    $root = sys_get_temp_dir().'/larapilot-local-'.bin2hex(random_bytes(4));

    foreach ($files as $file => $content) {
        File::ensureDirectoryExists(dirname($root.'/'.$file));
        File::put($root.'/'.$file, $content);
    }

    return $root;
}

it('knows which environment runs this process', function (string $php, array $variables, ?string $expected): void {
    expect(localEnvironment($php, $variables)->running())->toBe($expected);
})->with([
    'nothing says' => ['/usr/bin/php8.4', [], null],
    'Sail' => ['/usr/bin/php8.4', ['LARAVEL_SAIL' => '1'], 'sail'],
    'DDEV' => ['/usr/bin/php8.4', ['IS_DDEV_PROJECT' => 'true'], 'ddev'],
    'Lando' => ['/usr/local/bin/php', ['LANDO' => 'ON'], 'lando'],
    'Lerd, in its container' => ['/usr/local/bin/php', ['LERD_SITE' => 'acme'], 'lerd'],
    'Yerd on macOS' => ['/Users/me/Library/Application Support/io.yerd.Yerd/php/php-8.4/bin/php', [], 'yerd'],
    'Yerd on Linux' => ['/home/me/.local/share/yerd/php/php-8.4/bin/php', [], 'yerd'],
    'Herd' => ['/Users/me/Library/Application Support/Herd/bin/php84', [], 'herd'],
]);

it('runs Artisan where the application runs', function (): void {
    $config = app(ConfigService::class);
    $yerd = '/home/me/.local/share/yerd/php/php-8.4/bin/php';

    localEnvironment();
    expect($config->artisanCommand())->toBe('php artisan')->and($config->agentPathsRelative())->toBeFalse();

    // In a container the agent is out on the host: paths of here are no use there.
    localEnvironment(variables: ['IS_DDEV_PROJECT' => 'true']);
    expect($config->artisanCommand())->toBe('ddev exec php artisan')->and($config->agentPathsRelative())->toBeTrue();

    localEnvironment(variables: ['LANDO' => 'ON']);
    expect($config->artisanCommand())->toBe('lando php artisan')->and($config->agentPathsRelative())->toBeTrue();

    // The bare php of Yerd is the default of the machine, not the one of the
    // site — but only a project that commits a .yerd.toml is its own.
    localEnvironment($yerd, commands: ['yerd']);
    expect($config->artisanCommand())->toBe('php artisan');

    File::put(base_path('.yerd.toml'), "php = \"8.4\"\n");

    try {
        expect($config->artisanCommand())->toBe('yerd exec php artisan')->and($config->agentPathsRelative())->toBeFalse();

        localEnvironment($yerd);
        expect($config->artisanCommand())->toBe('php artisan');

        config()->set('larapilot.artisan', 'docker compose exec app php artisan');
        expect($config->artisanCommand())->toBe('docker compose exec app php artisan')->and($config->agentPathsRelative())->toBeTrue();
    } finally {
        File::delete(base_path('.yerd.toml'));
    }
});

it('reads the versions the local environments pin', function (): void {
    $root = projectWith([
        '.yerd.toml' => "name = \"acme\"\nphp = \"8.4\"\nnode = \"22\"\n\n[services]\nmysql = \"8.4\"\nredis = \"*\"\n",
        '.lerd.yaml' => "php_version: \"8.3\"\nnode_version: \"22\"\nservices:\n  - mysql\n",
        '.ddev/config.yaml' => "name: acme\ntype: laravel\nphp_version: \"8.3\"\nnodejs_version: \"24\"\ndatabase:\n  type: mariadb\n  version: \"10.11\"\n",
        '.lando.yml' => "name: acme\nrecipe: laravel\nconfig:\n  php: '8.2'\n  database: postgres:16\n",
        'mise.toml' => "[tools]\nphp = \"8.4\"\nnode = \"24\"\n",
    ]);

    try {
        $pins = array_map(
            static fn (array $pin): string => $pin['file'].':'.$pin['line'].' '.$pin['kind'].' '.$pin['value'],
            app(VersionPins::class)->scan($root),
        );

        expect($pins)->toEqualCanonicalizing([
            '.yerd.toml:2 php 8.4', '.yerd.toml:3 node 22', '.yerd.toml:6 mysql 8.4',
            '.lerd.yaml:1 php 8.3', '.lerd.yaml:2 node 22',
            '.ddev/config.yaml:3 php 8.3', '.ddev/config.yaml:4 node 24', '.ddev/config.yaml:7 mariadb 10.11',
            '.lando.yml:4 php 8.2', '.lando.yml:5 pgsql 16',
            'mise.toml:2 php 8.4', 'mise.toml:3 node 24',
        ]);

        expect((new LocalEnvironment)->configured($root))->toBe(['yerd', 'lerd', 'ddev', 'lando']);
    } finally {
        File::deleteDirectory($root);
    }
});

it('says in the doctor what the application runs on, and offers its MCP server', function (): void {
    localEnvironment('/home/me/.local/share/yerd/php/php-8.4/bin/php');

    $this->artisan('larapilot:doctor')->expectsOutputToContain('"running":"yerd"');

    expect(McpCatalog::definition('yerd'))->toMatchArray(['transport' => 'stdio', 'command' => 'yerd', 'args' => ['mcp']])
        ->and(McpCatalog::definition('lerd'))->toMatchArray(['command' => 'lerd', 'args' => ['mcp']]);
});
