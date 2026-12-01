<?php

declare(strict_types=1);

namespace Larapilot\Support\WebAuthn;

/**
 * base64url without padding (RFC 4648 §5): how WebAuthn's binary travels
 * in JSON.
 */
final class Base64Url
{
    public static function encode(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }

    /**
     * @throws WebAuthnException when the text is not base64url
     */
    public static function decode(string $text): string
    {
        if (preg_match('/^[A-Za-z0-9_-]*={0,2}$/', $text) !== 1) {
            throw new WebAuthnException('Not base64url.');
        }

        $decoded = base64_decode(strtr(rtrim($text, '='), '-_', '+/'), true);

        if ($decoded === false) {
            throw new WebAuthnException('Not base64url.');
        }

        return $decoded;
    }
}
