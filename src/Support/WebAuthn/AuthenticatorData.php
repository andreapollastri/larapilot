<?php

declare(strict_types=1);

namespace Larapilot\Support\WebAuthn;

/**
 * What the authenticator signs about itself (WebAuthn §6.1): the hash of
 * the relying party it answers for, its flags, its counter — and, on a
 * registration, the new credential with its public key.
 */
final class AuthenticatorData
{
    public const FLAG_UP = 0x01;

    public const FLAG_UV = 0x04;

    public const FLAG_BE = 0x08;

    public const FLAG_BS = 0x10;

    public const FLAG_AT = 0x40;

    public const FLAG_ED = 0x80;

    private function __construct(
        public readonly string $raw,
        public readonly string $rpIdHash,
        public readonly int $flags,
        public readonly int $signCount,
        public readonly ?string $aaguid,
        public readonly ?string $credentialId,
        public readonly ?string $credentialPublicKey,
    ) {}

    /**
     * @throws WebAuthnException when the bytes are not authenticator data
     */
    public static function parse(string $raw): self
    {
        if (strlen($raw) < 37) {
            throw new WebAuthnException('Authenticator data is too short.');
        }

        $rpIdHash = substr($raw, 0, 32);
        $flags = ord($raw[32]);
        $signCount = unpack('N', substr($raw, 33, 4))[1];
        $offset = 37;
        $aaguid = $credentialId = $publicKey = null;

        if (($flags & self::FLAG_AT) !== 0) {
            if (strlen($raw) < $offset + 18) {
                throw new WebAuthnException('Attested credential data is truncated.');
            }

            $aaguid = substr($raw, $offset, 16);
            $length = unpack('n', substr($raw, $offset + 16, 2))[1];
            $offset += 18;

            if ($length < 1 || $length > 1023 || strlen($raw) < $offset + $length) {
                throw new WebAuthnException('The credential id is malformed.');
            }

            $credentialId = substr($raw, $offset, $length);
            $offset += $length;

            [, $end] = Cbor::decodeFirst($raw, $offset);
            $publicKey = substr($raw, $offset, $end - $offset);
            $offset = $end;
        }

        if (($flags & self::FLAG_ED) !== 0) {
            [, $offset] = Cbor::decodeFirst($raw, $offset);
        }

        if ($offset !== strlen($raw)) {
            throw new WebAuthnException('Unexpected bytes after the authenticator data.');
        }

        return new self($raw, $rpIdHash, $flags, (int) $signCount, $aaguid, $credentialId, $publicKey);
    }

    public function userPresent(): bool
    {
        return ($this->flags & self::FLAG_UP) !== 0;
    }

    public function userVerified(): bool
    {
        return ($this->flags & self::FLAG_UV) !== 0;
    }

    /**
     * Whether the credential may be synced to other devices, and is.
     */
    public function backedUp(): bool
    {
        return ($this->flags & self::FLAG_BS) !== 0;
    }

    public function aaguidString(): ?string
    {
        if ($this->aaguid === null) {
            return null;
        }

        $hex = bin2hex($this->aaguid);

        return substr($hex, 0, 8).'-'.substr($hex, 8, 4).'-'.substr($hex, 12, 4).'-'.substr($hex, 16, 4).'-'.substr($hex, 20);
    }
}
