<?php

declare(strict_types=1);

namespace Larapilot\Services\Agent;

/**
 * What Claude Code may run without asking again in a conversation: the rules
 * the person added with "Always allow" on a permission request, in Claude
 * Code's own syntax — `Bash(npm run build:*)`, `Edit`, `mcp__server__tool`.
 *
 * A rule is the one the CLI suggests with the request, or one derived from
 * a plain command; a line with shell syntax in it gets none — nothing
 * narrow enough says what it is.
 */
final class AgentRules
{
    /** Runners whose first words name the command: `php artisan migrate`, `npm run build`, `composer install`. */
    private const RUNNERS = [
        'php artisan' => 3, 'npm run' => 3, 'pnpm run' => 3, 'yarn run' => 3, 'bun run' => 3,
        'composer' => 2, 'npm' => 2, 'pnpm' => 2, 'yarn' => 2, 'bun' => 2, 'npx' => 2, 'git' => 2,
    ];

    /**
     * Claude Code's rule syntax, kept to what `--allowedTools` takes safely as one argument.
     */
    public static function valid(string $rule): bool
    {
        return strlen($rule) <= 500 && preg_match('/^[A-Za-z][\w-]*(\([^()\n]+\))?$/', $rule) === 1;
    }

    /**
     * The rule "Always allow" would add for a request, or null.
     *
     * @param  array<string, mixed>  $input
     * @param  list<string>  $suggested  the rules the CLI came with
     */
    public static function suggest(string $tool, array $input, array $suggested = []): ?string
    {
        foreach ($suggested as $rule) {
            if (self::valid($rule)) {
                return $rule;
            }
        }

        if ($tool === 'Bash') {
            return self::forCommand(is_string($input['command'] ?? null) ? $input['command'] : '');
        }

        // A tool of an MCP server is one action: allowing it means that tool, nothing wider.
        return str_starts_with($tool, 'mcp__') && self::valid($tool) ? $tool : null;
    }

    /**
     * `Bash(npm run build:*)` for `npm run build --watch`; null for a line with shell syntax.
     */
    public static function forCommand(string $command): ?string
    {
        $command = trim($command);

        if ($command === '' || preg_match('/[;&|<>`$\n\\\\]|\(|\)/', $command) === 1) {
            return null;
        }

        $words = preg_split('/\s+/', $command) ?: [];
        $take = self::RUNNERS[implode(' ', array_slice($words, 0, 2))] ?? self::RUNNERS[$words[0]] ?? null;

        if ($take === null) {
            // A binary of the project (vendor/bin/pest): it, with any arguments; anything else exactly as asked.
            $take = preg_match('#^(\./)?(vendor/bin|node_modules/\.bin)/[\w.-]+$#', $words[0]) === 1 ? 1 : count($words);
        }

        $rule = 'Bash('.implode(' ', array_slice($words, 0, $take)).':*)';

        return self::valid($rule) ? $rule : null;
    }

    /**
     * What a person reads for a rule: `npm run build …` for `Bash(npm run build:*)`.
     */
    public static function label(string $rule): string
    {
        if (preg_match('/^Bash\((.+?)(:\*| \*)?\)$/', $rule, $match) === 1) {
            return $match[1].(isset($match[2]) ? ' …' : '');
        }

        return $rule;
    }

    /**
     * The allow rules the CLI suggests with a request ("don't ask again for
     * …"), back in rule syntax.
     *
     * @return list<string>
     */
    public static function fromSuggestions(mixed $updates): array
    {
        $rules = [];

        foreach (is_array($updates) ? $updates : [] as $update) {
            if (! is_array($update) || ($update['type'] ?? null) !== 'addRules' || ($update['behavior'] ?? null) !== 'allow' || ! is_array($update['rules'] ?? null)) {
                continue;
            }

            foreach ($update['rules'] as $rule) {
                if (! is_array($rule) || ! is_string($rule['toolName'] ?? null)) {
                    continue;
                }

                $written = is_string($rule['ruleContent'] ?? null) && $rule['ruleContent'] !== ''
                    ? $rule['toolName'].'('.$rule['ruleContent'].')'
                    : $rule['toolName'];

                if (self::valid($written)) {
                    $rules[] = $written;
                }
            }
        }

        return array_values(array_unique($rules));
    }

    /**
     * `Bash(npm run build:*)` as the CLI's permission updates have it:
     * the tool, and what of it.
     *
     * @return array{toolName: string, ruleContent?: string}
     */
    public static function value(string $rule): array
    {
        $open = strpos($rule, '(');

        return $open === false
            ? ['toolName' => $rule]
            : ['toolName' => substr($rule, 0, $open), 'ruleContent' => substr($rule, $open + 1, -1)];
    }
}
