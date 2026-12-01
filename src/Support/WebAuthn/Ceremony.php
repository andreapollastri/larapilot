<?php

declare(strict_types=1);

namespace Larapilot\Support\WebAuthn;

/**
 * The two WebAuthn ceremonies a relying party checks — registration
 * (§7.1) and authentication (§7.2) — with no framework and no session:
 * the caller brings the challenge it issued, the relying party id, and
 * the origins it accepts, and gets back what to keep or an exception.
 *
 * Attestation is not asked for (`"none"`): a passkey here proves the
 * person, not the make of the authenticator, so `attStmt` is not read.
 */
final class Ceremony
{
    /**
     * A new credential, from `navigator.credentials.create()`.
     *
     * @param  list<string>  $origins
     * @return array{id: string, public_key: string, algorithm: int, sign_count: int, aaguid: string|null, backed_up: bool, user_verified: bool}
     *
     * @throws WebAuthnException when anything does not verify
     */
    public static function register(
        string $clientDataJson,
        string $attestationObject,
        string $challenge,
        string $rpId,
        array $origins,
        bool $requireUserVerification = true,
    ): array {
        self::clientData($clientDataJson, 'webauthn.create', $challenge, $origins);

        $attestation = Cbor::decode($attestationObject);

        if (! is_array($attestation) || ! is_string($attestation['authData'] ?? null) || ! is_string($attestation['fmt'] ?? null)) {
            throw new WebAuthnException('The attestation object is malformed.');
        }

        $data = AuthenticatorData::parse($attestation['authData']);

        self::authenticator($data, $rpId, $requireUserVerification);

        if ($data->credentialId === null || $data->credentialPublicKey === null) {
            throw new WebAuthnException('The authenticator returned no credential.');
        }

        $key = CoseKey::fromCbor($data->credentialPublicKey);

        return [
            'id' => Base64Url::encode($data->credentialId),
            'public_key' => Base64Url::encode($data->credentialPublicKey),
            'algorithm' => $key->algorithm,
            'sign_count' => $data->signCount,
            'aaguid' => $data->aaguidString(),
            'backed_up' => $data->backedUp(),
            'user_verified' => $data->userVerified(),
        ];
    }

    /**
     * A sign-in, from `navigator.credentials.get()`, against the public key
     * kept at registration.
     *
     * @param  list<string>  $origins
     * @return array{sign_count: int, backed_up: bool, user_verified: bool}
     *
     * @throws WebAuthnException when anything does not verify
     */
    public static function authenticate(
        string $clientDataJson,
        string $authenticatorData,
        string $signature,
        string $challenge,
        string $rpId,
        array $origins,
        string $publicKey,
        int $storedSignCount,
        bool $requireUserVerification = true,
    ): array {
        self::clientData($clientDataJson, 'webauthn.get', $challenge, $origins);

        $data = AuthenticatorData::parse($authenticatorData);

        self::authenticator($data, $rpId, $requireUserVerification);

        $key = CoseKey::fromCbor(Base64Url::decode($publicKey));

        if (! $key->verify($authenticatorData.hash('sha256', $clientDataJson, true), $signature)) {
            throw new WebAuthnException('The signature does not verify.');
        }

        // A counter that does not move forward means two authenticators hold
        // the same key — unless both are zero, which synced passkeys send.
        if (($data->signCount !== 0 || $storedSignCount !== 0) && $data->signCount <= $storedSignCount) {
            throw new WebAuthnException('The signature counter went backwards: the credential may be cloned.');
        }

        return [
            'sign_count' => $data->signCount,
            'backed_up' => $data->backedUp(),
            'user_verified' => $data->userVerified(),
        ];
    }

    /**
     * @param  list<string>  $origins
     *
     * @throws WebAuthnException
     */
    private static function clientData(string $json, string $type, string $challenge, array $origins): void
    {
        $data = json_decode($json, true);

        if (! is_array($data)) {
            throw new WebAuthnException('The client data is not JSON.');
        }

        if (($data['type'] ?? null) !== $type) {
            throw new WebAuthnException("The client data is not of type {$type}.");
        }

        if (! is_string($data['challenge'] ?? null) || ! hash_equals(Base64Url::encode($challenge), rtrim($data['challenge'], '='))) {
            throw new WebAuthnException('The challenge does not match the one issued.');
        }

        $origin = is_string($data['origin'] ?? null) ? rtrim($data['origin'], '/') : '';

        if (! in_array($origin, array_map(static fn (string $allowed): string => rtrim($allowed, '/'), $origins), true)) {
            throw new WebAuthnException("The origin {$origin} is not accepted.");
        }

        if (($data['crossOrigin'] ?? false) === true) {
            throw new WebAuthnException('A cross-origin ceremony is not accepted.');
        }
    }

    /**
     * @throws WebAuthnException
     */
    private static function authenticator(AuthenticatorData $data, string $rpId, bool $requireUserVerification): void
    {
        if (! hash_equals(hash('sha256', $rpId, true), $data->rpIdHash)) {
            throw new WebAuthnException('The credential belongs to another relying party.');
        }

        if (! $data->userPresent()) {
            throw new WebAuthnException('The user was not present.');
        }

        if ($requireUserVerification && ! $data->userVerified()) {
            throw new WebAuthnException('The user was not verified (PIN or biometrics).');
        }

        // A credential cannot be backed up without being eligible for it
        // (§6.1.3): flags that say so were not written by an authenticator.
        if (($data->flags & AuthenticatorData::FLAG_BS) !== 0 && ($data->flags & AuthenticatorData::FLAG_BE) === 0) {
            throw new WebAuthnException('The backup flags of the authenticator contradict each other.');
        }
    }
}
