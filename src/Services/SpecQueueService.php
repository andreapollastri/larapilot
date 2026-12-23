<?php

declare(strict_types=1);

namespace Larapilot\Services;

/**
 * The order the stories are worked in: the version the work is on first,
 * then the open ones in order, then priority and code — and never a planned
 * story before the ones it is blocked by.
 *
 * `spec-next` and `next` both ask here, so an agent that follows one never
 * hears something else from the other.
 */
class SpecQueueService
{
    public function __construct(
        protected SpecService $specs,
        protected ConfigService $config,
        protected VersionService $versions,
        protected StoryBranchService $branches,
    ) {}

    /**
     * The first story of a status, with the ones passed over because a
     * blocker of theirs is not implemented yet.
     *
     * @param  list<string>|null  $versions  Only the stories of these versions (`none` for no version)
     * @param  list<string>  $skip  Codes to leave out
     * @return array{data: array<string, mixed>|null, waiting: list<array{spec: string, blocked_by: list<array{spec: string, status: string}>}>, current: string|null}
     */
    public function first(string $status, ?array $versions = null, array $skip = []): array
    {
        $ranks = [];
        $current = null;
        $all = array_values(array_filter(
            array_map(static fn (array $spec): string => (string) ($spec['code'] ?? ''), $this->specs->allSpecs()),
            static fn (string $code): bool => ! in_array($code, $skip, true)
        ));
        $only = $skip === [] ? null : $all;

        if ($versions !== null) {
            $assigned = $this->versions->assignments();
            $only = array_values(array_filter(
                $all,
                static fn (string $code): bool => in_array($assigned[$code] ?? VersionService::NONE, $versions, true)
            ));
        } elseif ($this->config->releaseModeEnabled()) {
            // The version the work is on goes first, then the open ones in
            // order: a version is finished before the next is started.
            $current = $this->versions->current()['version'] ?? null;
            $ranks = $this->versions->ranks(null, $current);
        }

        // A planned story waits for the stories it is blocked by: the work it
        // builds on is implemented first, so it never starts on a base without it.
        $waiting = [];

        if (strtoupper($status) === strtoupper($this->config->status('planned'))) {
            $only ??= $all;

            foreach ($this->specs->list($status)['items'] as $spec) {
                $blockers = $this->branches->waitingOn($spec);

                if ($blockers !== []) {
                    $waiting[] = ['spec' => (string) ($spec['code'] ?? ''), 'blocked_by' => $blockers];
                    $only = array_values(array_diff($only, [(string) ($spec['code'] ?? '')]));
                }
            }
        }

        return [
            'data' => $this->specs->next($status, $ranks, $only),
            'waiting' => $waiting,
            'current' => $current,
        ];
    }
}
