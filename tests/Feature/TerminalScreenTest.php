<?php

declare(strict_types=1);

use Larapilot\Support\Ansi;
use Larapilot\Support\TerminalScreen;

/**
 * What a screen shows of what was written to it, as text.
 */
function screenOf(string ...$written): string
{
    $screen = new TerminalScreen;

    foreach ($written as $piece) {
        $screen->write($piece);
    }

    return $screen->text();
}

it('shows what a program wrote as the screen stands, not as it was written', function (): void {
    // Lines, whichever way they end; nothing after the last word of a line, nor after the last line.
    expect(screenOf("one\r\ntwo\nthree  \r\n\r\n"))->toBe("one\ntwo\nthree")
        // A line written again in place: a spinner, a progress.
        ->and(screenOf("Working…\rDone.   \r\n"))->toBe('Done.')
        ->and(screenOf("10%\r50%\r100%"))->toBe('100%')
        // A line erased, and drawn again from its start.
        ->and(screenOf("Waiting for the sign-in…\r\e[2K✓ Signed in\n"))->toBe('✓ Signed in')
        // The lines above drawn over, as a screen that is redrawn does: up, erase, write.
        ->and(screenOf("Title\r\nOpening the browser…\r\nPress Enter\r\n", "\e[2A\e[2K\e[GUse the link below\r\n\e[2K\rhttps://example.com/x\r\n"))->toBe("Title\nUse the link below\nhttps://example.com/x")
        // Erased from the cursor to the end of the line, to the end of the screen, and from the start.
        ->and(screenOf("abcdef\e[3D\e[K"))->toBe('abc')
        ->and(screenOf("one\r\ntwo\r\nthree\e[2A\e[1G\e[J"))->toBe('')
        ->and(screenOf("abcdef\e[4G\e[1K"))->toBe('    ef')
        // The whole screen cleared, and the cursor sent home.
        ->and(screenOf("old\r\nolder\e[2J\e[Hnew"))->toBe('new')
        // The cursor moved by its number: a column, a place, the next and the previous line.
        ->and(screenOf("\e[2;5Hx\e[1;1Hy"))->toBe("y\n    x")
        ->and(screenOf("ab\e[5Gc\e[Ed\e[Fe"))->toBe("eb  c\nd")
        ->and(screenOf("abc\e[2D\e[Cx"))->toBe('abx')
        // Kept, and found again.
        ->and(screenOf("ab\e7\r\ncd\e8X", "\e[sYZ\e[uy"))->toBe("abXyZ\ncd")
        // Back a place, and to the next stop.
        ->and(screenOf("abc\x08\x08X\tY"))->toBe('aXc     Y');
});

it('reads a sequence a piece at a time', function (): void {
    // A sequence, a string, a character cut where the program stopped writing: nothing of them is text.
    expect(screenOf("one\e", "[2K\rtw", "o \xe2", "\x9c", "\x93 \e]0;a tit", "le\x07\e[3", '2mgreen', "\e[", 'm'))->toBe('two ✓ green')
        ->and(screenOf("a\e]8;;https://example.com\e", "\\link\e]8;;\e\\b"))->toBe('alinkb')
        // What is not text is not shown: a title, a bell, a mode, a report asked for.
        ->and(screenOf("\e[?25l\e[?2004h\e]0;claude\x07a\x07b\e[6n\e[>4;2mc\e(B\e=d\x00"))->toBe('abcd')
        // Bytes that are no text do not stop the rest.
        ->and(screenOf("ok \xff\xfe still"))->toBe('ok ?? still');
});

it('keeps the colours of what is on the screen', function (): void {
    $screen = new TerminalScreen;
    $screen->write("\e[1mClaude Code\e[22m\r\n\e[32m✓\e[39m done \e[2m(c to copy)\e[22m\r\n\e[38;5;208;48;2;1;2;3morange\e[0m plain");

    expect($screen->text())->toBe("Claude Code\n✓ done (c to copy)\norange plain")
        ->and(Ansi::toHtml($screen->ansi()))->toBe(
            '<div class="tl"><span class="a-b">Claude Code</span></div>'
            .'<div class="tl"><span class="af-2">✓</span> done <span class="a-d">(c to copy)</span></div>'
            .'<div class="tl"><span style="color:#ff8700;background-color:#010203">orange</span> plain</div>'
        );

    // A colour is the one of when a character was written, whatever was drawn over since.
    $screen = new TerminalScreen;
    $screen->write("\e[31mred red\e[0m\r\e[4C\e[34mblu");

    expect(Ansi::toHtml($screen->ansi()))->toBe('<div class="tl"><span class="af-1">red </span><span class="af-4">blu</span></div>');

    // However many times a pen is set, it stays as short as what it sets.
    expect(Ansi::pen('', '1;31'))->toBe('1;31')
        ->and(Ansi::pen('1;31', '22;39'))->toBe('')
        ->and(Ansi::pen('1;31', '0;4;96;100'))->toBe('4;96;100')
        ->and(Ansi::pen('38;5;208', '7'))->toBe('7;38;2;255;135;0')
        ->and(Ansi::pen(Ansi::pen('31', '32'), '44'))->toBe('32;44');

    // Markup written to a screen stays text.
    $screen = new TerminalScreen;
    $screen->write('<script>alert(1)</script> & "more"');

    expect(Ansi::toHtml($screen->ansi(true)))->toBe('<div class="tl">&lt;script&gt;alert(1)&lt;/script&gt; &amp; &quot;more&quot;'.TerminalScreen::CURSOR.'</div>');
});

