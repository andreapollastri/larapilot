<?php

declare(strict_types=1);

use Larapilot\Support\WebAuthn\Base64Url;
use Larapilot\Support\WebAuthn\Cbor;
use Larapilot\Support\WebAuthn\Ceremony;
use Larapilot\Support\WebAuthn\CoseKey;
use Larapilot\Support\WebAuthn\WebAuthnException;
use Larapilot\Tests\Support\VirtualAuthenticator;

$origin = 'https://larapilot.test';
$rpId = 'larapilot.test';

function ceremonyRegister(VirtualAuthenticator $authenticator, string $challenge, string $origin, string $rpId, array $overrides = []): array
{
    $body = $authenticator->register(Base64Url::encode($challenge), $origin, $rpId, $overrides);

    return Ceremony::register(
        Base64Url::decode($body['response']['clientDataJSON']),
        Base64Url::decode($body['response']['attestationObject']),
        $challenge,
        $rpId,
        [$origin],
    );
}

function ceremonyAssert(VirtualAuthenticator $authenticator, array $credential, string $challenge, string $origin, string $rpId, int $stored = 0, array $overrides = []): array
{
    $body = $authenticator->assert(Base64Url::encode($challenge), $origin, null, $rpId, $overrides);

    return Ceremony::authenticate(
        Base64Url::decode($body['response']['clientDataJSON']),
        Base64Url::decode($body['response']['authenticatorData']),
        Base64Url::decode($body['response']['signature']),
        $challenge,
        $rpId,
        [$origin],
        $credential['public_key'],
        $stored,
    );
}

it('round-trips CBOR maps, lists, byte strings, and negative keys', function (): void {
    $encoded = Cbor::encode(['fmt' => 'none', 'n' => [1, -2, 300, 70000], 7 => Cbor::bytes("\x00\xff"), -3 => true]);

    expect(Cbor::decode($encoded))->toBe(['fmt' => 'none', 'n' => [1, -2, 300, 70000], 7 => "\x00\xff", -3 => true]);
    expect(fn () => Cbor::decode($encoded."\x00"))->toThrow(WebAuthnException::class);
    expect(fn () => Cbor::decode("\x5f"))->toThrow(WebAuthnException::class);
    expect(fn () => Cbor::decode("\x59\xff\xff"))->toThrow(WebAuthnException::class);
});

it('decodes base64url with or without padding and refuses anything else', function (): void {
    expect(Base64Url::decode(Base64Url::encode("\xfb\xff\xfe")))->toBe("\xfb\xff\xfe")
        ->and(Base64Url::decode('YQ'))->toBe('a')
        ->and(Base64Url::decode('YQ=='))->toBe('a');

    expect(fn () => Base64Url::decode('a+b/'))->toThrow(WebAuthnException::class);
});

it('registers and verifies a passkey for every supported algorithm', function (int $algorithm) use ($origin, $rpId): void {
    $authenticator = new VirtualAuthenticator($algorithm);
    $credential = ceremonyRegister($authenticator, random_bytes(32), $origin, $rpId);

    expect($credential['id'])->toBe($authenticator->id())
        ->and($credential['algorithm'])->toBe($algorithm)
        ->and($credential['user_verified'])->toBeTrue()
        ->and($credential['aaguid'])->toBe('00000000-0000-0000-0000-000000000000');

    $result = ceremonyAssert($authenticator, $credential, random_bytes(32), $origin, $rpId);

    expect($result['sign_count'])->toBe(1);
})->with([
    'ES256' => [CoseKey::ES256],
    'EdDSA' => [CoseKey::EDDSA],
    'RS256' => [CoseKey::RS256],
]);

it('refuses a ceremony with the wrong challenge, origin, type, or relying party', function () use ($origin, $rpId): void {
    $authenticator = new VirtualAuthenticator;
    $challenge = random_bytes(32);
    $body = $authenticator->register(Base64Url::encode($challenge), $origin, $rpId);
    $clientData = Base64Url::decode($body['response']['clientDataJSON']);
    $attestation = Base64Url::decode($body['response']['attestationObject']);

    expect(fn () => Ceremony::register($clientData, $attestation, random_bytes(32), $rpId, [$origin]))
        ->toThrow(WebAuthnException::class, 'challenge');
    expect(fn () => Ceremony::register($clientData, $attestation, $challenge, $rpId, ['https://evil.test']))
        ->toThrow(WebAuthnException::class, 'origin');
    expect(fn () => Ceremony::register($clientData, $attestation, $challenge, 'other.test', [$origin]))
        ->toThrow(WebAuthnException::class, 'relying party');

    $get = $authenticator->assert(Base64Url::encode($challenge), $origin, null, $rpId);

    expect(fn () => Ceremony::register(Base64Url::decode($get['response']['clientDataJSON']), $attestation, $challenge, $rpId, [$origin]))
        ->toThrow(WebAuthnException::class, 'webauthn.create');

    expect(fn () => ceremonyRegister($authenticator, $challenge, $origin, $rpId, ['crossOrigin' => true]))
        ->toThrow(WebAuthnException::class, 'cross-origin');
});

it('asks for user verification', function () use ($origin, $rpId): void {
    $authenticator = new VirtualAuthenticator;
    $authenticator->flags = 0x01; // present, not verified

    expect(fn () => ceremonyRegister($authenticator, random_bytes(32), $origin, $rpId))
        ->toThrow(WebAuthnException::class, 'not verified');
});

it('refuses a forged signature and a counter that goes backwards', function () use ($origin, $rpId): void {
    $authenticator = new VirtualAuthenticator;
    $credential = ceremonyRegister($authenticator, random_bytes(32), $origin, $rpId);

    $impostor = new VirtualAuthenticator;
    $impostor->credentialId = $authenticator->credentialId;

    expect(fn () => ceremonyAssert($impostor, $credential, random_bytes(32), $origin, $rpId))
        ->toThrow(WebAuthnException::class, 'signature does not verify');

    $authenticator->counter = 4;

    expect(fn () => ceremonyAssert($authenticator, $credential, random_bytes(32), $origin, $rpId, 9))
        ->toThrow(WebAuthnException::class, 'cloned');

    // A synced passkey sends zero every time: that is not a clone.
    $synced = new VirtualAuthenticator;
    $syncedCredential = ceremonyRegister($synced, random_bytes(32), $origin, $rpId);
    $synced->counter = -1;

    expect(ceremonyAssert($synced, $syncedCredential, random_bytes(32), $origin, $rpId)['sign_count'])->toBe(0);
});
