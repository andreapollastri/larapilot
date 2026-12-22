<?php

declare(strict_types=1);

namespace Larapilot\Services\Agent;

use Illuminate\Http\UploadedFile;
use InvalidArgumentException;
use Larapilot\Services\ConfigService;
use Symfony\Component\Finder\Finder;
use Symfony\Component\Process\Process;

/**
 * The files of the chat: what the person attaches to a message, the
 * pictures an agent looked at, and the files of the project an `@` offers.
 *
 * An attachment waits in `.larapilot/agent/uploads/` until its message is
 * sent, then lives in the folder of the conversation — inside the project,
 * where an agent may read it, and out of Git like the rest of the chat.
 */
class AgentFiles
{
    /** The largest attachment, in bytes. */
    public const LIMIT = 10_485_760;

    /** The most files one message carries. */
    public const PER_MESSAGE = 10;

    /** The largest picture handed to the model itself, in bytes: a larger one is named by its path. */
    public const INLINE_LIMIT = 3_750_000;

    /** Seconds an attachment waits for its message. */
    protected const UNSENT = 86_400;

    /** @var array<string, string> */
    protected const IMAGES = ['png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'gif' => 'image/gif', 'webp' => 'image/webp'];

    /** What a folder that is not a repository is searched without. */
    protected const SKIPPED = ['vendor', 'node_modules', 'storage', 'public/build', 'bootstrap/cache', 'var'];

    public function __construct(
        protected AgentSettings $settings,
        protected AgentStore $store,
        protected ConfigService $config,
    ) {}

    /**
     * Keep a file the person attached, until its message is sent.
     *
     * @return array{name: string, label: string, image: bool, size: int}
     */
    public function upload(UploadedFile $file): array
    {
        if (! $file->isValid()) {
            throw new InvalidArgumentException('The file did not arrive whole: '.$file->getErrorMessage());
        }

        if ((int) $file->getSize() > self::LIMIT) {
            throw new InvalidArgumentException('Attach files of up to '.intdiv(self::LIMIT, 1_048_576).' MB. The agent reads a larger one from the project.');
        }

        $label = $this->label($file->getClientOriginalName());
        $name = bin2hex(random_bytes(6)).'-'.$label;
        $directory = $this->uploads();

        if (! is_dir($directory)) {
            mkdir($directory, 0700, true);
        }

        $this->settings->ignore();
        $this->sweep($directory);
        $file->move($directory, $name);

        return $this->describe($directory.'/'.$name);
    }

    /**
     * Move what was attached to a message into its conversation.
     *
     * @return list<array{name: string, label: string, image: bool, size: int}>
     */
    public function claim(string $conversation, mixed $names): array
    {
        $claimed = [];

        foreach (array_slice(is_array($names) ? $names : [], 0, self::PER_MESSAGE) as $name) {
            if (! is_string($name) || ! $this->named($name) || ! is_file($this->uploads().'/'.$name)) {
                continue;
            }

            $directory = $this->directory($conversation);

            if (! is_dir($directory)) {
                mkdir($directory, 0700, true);
            }

            if (@rename($this->uploads().'/'.$name, $directory.'/'.$name)) {
                $claimed[] = $this->describe($directory.'/'.$name);
            }
        }

        return $claimed;
    }

    /**
     * Keep a picture a tool of the agent gave back.
     *
     * @param  array{media_type: string, data: string}  $image
     */
    public function keep(string $conversation, array $image): ?string
    {
        $extension = array_search($image['media_type'], self::IMAGES, true);
        $data = base64_decode($image['data'], true);

        if (! is_string($extension) || $data === false || strlen($data) > self::LIMIT) {
            return null;
        }

        $directory = $this->directory($conversation);

        if (! is_dir($directory)) {
            mkdir($directory, 0700, true);
        }

        // The same picture read twice is kept once.
        $name = substr(sha1($data), 0, 12).'-image.'.$extension;

        if (! is_file($directory.'/'.$name)) {
            file_put_contents($directory.'/'.$name, $data);
        }

        return $name;
    }

    /**
     * The path of a file of a conversation, or null when it has no such file.
     */
    public function path(string $conversation, string $name): ?string
    {
        if (! AgentStore::valid($conversation) || ! $this->named($name)) {
            return null;
        }

        $path = $this->directory($conversation).'/'.$name;

        return is_file($path) && ! is_link($path) ? $path : null;
    }

    /**
     * The type a file is served as: a picture as itself, anything else as
     * plain text — never as a page.
     */
    public function type(string $name): string
    {
        return self::IMAGES[strtolower(pathinfo($name, PATHINFO_EXTENSION))] ?? 'text/plain; charset=UTF-8';
    }

    /**
     * What is attached to a message, for an agent: a picture as it is for
     * one that takes pictures, a path for the rest.
     *
     * @param  list<array{name: string, label: string, image: bool, size: int}>  $files
     * @return array{note: string, images: list<array{media_type: string, data: string}>}
     */
    public function forAgent(string $conversation, array $files, bool $pictures): array
    {
        $images = [];
        $paths = [];

        foreach ($files as $file) {
            $path = $this->path($conversation, $file['name']);

            if ($path === null) {
                continue;
            }

            if ($pictures && $file['image'] && $file['size'] <= self::INLINE_LIMIT) {
                $images[] = ['media_type' => $this->type($file['name']), 'data' => base64_encode((string) file_get_contents($path))];
            }

            $paths[] = '- '.$this->config->relativePath($path);
        }

        return [
            'note' => $paths === [] ? '' : "\n\nAttached to this message:\n".implode("\n", $paths),
            'images' => $images,
        ];
    }

    /**
     * The files of the project whose path matches what was typed after an
     * `@`, the closest first.
     *
     * @return list<string>
     */
    public function search(string $needle, int $limit = 20): array
    {
        $needle = strtolower(trim($needle));
        $scored = [];

        foreach ($this->project() as $path) {
            $score = $this->score(strtolower($path), $needle);

            if ($score !== null) {
                $scored[$path] = $score;
            }
        }

        // The same score keeps the shorter path first: the file rather than one deep below.
        uksort($scored, static fn (string $a, string $b): int => [$scored[$a], strlen($a), $a] <=> [$scored[$b], strlen($b), $b]);

        return array_slice(array_keys($scored), 0, $limit);
    }

    /**
     * How far a path is from what was typed: 0 its name, then the start of
     * its name, a part of it, a part of the path, its letters in order —
     * null when it is something else.
     */
    protected function score(string $path, string $needle): ?int
    {
        if ($needle === '') {
            return substr_count($path, '/');
        }

        $name = basename($path);

        if ($name === $needle || pathinfo($name, PATHINFO_FILENAME) === $needle) {
            return 0;
        }

        if (str_starts_with($name, $needle)) {
            return 1;
        }

        if (str_contains($name, $needle)) {
            return 2;
        }

        if (str_contains($path, $needle)) {
            return 3;
        }

        $at = 0;

        foreach (str_split($needle) as $letter) {
            $found = strpos($path, $letter, $at);

            if ($found === false) {
                return null;
            }

            $at = $found + 1;
        }

        return 4;
    }

    /**
     * Every file of the project a person would name: what Git knows of, new
     * files included and ignored ones left out.
     *
     * @return list<string>
     */
    protected function project(): array
    {
        $root = $this->config->projectRoot();
        $process = new Process(['git', '-C', $root, 'ls-files', '--cached', '--others', '--exclude-standard', '-z'], null, ['GIT_OPTIONAL_LOCKS' => '0'], null, 10.0);

        try {
            $process->run();
        } catch (\Throwable) {
            // A repository too slow to list, or no git at all: the folders are read instead.
        }

        if ($process->isSuccessful() && $process->getOutput() !== '') {
            return array_values(array_unique(array_filter(explode("\0", $process->getOutput()))));
        }

        $files = [];

        foreach ((new Finder)->files()->in($root)->exclude(self::SKIPPED)->ignoreDotFiles(true)->ignoreUnreadableDirs() as $file) {
            $files[] = str_replace('\\', '/', $file->getRelativePathname());

            if (count($files) >= 20_000) {
                break;
            }
        }

        return $files;
    }

    /**
     * @return array{name: string, label: string, image: bool, size: int}
     */
    protected function describe(string $path): array
    {
        $name = basename($path);
        $image = isset(self::IMAGES[strtolower(pathinfo($name, PATHINFO_EXTENSION))]);

        return [
            'name' => $name,
            'label' => (string) preg_replace('/^[a-f0-9]{12}-/', '', $name),
            // By what it holds, not by its name alone: only a picture is shown as one.
            'image' => $image && @getimagesize($path) !== false,
            'size' => (int) filesize($path),
        ];
    }

    protected function directory(string $conversation): string
    {
        return $this->store->directory($conversation).'/files';
    }

    protected function uploads(): string
    {
        return $this->settings->directory().'/uploads';
    }

    protected function named(string $name): bool
    {
        return preg_match('/^[a-f0-9]{12}-[A-Za-z0-9][A-Za-z0-9._-]{0,99}$/', $name) === 1;
    }

    /**
     * The name of an attachment, less what does not belong in a path.
     */
    protected function label(string $name): string
    {
        $name = (string) preg_replace('/[^A-Za-z0-9._-]+/', '-', basename(str_replace('\\', '/', $name)));
        $name = ltrim($name, '.-_');
        $extension = pathinfo($name, PATHINFO_EXTENSION);

        if (strlen($name) > 80) {
            $name = substr(pathinfo($name, PATHINFO_FILENAME), 0, 60).($extension !== '' ? '.'.substr($extension, 0, 12) : '');
        }

        return $name !== '' ? $name : 'file';
    }

    /**
     * What was attached and never sent does not stay for ever.
     */
    protected function sweep(string $directory): void
    {
        foreach (glob($directory.'/*') ?: [] as $file) {
            if (is_file($file) && time() - (int) filemtime($file) > self::UNSENT) {
                @unlink($file);
            }
        }
    }
}
