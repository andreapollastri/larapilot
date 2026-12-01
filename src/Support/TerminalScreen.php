<?php

declare(strict_types=1);

namespace Larapilot\Support;

/**
 * What a terminal would show of what a program wrote to it.
 *
 * A program that draws its screen — a prompt, a spinner, a line it writes
 * again — moves the cursor and erases what it wrote. Read as a log, that is
 * every frame one after the other; read as a terminal reads it, it is the
 * screen as it stands. This keeps the characters, their colours and the
 * cursor, and follows the moves and the erasures: enough to show the
 * sign-in of a command line on a page, not a terminal to work in.
 *
 * Fed a piece at a time, as the program writes; a sequence cut between two
 * pieces is kept until its end comes.
 */
final class TerminalScreen
{
    /** Where the cursor stands in what `ansi()` gives: a character no program writes. */
    public const CURSOR = "\u{FDD0}";

    /** The most lines kept: older ones leave from the top. */
    private const LINES = 400;

    /** The widest a line is let grow. */
    private const WIDTH = 4000;

    /** The longest run of one character shown: a rule drawn across a wide terminal is not a wall. */
    private const RUN = 80;

    /** A CSI sequence, an OSC / DCS string, a two-character escape, or one character. */
    private const TOKEN = '/\x1b\[([0-9;:?<=>!]*)[ -\/]*([@-~])|\x1b([\]PX^_])([^\x07\x1b]*)(?:\x07|\x1b\\\\)|\x1b[ -\/]*([0-~])|(.)/su';

    /** The start of a sequence, or of a character, whose end is still to come. */
    private const CUT = '/\x1b(?:\[[0-9;:?<=>!]*[ -\/]*|[\]PX^_][^\x07\x1b]*\x1b?|[ -\/]*)$|[\xC0-\xFF][\x80-\xBF]{0,2}$/';

    /** @var array<int, list<string>> the characters of each line */
    private array $lines = [[]];

    /** @var array<int, list<string>> the pen each of them was written with: see `Ansi::pen` */
    private array $pens = [[]];

    private int $row = 0;

    private int $column = 0;

    private string $pen = '';

    /** @var array{0: int, 1: int} */
    private array $saved = [0, 0];

    /** @var array{0: array<int, list<string>>, 1: array<int, list<string>>, 2: int, 3: int}|null the screen left for the alternate one */
    private ?array $main = null;

    private bool $cursor = true;

    private bool $pastes = false;

    /** What is not yet a whole sequence. */
    private string $pending = '';

    /** @var list<string> what the program handed over: to a clipboard, as a link */
    private array $handed = [];

    /** @var list<string> what is never shown: see `hide()` */
    private array $hidden = [];

    /**
     * @param  int  $rows  the height the program was told: where "the top" of an absolute move is
     */
    public function __construct(
        private readonly int $rows = 40,
    ) {}

    public function write(string $text): void
    {
        $text = $this->pending.$text;
        $this->pending = '';

        if (preg_match(self::CUT, $text, $match, PREG_OFFSET_CAPTURE) === 1 && ! $this->whole($match[0][0])) {
            // A string that never ends is no sequence: past a size, it is let go.
            $this->pending = strlen($match[0][0]) > 65536 ? '' : $match[0][0];
            $text = substr($text, 0, $match[0][1]);
        }

        if ($text === '') {
            return;
        }

        if (preg_match('//u', $text) !== 1) {
            $text = (string) mb_convert_encoding($text, 'UTF-8', 'UTF-8');
        }

        preg_match_all(self::TOKEN, $text, $tokens, PREG_SET_ORDER);

        foreach ($tokens as $token) {
            if (($token[2] ?? '') !== '') {
                $this->control($token[1], $token[2]);
            } elseif (($token[3] ?? '') !== '') {
                $this->string($token[3], $token[4]);
            } elseif (($token[5] ?? '') !== '') {
                $this->escape($token[5]);
            } elseif (($token[6] ?? '') !== '') {
                $this->character($token[6]);
            }
        }
    }

