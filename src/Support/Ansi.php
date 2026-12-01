<?php

declare(strict_types=1);

namespace Larapilot\Support;

/**
 * What a command wrote for a terminal, shown on a page.
 *
 * Composer, Artisan, and the test runners colour their output with ANSI
 * escape sequences (`ESC[32;1mDONE ESC[39;22m`). Printed as they are, the
 * sequences read as noise — `[90m.[39m` — so they are turned into spans a
 * stylesheet colours, and everything else a terminal would act on (cursor
 * moves, titles, bells) is dropped. The text itself is escaped first: a log
 * never becomes markup.
 */
final class Ansi
{
    /** A CSI sequence, an OSC / DCS string, a two-character escape, a lone control character. */
    private const SEQUENCE = '/\x1b\[([0-9;:?<=>!]*)[ -\/]*([@-~])|\x1b[\]PX^_][^\x07\x1b]*(?:\x07|\x1b\\\\)?|\x1b[ -\/]*[0-~]|[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/';

    /** The six steps of a channel in the 6×6×6 cube of the 256 colours. */
    private const CUBE = [0, 95, 135, 175, 215, 255];

    /**
     * The text with every escape sequence and control character removed.
     */
    public static function strip(string $text): string
    {
        return (string) preg_replace(self::SEQUENCE, '', self::lines($text));
    }

    /**
     * One `<div class="tl">` per line, with the colours as spans.
     *
     * @param  bool  $prompts  mark the lines a log writes about itself — `$ command`,
     *                         `=== run`, `--- outcome`, `> script` — so they can be told apart
     */
    public static function toHtml(string $text, bool $prompts = false): string
    {
        $state = self::blank();
        $html = '';

        foreach (explode("\n", self::lines($text)) as $line) {
            $rendered = '';
            $plain = '';
            $offset = 0;

            preg_match_all(self::SEQUENCE, $line, $matches, PREG_OFFSET_CAPTURE | PREG_SET_ORDER);

            foreach ($matches as $match) {
                $chunk = substr($line, $offset, $match[0][1] - $offset);
                $offset = $match[0][1] + strlen($match[0][0]);

                if ($chunk !== '') {
                    $plain .= $chunk;
                    $rendered .= self::span($state, $chunk);
                }

                if (($match[2][0] ?? '') === 'm') {
                    $state = self::apply($state, $match[1][0]);
                }
            }

            $rest = substr($line, $offset);

            if ($rest !== '') {
                $plain .= $rest;
                $rendered .= self::span($state, $rest);
            }

            $html .= '<div class="tl'.($prompts ? self::kind($plain) : '').'">'.$rendered.'</div>';
        }

        return $html;
    }

    /**
     * The pen after a "select graphic rendition" sequence: the parameters
     * that set, from nothing, what `$pen` then `$parameters` leave set.
     * However many sequences a program wrote, its pen stays this short —
     * what a screen keeps of each character it holds (`TerminalScreen`).
     */
    public static function pen(string $pen, string $parameters): string
    {
        $state = self::apply(self::apply(self::blank(), $pen), $parameters);
        $codes = [];

        foreach (['bold' => 1, 'dim' => 2, 'italic' => 3, 'underline' => 4, 'inverse' => 7, 'strike' => 9] as $flag => $code) {
            if ($state[$flag]) {
                $codes[] = $code;
            }
        }

        foreach (['fg' => 30, 'bg' => 40] as $side => $base) {
            $colour = $state[$side];

            if (is_int($colour)) {
                $codes[] = $colour < 8 ? $base + $colour : $base + 52 + $colour;
            } elseif (is_string($colour)) {
                $codes[] = ($base + 8).';2;'.implode(';', array_map('hexdec', str_split(substr($colour, 1), 2)));
            }
        }

        return implode(';', $codes);
    }

    /**
     * Line endings made one, and a line a program redrew in place (a
     * progress bar, a spinner) kept as it last stood.
     */
    private static function lines(string $text): string
    {
        $text = str_replace("\r\n", "\n", $text);

        if (! str_contains($text, "\r")) {
            return $text;
        }

        return implode("\n", array_map(static function (string $line): string {
            $drawn = array_values(array_filter(explode("\r", $line), static fn (string $part): bool => $part !== ''));

            return $drawn === [] ? '' : $drawn[count($drawn) - 1];
        }, explode("\n", $text)));
    }

    /**
     * @return array{fg: int|string|null, bg: int|string|null, bold: bool, dim: bool, italic: bool, underline: bool, strike: bool, inverse: bool}
     */
    private static function blank(): array
    {
        return ['fg' => null, 'bg' => null, 'bold' => false, 'dim' => false, 'italic' => false, 'underline' => false, 'strike' => false, 'inverse' => false];
    }

