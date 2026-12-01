<?php

declare(strict_types=1);

/*
 * A stand-in for `claude`, for the tests of the agent chat: the headless
 * protocol of Claude Code — stream-json on stdin and stdout, permission
 * questions as control requests — with what it does chosen by the first
 * word of the message.
 *
 *   tool …      runs a tool and shows its coloured output
 *   ask …       asks before `npm run build`, and waits for the answer
 *   question …  asks the person to choose, and waits
 *   plan …      asks to leave plan mode with a plan
 *   env …       tells what of the environment and the arguments it sees
 *   slow …      starts typing and never ends
 *   crash …     says it is not signed in, and exits 1
 *   refuse …    ends the turn as an error
 *   (else)      types "Hello: <message>"
 *
 * `auth login` is its sign-in: a link, and a code to paste (`good-code#state`).
 */

$arguments = array_slice($argv, 1);

if (in_array('--version', $arguments, true)) {
    echo "2.9.9 (Claude Code)\n";
    exit(0);
}

// Signed out while this file is there (the tests put it in the project): `auth login` takes it away.
$signedOut = getcwd().'/.larapilot/tmp-fake-claude-signed-out';

if (($arguments[0] ?? null) === 'auth' && ($arguments[1] ?? null) === 'status') {
    if (is_file($signedOut)) {
        echo json_encode(['loggedIn' => false, 'authMethod' => 'none'])."\n";
        exit(1);
    }

    echo json_encode(['loggedIn' => true, 'authMethod' => 'claude.ai', 'email' => 'dev@example.com', 'subscriptionType' => 'max'])."\n";
    exit(0);
}

if (($arguments[0] ?? null) === 'auth' && ($arguments[1] ?? null) === 'login') {
    // The sign-in of Claude Code, as a terminal sees it: a screen drawn, a
    // line of it erased and drawn again, a link, and a code to paste.
    $terminal = function_exists('posix_isatty') && posix_isatty(STDIN);
    $columns = $terminal ? (int) trim((string) shell_exec('stty size 2>/dev/null | cut -d" " -f2')) : 0;
    $link = 'https://claude.ai/oauth/authorize?code=true&client_id=fake-client&response_type=code&redirect_uri=https%3A%2F%2Fconsole.anthropic.com%2Foauth%2Fcode%2Fcallback&scope=user%3Ainference&state='.str_repeat('s', 160);

    echo "\e[?25l\e[1mClaude Code\e[22m\n\n";
    echo "Opening the browser to sign in…\n";
    echo "\e[1A\e[2K\e[GBrowser didn't open? Use the url below to sign in \e[2m(c to copy)\e[22m\n\n";
    echo "\e[36m".$link."\e[39m\n\n";
    echo 'terminal: '.($terminal ? 'yes' : 'no').', columns: '.$columns.', key: '.(getenv('ANTHROPIC_API_KEY') !== false ? 'set' : 'none')."\n\n";
    echo 'Paste code here if prompted > ';
    flush();

    while (($typed = fgets(STDIN)) !== false) {
        $code = trim($typed);

        if ($code === 'c') {
            // The link, handed to the clipboard of the terminal.
            echo "\e]52;c;".base64_encode($link)."\x07\n\e[2mCopied.\e[22m\nPaste code here if prompted > ";
            flush();

            continue;
        }

        if ($code === 'good-code#state') {
            @unlink($signedOut);
            echo "\n\e[32mLogin successful.\e[39m Logged in as dev@example.com\n";
            exit(0);
        }

        echo "\n\e[31mOAuth error: Invalid code.\e[39m\n";
        exit(1);
    }

    exit(130);
}

$option = static function (string $name) use ($arguments): ?string {
    $at = array_search($name, $arguments, true);

    return $at === false ? null : ($arguments[$at + 1] ?? null);
};

