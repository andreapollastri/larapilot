<?php

declare(strict_types=1);

namespace Larapilot\Support\WebAuthn;

/**
 * A byte string for `Cbor::encode()`, which would otherwise write a PHP
 * string as text.
 */
final class CborBytes
{
    public function __construct(public readonly string $bytes) {}
}
