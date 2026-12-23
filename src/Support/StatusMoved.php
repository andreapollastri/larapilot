<?php

declare(strict_types=1);

namespace Larapilot\Support;

/**
 * A story changed status between the check of a transition and its write:
 * another session, the dashboard, or a tracker moved it meanwhile. The
 * transition is refused rather than written over that move.
 */
final class StatusMoved extends \RuntimeException
{
    /**
     * @param  list<string>  $expected
     */
    public function __construct(public readonly string $spec, public readonly string $status, public readonly array $expected)
    {
        parent::__construct("{$spec} moved to {$status} meanwhile: another session changed it.");
    }
}
