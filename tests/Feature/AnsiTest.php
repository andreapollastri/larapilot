<?php

declare(strict_types=1);

use Larapilot\Support\Ansi;

it('shows the colours a command wrote for a terminal as spans', function (): void {
    $html = Ansi::toHtml("\e[32;1mDONE\e[39;22m in \e[90m2s\e[0m");

    expect($html)->toBe('<div class="tl"><span class="af-2 a-b">DONE</span> in <span class="af-8">2s</span></div>')
        ->and(Ansi::strip("\e[32;1mDONE\e[39;22m in \e[90m2s\e[0m"))->toBe('DONE in 2s');
});

it('keeps a colour from one line to the next, until it is reset', function (): void {
    expect(Ansi::toHtml("\e[31mfailed\nstill red\e[0m\nplain"))
        ->toBe('<div class="tl"><span class="af-1">failed</span></div><div class="tl"><span class="af-1">still red</span></div><div class="tl">plain</div>');
});

it('reads the 256 colours, true colour, the backgrounds, and the styles', function (): void {
    expect(Ansi::toHtml("\e[38;5;9mbright\e[0m"))->toContain('<span class="af-9">bright</span>')
        ->and(Ansi::toHtml("\e[38;5;196mcube\e[0m"))->toContain('<span style="color:#ff0000">cube</span>')
        ->and(Ansi::toHtml("\e[38;5;244mgrey\e[0m"))->toContain('<span style="color:#808080">grey</span>')
        ->and(Ansi::toHtml("\e[38;2;10;20;300mtrue\e[0m"))->toContain('<span style="color:#0a14ff">true</span>')
        ->and(Ansi::toHtml("\e[38:2:10:20:30mcolon\e[0m"))->toContain('<span style="color:#0a141e">colon</span>')
        ->and(Ansi::toHtml("\e[97;41m FAIL \e[49;39m"))->toContain('<span class="af-15 ab-1"> FAIL </span>')
        ->and(Ansi::toHtml("\e[30;102m PASS \e[0m"))->toContain('<span class="af-0 ab-10"> PASS </span>')
        ->and(Ansi::toHtml("\e[1;2;3;4;9mall\e[22;23;24;29m none"))->toBe('<div class="tl"><span class="a-b a-d a-i a-u a-s">all</span> none</div>')
        // Inverse swaps what is there, and the colours of the page when nothing is.
        ->and(Ansi::toHtml("\e[7mswapped\e[27m"))->toContain('<span class="af-bg ab-fg">swapped</span>')
        ->and(Ansi::toHtml("\e[33;7mswapped\e[0m"))->toContain('<span class="af-bg ab-3">swapped</span>')
        // A colour that is not finished changes nothing, and is not printed.
        ->and(Ansi::toHtml("\e[38;5mhalf"))->toBe('<div class="tl">half</div>');
});

it('never lets a log become markup', function (): void {
    $html = Ansi::toHtml("\e[32m<script>alert('x')</script>\e[0m & \"more\" <b>");

    expect($html)->toBe('<div class="tl"><span class="af-2">&lt;script&gt;alert(&#039;x&#039;)&lt;/script&gt;</span> &amp; &quot;more&quot; &lt;b&gt;</div>')
        // Not even through what a sequence carries: a title, a link, a colour that is no number.
        ->and(Ansi::toHtml("\e]0;<img src=x onerror=alert(1)>\x07title"))->toBe('<div class="tl">title</div>')
        ->and(Ansi::toHtml("\e]8;;https://example.com/\"><script>\e\\link\e]8;;\e\\"))->toBe('<div class="tl">link</div>')
        ->and(Ansi::toHtml("\e[38;2;\"><script>;0;0mtext"))->not->toContain('<script>');
});

it('drops what only a terminal acts on, and keeps a line as it last stood', function (): void {
    expect(Ansi::strip("\e[2K\e[1G\e[?25lhidden cursor\e[?25h\x07"))->toBe('hidden cursor')
        ->and(Ansi::strip("\e(Bcharset\x00\x08"))->toBe('charset')
        ->and(Ansi::strip("tab\tkept"))->toBe("tab\tkept")
        // A progress bar redraws its line: the last of it is what a page shows.
        ->and(Ansi::strip("10%\r50%\r100%\ndone\r\n"))->toBe("100%\ndone\n")
        ->and(Ansi::toHtml("Installing\r\e[32mInstalled\e[0m\r\nnext"))->toBe('<div class="tl"><span class="af-2">Installed</span></div><div class="tl">next</div>')
        ->and(Ansi::toHtml(''))->toBe('<div class="tl"></div>');
});

it('tells apart the lines a log writes about itself', function (): void {
    $html = Ansi::toHtml("=== 2026-12-01 manual\n\$ composer update\n> post-autoload-dump\n  - Upgrading \e[32mlarapilot\e[39m\n--- done: updated\n--- failed: composer", prompts: true);

    expect($html)->toContain('<div class="tl tl-head">=== 2026-12-01 manual</div>')
        ->and($html)->toContain('<div class="tl tl-cmd">$ composer update</div>')
        ->and($html)->toContain('<div class="tl tl-script">&gt; post-autoload-dump</div>')
        ->and($html)->toContain('<div class="tl">  - Upgrading <span class="af-2">larapilot</span></div>')
        ->and($html)->toContain('<div class="tl tl-end">--- done: updated</div>')
        ->and($html)->toContain('<div class="tl tl-end tl-fail">--- failed: composer</div>')
        // Told by what the line says, not by its colour — and only when asked.
        ->and(Ansi::toHtml("\e[33m\$ artisan\e[0m", prompts: true))->toBe('<div class="tl tl-cmd"><span class="af-3">$ artisan</span></div>')
        ->and(Ansi::toHtml('$ composer update'))->toBe('<div class="tl">$ composer update</div>');
});