    /**
     * What is never to be shown, wherever the program writes it back: what
     * the person pasted. Each is drawn as dots of its length.
     *
     * @param  list<string>  $secrets
     */
    public function hide(array $secrets): void
    {
        $this->hidden = array_values(array_unique(array_filter(
            array_map('trim', $secrets),
            static fn (string $secret): bool => mb_strlen($secret) >= 6
        )));
    }

    /**
     * Whether the program asked for what is pasted to come between marks
     * (`ESC[200~ … ESC[201~`), so it tells it from what is typed.
     */
    public function bracketed(): bool
    {
        return $this->pastes;
    }

    /**
     * The screen as it stands, as text: its lines, with nothing after the
     * last word of each, nor after the last line that says something.
     */
    public function text(): string
    {
        return implode("\n", array_map(
            static fn (array $row): string => implode('', $row[0]),
            $this->rows(false)
        ));
    }

    /**
     * The screen as it stands, with its colours as the escape sequences
     * `Ansi::toHtml` reads, and nothing else a terminal would act on. With
     * `$cursor`, `self::CURSOR` stands before the character the cursor is on
     * — unless the program hid it, to draw one of its own.
     */
    public function ansi(bool $cursor = false): string
    {
        $lines = [];

        foreach ($this->rows($cursor && $this->cursor) as [$characters, $pens]) {
            // Every line starts with no pen, and ends so: one can be read without the others.
            $line = '';
            $pen = '';
            $run = 0;

            foreach ($characters as $at => $character) {
                $run = $at > 0 && $character === $characters[$at - 1] && $pens[$at] === $pens[$at - 1] ? $run + 1 : 1;

                if ($run > self::RUN) {
                    continue;
                }

                if ($pens[$at] !== $pen) {
                    $pen = $pens[$at];
                    $line .= "\e[0".($pen !== '' ? ';'.$pen : '').'m';
                }

                $line .= $character;
            }

            $lines[] = $line.($pen !== '' ? "\e[0m" : '');
        }

        return implode("\n", $lines);
    }

    /**
     * Every address the program showed or handed over — the last handed
     * first, then the ones on the screen from its end: what is asked for
     * now comes before what was shown a while ago.
     *
     * @return list<string>
     */
    public function links(): array
    {
        $address = '/https?:\/\/[^\s"\'<>`\\\\\x{2500}-\x{259F}]+/u';

        preg_match_all($address, $this->text(), $shown);
        preg_match_all($address, implode("\n", $this->handed), $handed);

        return array_values(array_unique(array_map(
            static fn (string $link): string => rtrim($link, '.,;:!?)]}'),
            [...array_reverse($handed[0]), ...array_reverse($shown[0])]
        )));
    }

    /**
     * The lines to show, each as its characters and their pens: what is
     * hidden drawn as dots, nothing after the last word of a line, nor
     * after the last line that says something — or the one the cursor is on.
     *
     * @return list<array{0: list<string>, 1: list<string>}>
     */
    private function rows(bool $cursor): array
    {
        $rows = [];
        $last = -1;

        foreach ($this->lines as $index => $characters) {
            $pens = $this->pens[$index];

            foreach ($this->hidden as $secret) {
                $length = mb_strlen($secret);
                $text = implode('', $characters);

                for ($at = mb_strpos($text, $secret); $at !== false; $at = mb_strpos($text, $secret, $at + $length)) {
                    array_splice($characters, $at, $length, array_fill(0, $length, '•'));
                }
            }

            $end = count($characters);

            while ($end > 0 && $characters[$end - 1] === ' ') {
                $end--;
            }

            $characters = array_slice($characters, 0, $end);
            $pens = array_slice($pens, 0, $end);

            if ($cursor && $index === $this->row) {
                for ($at = $end; $at < $this->column; $at++) {
                    $characters[] = ' ';
                    $pens[] = '';
                }

                array_splice($characters, $this->column, 0, [self::CURSOR]);
                array_splice($pens, $this->column, 0, ['']);
            }

            if ($characters !== []) {
                $last = $index;
            }

            $rows[] = [$characters, $pens];
        }

        return array_slice($rows, 0, $last + 1);
    }