$say = static function (array $line): void {
    echo json_encode($line, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n";
    flush();
};

$session = $option('--resume') ?? 'claude-session-1';
$turn = 0;

$text = static function (string $text) use ($say, $session): void {
    foreach (str_split($text, 4) as $piece) {
        $say(['type' => 'stream_event', 'session_id' => $session, 'parent_tool_use_id' => null, 'event' => ['type' => 'content_block_delta', 'index' => 0, 'delta' => ['type' => 'text_delta', 'text' => $piece]]]);
    }

    $say(['type' => 'assistant', 'session_id' => $session, 'parent_tool_use_id' => null, 'message' => ['role' => 'assistant', 'content' => [['type' => 'text', 'text' => $text]]]]);
};

$tool = static function (string $id, string $name, array $input, string $output, bool $error = false) use ($say, $session): void {
    $say(['type' => 'assistant', 'session_id' => $session, 'parent_tool_use_id' => null, 'message' => ['role' => 'assistant', 'content' => [['type' => 'tool_use', 'id' => $id, 'name' => $name, 'input' => $input]]]]);
    $say(['type' => 'user', 'session_id' => $session, 'parent_tool_use_id' => null, 'message' => ['role' => 'user', 'content' => [['type' => 'tool_result', 'tool_use_id' => $id, 'content' => $output, 'is_error' => $error]]]]);
};

$done = static function (string $result, bool $error = false) use ($say, $session, &$turn): void {
    $say([
        'type' => 'result',
        'subtype' => $error ? 'error_during_execution' : 'success',
        'is_error' => $error,
        'result' => $result,
        'session_id' => $session,
        'duration_ms' => 1234,
        'num_turns' => $turn,
        'total_cost_usd' => 0.0123,
        'usage' => ['input_tokens' => 100, 'cache_read_input_tokens' => 900, 'output_tokens' => 42],
    ]);
};

// Ask whoever drives this process, and wait for what they say.
$ask = static function (string $id, string $name, array $input, array $suggestions = []) use ($say): array {
    $say(['type' => 'control_request', 'request_id' => $id, 'request' => [
        'subtype' => 'can_use_tool',
        'tool_name' => $name,
        'input' => $input === [] ? new stdClass : $input,
        'tool_use_id' => 'toolu_'.$id,
        'permission_suggestions' => $suggestions,
    ]]);

    while (($line = fgets(STDIN)) !== false) {
        $answer = json_decode($line, true);

        if (is_array($answer) && ($answer['type'] ?? null) === 'control_response' && ($answer['response']['request_id'] ?? null) === $id) {
            return $answer['response']['response'] ?? [];
        }
    }

    exit(0);
};

while (($line = fgets(STDIN)) !== false) {
    $message = json_decode($line, true);

    if (! is_array($message) || ($message['type'] ?? null) !== 'user') {
        continue;
    }

    $turn++;
    $prompt = (string) ($message['message']['content'][0]['text'] ?? '');
    $word = strtolower((string) strtok($prompt, " \n"));

    $say([
        'type' => 'system',
        'subtype' => 'init',
        'session_id' => $session,
        'model' => $option('--model') ?? 'claude-fake-5',
        'permissionMode' => $option('--permission-mode') ?? 'default',
        'apiKeySource' => getenv('ANTHROPIC_API_KEY') !== false ? 'ANTHROPIC_API_KEY' : 'none',
        'cwd' => getcwd(),
    ]);

    switch ($word) {
        case 'tool':
            $text('Let me look.');
            $tool('toolu_1', 'Bash', ['command' => 'php artisan about', 'description' => 'Show the application'], "\e[32mLaravel\e[39m 12.0\nready");
            $text('It is a Laravel application.');
            $done('It is a Laravel application.');

            break;

        case 'ask':
            $answer = $ask('req_1', 'Bash', ['command' => 'npm run build', 'description' => 'Build the assets'], [
                ['type' => 'addRules', 'rules' => [['toolName' => 'Bash', 'ruleContent' => 'npm run build:*']], 'behavior' => 'allow', 'destination' => 'localSettings'],
            ]);

            if (($answer['behavior'] ?? null) === 'allow') {
                $tool('toolu_req_1', 'Bash', $answer['updatedInput'] ?? [], 'built in 2s');
                $text('Built.'.(isset($answer['updatedPermissions']) ? ' Remembered: '.json_encode($answer['updatedPermissions'][0]['rules'] ?? null) : ''));
                $done('Built.');
            } else {
                $text('Not run: '.($answer['message'] ?? ''));
                $done('Not run.');
            }

            break;

        case 'question':
            $answer = $ask('req_q', 'AskUserQuestion', ['questions' => [
                ['header' => 'Stack', 'question' => 'Which stack do you want?', 'multiSelect' => false, 'options' => [
                    ['label' => 'Livewire', 'description' => 'Server-driven'],
                    ['label' => 'Inertia', 'description' => 'React or Vue'],
                ]],
                ['header' => 'Tests', 'question' => 'Which tests?', 'multiSelect' => true, 'options' => [
                    ['label' => 'Feature', 'description' => ''],
                    ['label' => 'Browser', 'description' => ''],
                ]],
            ]]);

            $text('You chose: '.json_encode($answer['updatedInput']['answers'] ?? null));
            $done('Chosen.');

            break;

        case 'plan':
            $answer = $ask('req_p', 'ExitPlanMode', ['plan' => "# Plan\n\n1. Add the model\n2. Test it"]);
            $text(($answer['behavior'] ?? null) === 'allow' ? 'Carrying out the plan.' : 'Staying in plan mode.');
            $done('Planned.');

            break;

        case 'env':
            $text(json_encode([
                'arguments' => $arguments,
                'anthropic_key' => getenv('ANTHROPIC_API_KEY') !== false ? getenv('ANTHROPIC_API_KEY') : null,
                'leaked' => getenv('LARAPILOT_TEST_SECRET') !== false,
                'home' => getenv('HOME') !== false,
                'cwd' => getcwd(),
                'prompt' => $prompt,
            ], JSON_UNESCAPED_SLASHES));
            $done('Told.');

            break;

        case 'slow':
            $say(['type' => 'stream_event', 'session_id' => $session, 'parent_tool_use_id' => null, 'event' => ['type' => 'content_block_delta', 'index' => 0, 'delta' => ['type' => 'text_delta', 'text' => 'Thinking about it']]]);
            sleep(60);

            break;

        case 'crash':
            fwrite(STDERR, "Invalid API key · Please run /login\n");
            exit(1);

        case 'refuse':
            $done('Credit balance is too low', true);

            break;

        default:
            $text('Hello: '.$prompt);
            $done('Hello: '.$prompt);
    }
}
