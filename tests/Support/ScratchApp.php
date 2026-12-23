<?php

declare(strict_types=1);

namespace Larapilot\Tests\Support;

use function Orchestra\Testbench\default_skeleton_path;

/**
 * The Laravel application the suite works in: a copy of the one Testbench
 * ships, for this process alone. The tests write into it — `.larapilot/`,
 * branches, `.env` — so two runs at the same time would undo each other's
 * work if they shared it, and what one left behind would reach the next.
 */
final class ScratchApp
{
    private static ?string $path = null;

    public static function path(): string
    {
        if (self::$path !== null) {
            return self::$path;
        }

        // The project takes its name from its folder: the one it has always had here.
        $home = sys_get_temp_dir().'/larapilot-tests/'.getmypid().'-'.bin2hex(random_bytes(3));
        $path = $home.'/laravel';

        self::copy((string) default_skeleton_path(), $path);

        // The process that made it removes it: a child forked by a test has the same handler.
        $owner = getmypid();
        register_shutdown_function(static function () use ($home, $owner): void {
            if (getmypid() === $owner) {
                self::remove($home);
            }
        });

        // Resolved: on macOS the folder for temporary files is behind a link,
        // and the paths the package works out are compared with this one.
        return self::$path = (string) realpath($path);
    }

    private static function copy(string $from, string $to): void
    {
        if (! is_dir($to)) {
            mkdir($to, 0755, true);
        }

        foreach (scandir($from) ?: [] as $item) {
            // What an older run may have left in the original, not part of it.
            if (in_array($item, ['.', '..', '.git', '.larapilot', '.env', '.ai', '.claude', '.cursor'], true)) {
                continue;
            }

            // A compiled view copied here would look newer than its source,
            // and the tests would read the page as it was.
            if (str_ends_with($from, '/storage/framework/views') && str_ends_with($item, '.php')) {
                continue;
            }

            is_dir("{$from}/{$item}") && ! is_link("{$from}/{$item}")
                ? self::copy("{$from}/{$item}", "{$to}/{$item}")
                : copy("{$from}/{$item}", "{$to}/{$item}");
        }
    }

    private static function remove(string $path): void
    {
        if (is_link($path) || is_file($path)) {
            @unlink($path);

            return;
        }

        foreach (is_dir($path) ? (scandir($path) ?: []) : [] as $item) {
            if ($item !== '.' && $item !== '..') {
                self::remove("{$path}/{$item}");
            }
        }

        @rmdir($path);
    }
}