    /**
     * Whether what ends a piece is a whole character: a byte that starts
     * one, with every byte it announces.
     */
    private function whole(string $tail): bool
    {
        if ($tail[0] === "\x1b") {
            return false;
        }

        $lead = ord($tail[0]);

        return strlen($tail) >= ($lead >= 0xF0 ? 4 : ($lead >= 0xE0 ? 3 : 2));
    }

    private function character(string $character): void
    {
        switch ($character) {
            case "\n":
                // A terminal is sent a line feed after a carriage return; one alone is taken the same way.
                $this->column = 0;
                $this->to($this->row + 1);

                return;
            case "\r":
                $this->column = 0;

                return;
            case "\x08":
                $this->column = max(0, $this->column - 1);

                return;
            case "\t":
                $this->column = min(self::WIDTH - 1, intdiv($this->column, 8) * 8 + 8);

                return;
        }

        if (ord($character[0]) < 0x20 || $character === "\x7f" || $character === self::CURSOR || $this->column >= self::WIDTH) {
            return;
        }

        for ($at = count($this->lines[$this->row]); $at < $this->column; $at++) {
            $this->lines[$this->row][] = ' ';
            $this->pens[$this->row][] = '';
        }

        $this->lines[$this->row][$this->column] = $character;
        $this->pens[$this->row][$this->column] = $this->pen;
        $this->column++;
    }

    /**
     * A CSI sequence: a colour, a move of the cursor, an erasure. The rest
     * — reports, scroll regions, the mouse — changes nothing of what is read.
     */
    private function control(string $parameters, string $final): void
    {
        $numbers = array_map('intval', explode(';', ltrim($parameters, '?<=>!')));
        $count = max(1, $numbers[0]);

        if ($parameters !== '' && str_contains('?<=>!', $parameters[0])) {
            if ($parameters[0] === '?' && ($final === 'h' || $final === 'l')) {
                $this->mode($numbers, $final === 'h');
            }

            return;
        }

        switch ($final) {
            case 'm':
                $this->pen = Ansi::pen($this->pen, $parameters);
                break;
            case 'A':
                $this->row = max($this->top(), $this->row - $count);
                break;
            case 'B':
            case 'e':
                $this->to($this->row + $count);
                break;
            case 'C':
            case 'a':
                $this->column = min(self::WIDTH - 1, $this->column + $count);
                break;
            case 'D':
                $this->column = max(0, $this->column - $count);
                break;
            case 'E':
                $this->column = 0;
                $this->to($this->row + $count);
                break;
            case 'F':
                $this->column = 0;
                $this->row = max($this->top(), $this->row - $count);
                break;
            case 'G':
            case '`':
                $this->column = min(self::WIDTH - 1, $count - 1);
                break;
            case 'd':
                $this->to($this->top() + $count - 1);
                break;
            case 'H':
            case 'f':
                $this->to($this->top() + $count - 1);
                $this->column = min(self::WIDTH - 1, max(1, $numbers[1] ?? 1) - 1);
                break;
            case 'J':
                $this->eraseScreen($numbers[0]);
                break;
            case 'K':
                $this->eraseLine($numbers[0]);
                break;
            case 's':
                $this->saved = [$this->row, $this->column];
                break;
            case 'u':
                $this->to($this->saved[0]);
                $this->column = $this->saved[1];
                break;
        }
    }

    /**
     * A mode of the terminal set or reset: whether the cursor shows, how a
     * paste comes, which of the two screens is drawn on.
     *
     * @param  list<int>  $modes
     */
    private function mode(array $modes, bool $set): void
    {
        foreach ($modes as $mode) {
            if ($mode === 25) {
                $this->cursor = $set;
            } elseif ($mode === 2004) {
                $this->pastes = $set;
            } elseif (in_array($mode, [47, 1047, 1049], true)) {
                if ($set && $this->main === null) {
                    $this->main = [$this->lines, $this->pens, $this->row, $this->column];
                    $this->clear();
                } elseif (! $set && $this->main !== null) {
                    [$this->lines, $this->pens, $this->row, $this->column] = $this->main;
                    $this->main = null;
                }
            }
        }
    }

