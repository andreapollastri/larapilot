<?php

declare(strict_types=1);

/*
 * A stand-in for `cursor-agent`, for the tests of the agent chat: print
 * mode, one process per turn, the prompt as the last argument, JSON lines
 * on stdout. What it does is chosen by a word of the message:
 *
 *   tool      runs a tool between two replies
 *   choose    ends its reply with a `larapilot-question` block
 *   args      tells the arguments it was started with
 *   fail      exits 1 with a word on stderr
 *   (else)    types "Cursor says: <message>"
 */

$arguments = array_slice($argv, 1);

if (in_array('--version', $arguments, true)) {
    echo "2026.11.20-fake\n";
    exit(0);
}

if (($arguments[0] ?? null) === 'status') {
    echo "\n ✓ Logged in as dev@example.com\n";
    exit(0);
}

if (($arguments[0] ?? null) === 'login') {
    // The sign-in of Cursor: a link to approve in the browser, and nothing to type.
    echo "\n  Open this link to sign in to Cursor:\n\n";
    echo '  https://cursor.com/loginDeepControl?challenge='.str_repeat('c', 43).'&uuid=11111111-2222-3333-4444-555555555555&mode=login&redirectTarget=cli'."\n\n";
    echo '  browser: '.(getenv('NO_OPEN_BROWSER') === '1' ? 'left closed' : 'opened')."\n";
    echo '  Waiting for the sign-in…';
    flush();
    usleep(300_000);
    echo "\r\e[2K  \e[32m✓\e[39m Logged in as dev@example.com\n";
    exit(0);
}

if (($arguments[0] ?? null) === 'models') {
    echo "Available models\n\nauto - Auto\ngpt-5.6 - GPT-5.6\nsonnet-5.5 - Claude Sonnet 5.5 (current)\n\nTip: use --model <id>\n";
    exit(0);
}

$option = static function (string $name) use ($arguments): ?string {
    $at = array_search($name, $arguments, true);

    return $at === false ? null : ($arguments[$at + 1] ?? null);
};

$say = static function (array $line): void {
    echo json_encode($line, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n";
    flush();
};

$session = $option('--resume') ?? 'cursor-session-1';
$prompt = (string) end($arguments);
// The turn itself, after the note Larapilot starts a session with.
$asked = trim((string) preg_replace('/^\[Larapilot chat\].*?\n\n/s', '', $prompt));

$type = static function (string $text) use ($say, $session): void {
    foreach (str_split($text, 6) as $piece) {
        $say(['type' => 'assistant', 'session_id' => $session, 'timestamp_ms' => 1, 'message' => ['role' => 'assistant', 'content' => [['type' => 'text', 'text' => $piece]]]]);
    }

    // The line that closes a message repeats it whole.
    $say(['type' => 'assistant', 'session_id' => $session, 'model_call_id' => 'call-1', 'timestamp_ms' => 2, 'message' => ['role' => 'assistant', 'content' => [['type' => 'text', 'text' => $text]]]]);
};

$say(['type' => 'system', 'subtype' => 'init', 'session_id' => $session, 'model' => $option('--model') ?? 'Auto', 'permissionMode' => 'default', 'apiKeySource' => getenv('CURSOR_API_KEY') !== false ? 'env' : 'login']);

if (str_contains($asked, 'fail')) {
    fwrite(STDERR, "Error: usage limit reached for this billing period\n");
    exit(1);
}

if (str_contains($asked, 'tool')) {
    $type('Reading the routes.');
    $say(['type' => 'tool_call', 'subtype' => 'started', 'call_id' => 'c1', 'session_id' => $session, 'tool_call' => ['readToolCall' => ['args' => ['path' => 'routes/web.php']]]]);
    $say(['type' => 'tool_call', 'subtype' => 'completed', 'call_id' => 'c1', 'session_id' => $session, 'tool_call' => ['readToolCall' => ['args' => ['path' => 'routes/web.php'], 'result' => ['success' => ['content' => "<?php\n// routes"]]]]]);
    $type('There is one route.');
    $say(['type' => 'result', 'subtype' => 'success', 'is_error' => false, 'result' => "Reading the routes.\n\nThere is one route.", 'session_id' => $session, 'duration_ms' => 800]);
    exit(0);
}

if (str_contains($asked, 'choose')) {
    $reply = "Two ways to do it.\n\n```larapilot-question\n".json_encode(['questions' => [[
        'header' => 'Approach',
        'question' => 'Which approach?',
        'options' => [['label' => 'Quick', 'description' => 'A patch'], ['label' => 'Thorough', 'description' => 'A refactor']],
    ]]])."\n```";
    $type($reply);
    $say(['type' => 'result', 'subtype' => 'success', 'is_error' => false, 'result' => $reply, 'session_id' => $session, 'duration_ms' => 500]);
    exit(0);
}

$reply = str_contains($asked, 'args')
    ? json_encode(['arguments' => array_slice($arguments, 0, -1), 'noted' => $asked !== $prompt, 'key' => getenv('CURSOR_API_KEY') !== false ? getenv('CURSOR_API_KEY') : null], JSON_UNESCAPED_SLASHES)
    : 'Cursor says: '.$asked;

$type($reply);
$say(['type' => 'result', 'subtype' => 'success', 'is_error' => false, 'result' => $reply, 'session_id' => $session, 'duration_ms' => 300]);
