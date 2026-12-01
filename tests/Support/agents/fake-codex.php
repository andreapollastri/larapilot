<?php

declare(strict_types=1);

/*
 * A stand-in for `codex`, for the tests of the agent chat: `codex exec
 * --json`, one process per turn, the prompt as the last argument, JSON
 * lines on stdout. What it does is chosen by a word of the message:
 *
 *   tool      runs a command, changes a file, keeps a to-do list
 *   args      tells the arguments it was started with
 *   fail      ends the turn as failed
 *   (else)    says "Codex says: <message>"
 */

$arguments = array_slice($argv, 1);

if (in_array('--version', $arguments, true)) {
    echo "codex-cli 0.99.0\n";
    exit(0);
}

if (($arguments[0] ?? null) === 'login' && ($arguments[1] ?? null) === 'status') {
    echo "Logged in using ChatGPT\n";
    exit(0);
}

if (($arguments[0] ?? null) === 'login') {
    // The sign-in of Codex: a server on this machine, a link, and a wait that
    // ends when the browser comes back — or, here, when it is told to stop.
    echo "Starting local login server on http://localhost:1455.\n";
    echo "If your browser did not open, navigate to this URL to authenticate:\n\n";
    echo 'https://auth.openai.com/oauth/authorize?response_type=code&client_id=app_fake&redirect_uri=http%3A%2F%2Flocalhost%3A1455%2Fauth%2Fcallback&scope=openid&state='.str_repeat('o', 40)."\n\n";
    flush();
    sleep(60);
    exit(1);
}

$say = static function (array $line): void {
    echo json_encode($line, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n";
    flush();
};

$resume = array_search('resume', $arguments, true);
$thread = $resume !== false ? (string) $arguments[$resume + 1] : 'codex-thread-1';
$prompt = (string) end($arguments);
$asked = trim((string) preg_replace('/^\[Larapilot chat\].*?\n\n/s', '', $prompt));

$say(['type' => 'thread.started', 'thread_id' => $thread]);
$say(['type' => 'turn.started']);

if (str_contains($asked, 'fail')) {
    $say(['type' => 'error', 'message' => 'stream disconnected, retrying']);
    $say(['type' => 'turn.failed', 'error' => ['message' => 'You exceeded your current quota']]);
    exit(1);
}

if (str_contains($asked, 'tool')) {
    $say(['type' => 'item.completed', 'item' => ['id' => 'item_0', 'type' => 'reasoning', 'text' => 'The tests come first.']]);
    $say(['type' => 'item.started', 'item' => ['id' => 'item_1', 'type' => 'command_execution', 'command' => "bash -lc 'php artisan test'", 'aggregated_output' => '', 'exit_code' => null, 'status' => 'in_progress']]);
    $say(['type' => 'item.completed', 'item' => ['id' => 'item_1', 'type' => 'command_execution', 'command' => "bash -lc 'php artisan test'", 'aggregated_output' => "Tests: 3 passed\n", 'exit_code' => 0, 'status' => 'completed']]);
    $say(['type' => 'item.completed', 'item' => ['id' => 'item_2', 'type' => 'file_change', 'changes' => [['path' => 'app/Models/Post.php', 'kind' => 'add']], 'status' => 'completed']]);
    $say(['type' => 'item.started', 'item' => ['id' => 'item_3', 'type' => 'todo_list', 'items' => [['text' => 'Add the model', 'completed' => true], ['text' => 'Test it', 'completed' => false]]]]);
    $say(['type' => 'item.completed', 'item' => ['id' => 'item_4', 'type' => 'agent_message', 'text' => 'The model is there and the tests pass.']]);
    $say(['type' => 'turn.completed', 'usage' => ['input_tokens' => 2000, 'cached_input_tokens' => 1500, 'output_tokens' => 300]]);
    exit(0);
}

$reply = str_contains($asked, 'args')
    ? json_encode(['arguments' => array_slice($arguments, 0, -1), 'noted' => $asked !== $prompt, 'key' => getenv('CODEX_API_KEY') !== false ? getenv('CODEX_API_KEY') : null], JSON_UNESCAPED_SLASHES)
    : 'Codex says: '.$asked;

$say(['type' => 'item.completed', 'item' => ['id' => 'item_0', 'type' => 'agent_message', 'text' => $reply]]);
$say(['type' => 'turn.completed', 'usage' => ['input_tokens' => 120, 'cached_input_tokens' => 0, 'output_tokens' => 30]]);