    /**
     * The state after a "select graphic rendition" sequence.
     *
     * @param  array{fg: int|string|null, bg: int|string|null, bold: bool, dim: bool, italic: bool, underline: bool, strike: bool, inverse: bool}  $state
     * @return array{fg: int|string|null, bg: int|string|null, bold: bool, dim: bool, italic: bool, underline: bool, strike: bool, inverse: bool}
     */
    private static function apply(array $state, string $parameters): array
    {
        $codes = array_map('intval', preg_split('/[;:]/', $parameters === '' ? '0' : $parameters) ?: [0]);
        $count = count($codes);

        for ($index = 0; $index < $count; $index++) {
            $code = $codes[$index];

            if ($code === 38 || $code === 48) {
                $colour = null;

                if (($codes[$index + 1] ?? null) === 5 && isset($codes[$index + 2])) {
                    $colour = self::indexed($codes[$index + 2]);
                    $index += 2;
                } elseif (($codes[$index + 1] ?? null) === 2 && isset($codes[$index + 4])) {
                    $colour = sprintf('#%02x%02x%02x', ...array_map(static fn (int $channel): int => max(0, min(255, $channel)), array_slice($codes, $index + 2, 3)));
                    $index += 4;
                } else {
                    break;
                }

                $state[$code === 38 ? 'fg' : 'bg'] = $colour;

                continue;
            }

            $state = match (true) {
                $code === 0 => self::blank(),
                $code === 1 => ['bold' => true] + $state,
                $code === 2 => ['dim' => true] + $state,
                $code === 3 => ['italic' => true] + $state,
                $code === 4 => ['underline' => true] + $state,
                $code === 7 => ['inverse' => true] + $state,
                $code === 9 => ['strike' => true] + $state,
                $code === 21 => ['bold' => false] + $state,
                $code === 22 => ['bold' => false, 'dim' => false] + $state,
                $code === 23 => ['italic' => false] + $state,
                $code === 24 => ['underline' => false] + $state,
                $code === 27 => ['inverse' => false] + $state,
                $code === 29 => ['strike' => false] + $state,
                $code >= 30 && $code <= 37 => ['fg' => $code - 30] + $state,
                $code === 39 => ['fg' => null] + $state,
                $code >= 40 && $code <= 47 => ['bg' => $code - 40] + $state,
                $code === 49 => ['bg' => null] + $state,
                $code >= 90 && $code <= 97 => ['fg' => $code - 82] + $state,
                $code >= 100 && $code <= 107 => ['bg' => $code - 92] + $state,
                default => $state,
            };
        }

        return $state;
    }

    /**
     * One of the 256 colours: the sixteen of the palette by their number,
     * the cube and the greys as the colour they are.
     */
    private static function indexed(int $number): int|string
    {
        $number = max(0, min(255, $number));

        if ($number < 16) {
            return $number;
        }

        if ($number >= 232) {
            $grey = 8 + 10 * ($number - 232);

            return sprintf('#%02x%02x%02x', $grey, $grey, $grey);
        }

        $number -= 16;

        return sprintf('#%02x%02x%02x', self::CUBE[intdiv($number, 36)], self::CUBE[intdiv($number, 6) % 6], self::CUBE[$number % 6]);
    }

    /**
     * @param  array{fg: int|string|null, bg: int|string|null, bold: bool, dim: bool, italic: bool, underline: bool, strike: bool, inverse: bool}  $state
     */
    private static function span(array $state, string $text): string
    {
        $text = htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        [$fg, $bg] = $state['inverse'] ? [$state['bg'] ?? 'bg', $state['fg'] ?? 'fg'] : [$state['fg'], $state['bg']];
        $classes = [];
        $styles = [];

        foreach (['af' => $fg, 'ab' => $bg] as $prefix => $colour) {
            if (is_int($colour) || $colour === 'fg' || $colour === 'bg') {
                $classes[] = $prefix.'-'.$colour;
            } elseif (is_string($colour)) {
                $styles[] = ($prefix === 'af' ? 'color:' : 'background-color:').$colour;
            }
        }

        foreach (['bold' => 'a-b', 'dim' => 'a-d', 'italic' => 'a-i', 'underline' => 'a-u', 'strike' => 'a-s'] as $flag => $class) {
            if ($state[$flag]) {
                $classes[] = $class;
            }
        }

        if ($classes === [] && $styles === []) {
            return $text;
        }

        return '<span'
            .($classes !== [] ? ' class="'.implode(' ', $classes).'"' : '')
            .($styles !== [] ? ' style="'.implode(';', $styles).'"' : '')
            .'>'.$text.'</span>';
    }

    /**
     * What a line of a log is, when it is one the log wrote about itself.
     */
    private static function kind(string $plain): string
    {
        return match (true) {
            str_starts_with($plain, '$ ') => ' tl-cmd',
            str_starts_with($plain, '=== ') => ' tl-head',
            str_starts_with($plain, '--- failed') => ' tl-end tl-fail',
            str_starts_with($plain, '--- ') => ' tl-end',
            str_starts_with($plain, '> ') => ' tl-script',
            default => '',
        };
    }
}
