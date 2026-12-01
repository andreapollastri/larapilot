<?php

declare(strict_types=1);

namespace Larapilot\Tests\Support;

use Larapilot\Support\WebAuthn\Base64Url;
use Larapilot\Support\WebAuthn\Cbor;
use Larapilot\Support\WebAuthn\CoseKey;
use OpenSSLAsymmetricKey;

/**
 * A software authenticator for the tests: it makes a key pair, answers a
 * registration with attestation "none", and signs assertions — byte for
 * byte what a browser posts after `navigator.credentials.create()` and
 * `.get()`, with every flag and the counter under the test's control.
 */
final class VirtualAuthenticator
{
    public string $credentialId;

    public int $counter = 0;

    public int $flags = 0x01 | 0x04; // UP + UV

    private OpenSSLAsymmetricKey|string $privateKey;

    private string $coseKey;

    public function __construct(public readonly int $algorithm = CoseKey::ES256)
    {
        $this->credentialId = random_bytes(16);

        if ($algorithm === CoseKey::EDDSA) {
            $pair = sodium_crypto_sign_keypair();
            $this->privateKey = sodium_crypto_sign_secretkey($pair);
            $this->coseKey = Cbor::encode([1 => 1, 3 => -8, -1 => 6, -2 => Cbor::bytes(sodium_crypto_sign_publickey($pair))]);

            return;
        }

        if ($algorithm === CoseKey::RS256) {
            $key = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_RSA, 'private_key_bits' => 2048]);
            $details = openssl_pkey_get_details($key);
            $this->privateKey = $key;
            $this->coseKey = Cbor::encode([1 => 3, 3 => -257, -1 => Cbor::bytes($details['rsa']['n']), -2 => Cbor::bytes($details['rsa']['e'])]);

            return;
        }

        $key = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1']);
        $details = openssl_pkey_get_details($key);
        $this->privateKey = $key;
        $this->coseKey = Cbor::encode([
            1 => 2,
            3 => -7,
            -1 => 1,
            -2 => Cbor::bytes(str_pad($details['ec']['x'], 32, "\0", STR_PAD_LEFT)),
            -3 => Cbor::bytes(str_pad($details['ec']['y'], 32, "\0", STR_PAD_LEFT)),
        ]);
    }

    public function id(): string
    {
        return Base64Url::encode($this->credentialId);
    }

    /**
     * The body a browser posts after `create()`.
     *
     * @return array{id: string, rawId: string, type: string, response: array{clientDataJSON: string, attestationObject: string, transports: list<string>}}
     */
    public function register(string $challenge, string $origin, string $rpId = 'localhost', array $clientOverrides = []): array
    {
        $clientData = $this->clientData('webauthn.create', $challenge, $origin, $clientOverrides);
        $authData = hash('sha256', $rpId, true)
            .chr($this->flags | 0x40)
            .pack('N', $this->counter)
            .str_repeat("\0", 16)
            .pack('n', strlen($this->credentialId))
            .$this->credentialId
            .$this->coseKey;

        $attestation = Cbor::encode(['fmt' => 'none', 'attStmt' => [], 'authData' => Cbor::bytes($authData)]);

        return [
            'id' => $this->id(),
            'rawId' => $this->id(),
            'type' => 'public-key',
            'response' => [
                'clientDataJSON' => Base64Url::encode($clientData),
                'attestationObject' => Base64Url::encode($attestation),
                'transports' => ['internal', 'hybrid'],
            ],
        ];
    }

    /**
     * The body a browser posts after `get()`.
     *
     * @return array{id: string, rawId: string, type: string, response: array{clientDataJSON: string, authenticatorData: string, signature: string, userHandle: string|null}}
     */
    public function assert(string $challenge, string $origin, ?string $userHandle = null, string $rpId = 'localhost', array $clientOverrides = []): array
    {
        $this->counter++;

        $clientData = $this->clientData('webauthn.get', $challenge, $origin, $clientOverrides);
        $authData = hash('sha256', $rpId, true).chr($this->flags).pack('N', $this->counter);
        $signed = $authData.hash('sha256', $clientData, true);

        if ($this->algorithm === CoseKey::EDDSA) {
            $signature = sodium_crypto_sign_detached($signed, $this->privateKey);
        } else {
            openssl_sign($signed, $signature, $this->privateKey, OPENSSL_ALGO_SHA256);
        }

        return [
            'id' => $this->id(),
            'rawId' => $this->id(),
            'type' => 'public-key',
            'response' => [
                'clientDataJSON' => Base64Url::encode($clientData),
                'authenticatorData' => Base64Url::encode($authData),
                'signature' => Base64Url::encode($signature),
                'userHandle' => $userHandle,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function clientData(string $type, string $challenge, string $origin, array $overrides): string
    {
        return json_encode(array_merge([
            'type' => $type,
            'challenge' => $challenge,
            'origin' => $origin,
            'crossOrigin' => false,
        ], $overrides), JSON_UNESCAPED_SLASHES);
    }
}