it('tells where the cursor is, unless the program hid it', function (): void {
    $screen = new TerminalScreen;
    $screen->write('Paste code here if prompted > ');

    expect($screen->ansi(true))->toBe('Paste code here if prompted > '.TerminalScreen::CURSOR)
        ->and($screen->ansi())->toBe('Paste code here if prompted >')
        ->and($screen->text())->toBe('Paste code here if prompted >');

    // On a character, it stands before it; on a line of its own, the line is there.
    $screen->write("abc\e[2D");
    expect($screen->ansi(true))->toBe('Paste code here if prompted > a'.TerminalScreen::CURSOR.'bc');

    $screen->write("\r\n\r\n");
    expect($screen->ansi(true))->toBe("Paste code here if prompted > abc\n\n".TerminalScreen::CURSOR);

    // A program that draws its own hides the one of the terminal.
    $screen->write("\e[?25l");
    expect($screen->ansi(true))->toBe('Paste code here if prompted > abc');

    $screen->write("\e[?25h");
    expect($screen->ansi(true))->toContain(TerminalScreen::CURSOR);

    // The mark of the cursor is no character a program writes.
    $screen = new TerminalScreen;
    $screen->write('a'.TerminalScreen::CURSOR.'b');
    expect($screen->text())->toBe('ab');
});

it('draws what is hidden as dots, wherever it is written back', function (): void {
    $screen = new TerminalScreen;
    $screen->write("Paste code here if prompted > the-code#state\r\nYou entered \e[1mthe-code#state\e[22m twice.\r\nshort\r\n");
    $screen->hide(['  the-code#state ', 'short', '']);

    expect($screen->text())->toBe("Paste code here if prompted > ••••••••••••••\nYou entered •••••••••••••• twice.\nshort")
        ->and($screen->ansi())->not->toContain('the-code')
        // Written after it was hidden, it is hidden too.
        ->and((function () use ($screen): string {
            $screen->write('again: the-code#state');

            return $screen->text();
        })())->toEndWith('again: ••••••••••••••');
});

it('finds the links a program showed or handed over', function (): void {
    $screen = new TerminalScreen;
    $long = 'https://claude.ai/oauth/authorize?code=true&client_id=abc&redirect_uri=https%3A%2F%2Fconsole.anthropic.com%2Foauth%2Fcode%2Fcallback&state='.str_repeat('s', 300);
    $screen->write("Read https://docs.example.com/setup.\r\n\r\n\e[36m{$long}\e[39m\r\n\r\n│ https://example.com/boxed │\r\n");

    // From the end of the screen back; a full stop, a box around it, are not of the address.
    expect($screen->links())->toBe(['https://example.com/boxed', $long, 'https://docs.example.com/setup']);

    // Handed to the clipboard of the terminal, or as the address of a link: before what is only shown.
    $screen->write("\e]52;c;".base64_encode('https://claude.ai/handed-over')."\x07\e]8;;https://example.com/linked\e\\here\e]8;;\e\\");

    expect($screen->links())->toBe(['https://example.com/linked', 'https://claude.ai/handed-over', 'https://example.com/boxed', $long, 'https://docs.example.com/setup'])
        ->and($screen->text())->toEndWith('here');

    // What is handed over and is no text is nothing.
    $screen->write("\e]52;c;not base64!\x07\e]52;c;".base64_encode("\xff\xfe")."\x07");

    expect($screen->links())->toHaveCount(5);
});

it('follows a program to its other screen and back, and what it asks of a paste', function (): void {
    $screen = new TerminalScreen;
    $screen->write("before\r\n\e[?1049h\e[Hfull screen");

    expect($screen->text())->toBe('full screen')
        ->and($screen->bracketed())->toBeFalse();

    $screen->write("\e[?2004h\e[?1049l");

    expect($screen->text())->toBe('before')
        ->and($screen->bracketed())->toBeTrue();

    $screen->write("\e[?2004l");

    expect($screen->bracketed())->toBeFalse();

    // Set back to how it started.
    $screen->write("\e[31mred\ec");

    expect($screen->text())->toBe('')
        ->and($screen->ansi(true))->toBe(TerminalScreen::CURSOR);
});

it('keeps a screen to a size, whatever is written to it', function (): void {
    $screen = new TerminalScreen(rows: 5);

    for ($line = 1; $line <= 1000; $line++) {
        $screen->write("line {$line}\r\n");
    }

    $lines = explode("\n", $screen->text());

    // The oldest lines went.
    expect(count($lines))->toBeLessThanOrEqual(400)
        ->and($lines[count($lines) - 1])->toBe('line 1000')
        ->and($lines[0])->not->toBe('line 1');

    // "Up" stops at the top of the screen: what scrolled away is not drawn over.
    $screen->write("\e[99A\e[2K\rtop");
    $lines = explode("\n", $screen->text());

    expect($lines[count($lines) - 4])->toBe('top')
        ->and($lines[count($lines) - 5])->toBe('line 996')
        ->and($lines[count($lines) - 1])->toBe('line 1000');

    // A rule drawn across a wide terminal is not a wall of it, and a line has an end.
    $screen = new TerminalScreen;
    $screen->write(str_repeat('─', 1000)."\r\n".'a'.str_repeat(' ', 500).'b'."\r\n".str_repeat('x', 5000));
    $shown = explode("\n", $screen->ansi());

    expect(mb_strlen($shown[0]))->toBe(80)
        ->and($shown[1])->toBe('a'.str_repeat(' ', 80).'b')
        ->and(mb_strlen(explode("\n", $screen->text())[2]))->toBe(4000);

    // A string that never ends is let go, and what follows is read.
    $screen = new TerminalScreen;
    $screen->write("a\e]0;".str_repeat('t', 70000));
    $screen->write('b');

    expect($screen->text())->toBe('ab');
});