    /**
     * An OSC string: what the program hands to the clipboard of the
     * terminal (52), or the address of a link (8), is kept; the rest — a
     * title, a colour — is not of the screen.
     */
    private function string(string $kind, string $body): void
    {
        if ($kind !== ']') {
            return;
        }

        $parts = explode(';', $body, 3);

        if ($parts[0] === '52' && isset($parts[2])) {
            $decoded = base64_decode($parts[2], true);

            if (is_string($decoded) && $decoded !== '' && preg_match('//u', $decoded) === 1) {
                $this->handed[] = mb_substr($decoded, 0, 8000);
            }
        }

        if ($parts[0] === '8' && ($parts[2] ?? '') !== '') {
            $this->handed[] = mb_substr($parts[2], 0, 8000);
        }

        if (count($this->handed) > 20) {
            $this->handed = array_slice($this->handed, -20);
        }
    }

    private function escape(string $final): void
    {
        switch ($final) {
            case '7':
                $this->saved = [$this->row, $this->column];
                break;
            case '8':
                $this->to($this->saved[0]);
                $this->column = $this->saved[1];
                break;
            case 'D':
                $this->to($this->row + 1);
                break;
            case 'E':
                $this->column = 0;
                $this->to($this->row + 1);
                break;
            case 'M':
                $this->row = max($this->top(), $this->row - 1);
                break;
            case 'c':
                $this->clear();
                $this->pen = '';
                $this->cursor = true;
                $this->pastes = false;
                break;
        }
    }

    /**
     * The first line a program reaches by its number: the screen is its
     * last rows, what came before has scrolled away.
     */
    private function top(): int
    {
        return max(0, count($this->lines) - $this->rows);
    }

    /**
     * Put the cursor on a line, adding the lines it takes to be there, and
     * letting the oldest go when there are too many.
     */
    private function to(int $row): void
    {
        $this->row = max(0, $row);

        while (count($this->lines) <= $this->row) {
            $this->lines[] = [];
            $this->pens[] = [];
        }

        $this->forget(count($this->lines) - self::LINES);
    }

    /**
     * Let the first lines go.
     */
    private function forget(int $count): void
    {
        if ($count <= 0) {
            return;
        }

        $this->lines = array_slice($this->lines, $count);
        $this->pens = array_slice($this->pens, $count);
        $this->row = max(0, $this->row - $count);
        $this->saved[0] = max(0, $this->saved[0] - $count);
    }

    private function eraseLine(int $mode): void
    {
        $row = $this->row;

        if ($mode === 2) {
            $this->lines[$row] = [];
            $this->pens[$row] = [];
        } elseif ($mode === 1) {
            for ($at = 0, $end = min($this->column + 1, count($this->lines[$row])); $at < $end; $at++) {
                $this->lines[$row][$at] = ' ';
                $this->pens[$row][$at] = '';
            }
        } else {
            $this->lines[$row] = array_slice($this->lines[$row], 0, $this->column);
            $this->pens[$row] = array_slice($this->pens[$row], 0, $this->column);
        }
    }

    private function eraseScreen(int $mode): void
    {
        if ($mode === 3) {
            // What scrolled away goes too.
            $this->forget($this->top());
        }

        if ($mode === 2 || $mode === 3) {
            // The whole screen. The lines stay, empty, and the cursor where it is.
            $this->blank($this->top(), count($this->lines));

            return;
        }

        if ($mode === 1) {
            $this->blank($this->top(), $this->row);
            $this->eraseLine(1);

            return;
        }

        $this->eraseLine(0);
        $this->blank($this->row + 1, count($this->lines));
    }

    private function blank(int $from, int $until): void
    {
        for ($row = $from; $row < $until; $row++) {
            $this->lines[$row] = [];
            $this->pens[$row] = [];
        }
    }

    private function clear(): void
    {
        $this->lines = [[]];
        $this->pens = [[]];
        $this->row = 0;
        $this->column = 0;
        $this->saved = [0, 0];
    }
}
