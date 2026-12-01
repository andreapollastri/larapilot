<?php

declare(strict_types=1);

namespace Larapilot\Services\Agent;

use Larapilot\Services\ConfigService;
use Larapilot\Services\CustomSkillService;
use Larapilot\Services\PackagedSkillService;

/**
 * What a slash starts in the chat: the `/larapilot-*` skills of the package
 * and the custom skills of the project.
 *
 * Claude Code runs a skill from its name once it is in `.claude/skills`.
 * An agent that does not — or a skill that was never published to its
 * folder — is told where the skill is and to follow it, which is what the
 * slash means.
 */
class AgentSkills
{
    /**
     * Where each agent of the chat reads its skills, in the project.
     *
     * @var array<string, list<string>>
     */
    protected const FOLDERS = [
        AgentCatalog::CLAUDE => ['.claude/skills'],
        AgentCatalog::CURSOR => ['.cursor/skills', '.agents/skills'],
        AgentCatalog::CODEX => ['.agents/skills', '.codex/skills'],
    ];

    /** @var list<array{name: string, description: string, source: string}>|null */
    protected ?array $listed = null;

    public function __construct(
        protected ConfigService $config,
        protected PackagedSkillService $packaged,
        protected CustomSkillService $custom,
    ) {}

    /**
     * The skills a slash offers, by name.
     *
     * @return list<array{name: string, description: string, source: string}>
     */
    public function list(): array
    {
        if ($this->listed !== null) {
            return $this->listed;
        }

        $skills = [];

        foreach ($this->custom->list() as $skill) {
            $skills[strtolower($skill['name'])] = [
                'name' => $skill['name'],
                'description' => $this->brief((string) ($skill['description'] ?? $skill['summary'] ?? '')),
                'source' => 'project',
            ];
        }

        foreach ($this->packaged->names() as $name) {
            $file = $this->packaged->directory().'/'.$name.'/SKILL.md';
            $meta = is_file($file) ? $this->custom->parseFrontMatter((string) file_get_contents($file)) : [];

            $skills[strtolower($name)] ??= [
                'name' => $name,
                'description' => $this->brief(is_string($meta['description'] ?? null) ? $meta['description'] : ''),
                'source' => 'larapilot',
            ];
        }

        ksort($skills);

        return $this->listed = array_values($skills);
    }

    /**
     * A turn as an agent is given it: as it was written, unless it starts a
     * skill the agent would not find by its name.
     */
    public function prompt(string $agent, string $text): string
    {
        if (preg_match('/^\/([A-Za-z0-9][A-Za-z0-9._-]{0,80})(?:\s+(.*))?$/s', trim($text), $match) !== 1) {
            return $text;
        }

        $name = null;

        foreach ($this->list() as $skill) {
            if (strcasecmp($skill['name'], $match[1]) === 0) {
                $name = $skill['name'];

                break;
            }
        }

        if ($name === null) {
            // A command of the agent itself (/compact, /review): its to make sense of.
            return $text;
        }

        $root = rtrim(str_replace('\\', '/', $this->config->projectRoot()), '/');

        if ($agent === AgentCatalog::CLAUDE && is_file($root.'/.claude/skills/'.$name.'/SKILL.md')) {
            return trim($text);
        }

        $file = $this->locate($agent, $name, $root);

        if ($file === null) {
            return $text;
        }

        $asked = trim($match[2] ?? '');

        return "Run the `{$name}` skill: read `{$file}` and follow it from its first step, as if I had typed `/{$name}`.\n\n"
            .($asked !== '' ? "What I ask of it: {$asked}" : 'I gave it nothing more: start it.');
    }

    /**
     * The file of a skill an agent can open: in its own folder, in the
     * custom skills of the project, or in the package.
     */
    protected function locate(string $agent, string $name, string $root): ?string
    {
        $candidates = array_map(static fn (string $folder): string => $folder.'/'.$name.'/SKILL.md', self::FOLDERS[$agent] ?? []);
        $custom = rtrim(str_replace('\\', '/', $this->custom->directory()), '/').'/'.$name.'/SKILL.md';
        $candidates[] = str_starts_with($custom, $root.'/') ? substr($custom, strlen($root) + 1) : $custom;

        foreach ($candidates as $candidate) {
            if (is_file(str_starts_with($candidate, '/') ? $candidate : $root.'/'.$candidate)) {
                return $candidate;
            }
        }

        $packaged = str_replace('\\', '/', $this->packaged->directory()).'/'.$name.'/SKILL.md';

        if (! is_file($packaged)) {
            return null;
        }

        return str_starts_with($packaged, $root.'/') ? substr($packaged, strlen($root) + 1) : $packaged;
    }

    /**
     * A description cut to what a menu shows: its first sentence or two,
     * without the notes for the agent that follow ("Use when…", "Italian: …").
     */
    protected function brief(string $description): string
    {
        $description = trim(preg_replace('/\s+/', ' ', $description) ?? $description);
        $cut = trim(preg_replace('/\s*(Italian:|Not for\b|Use (when|for)\b).*$/i', '', $description) ?? $description);
        $description = $cut !== '' ? $cut : $description;

        return mb_strlen($description) > 140 ? rtrim(mb_substr($description, 0, 139)).'…' : $description;
    }
}
