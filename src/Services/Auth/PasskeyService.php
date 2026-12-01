<?php

declare(strict_types=1);

namespace Larapilot\Services\Auth;

use Illuminate\Http\Request;
use Larapilot\Services\DashboardAuthService;
use Larapilot\Support\WebAuthn\Base64Url;
use Larapilot\Support\WebAuthn\Ceremony;
use Larapilot\Support\WebAuthn\CoseKey;
use Larapilot\Support\WebAuthn\WebAuthnException;

/**
 * Passkeys on the dashboard: the options a browser needs to make one or to
 * sign in with one, and the check of what it sends back.
 *
 * The challenge of a ceremony lives in the session — one at a time, for
 * five minutes, good once. User verification (the PIN, the fingerprint,
 * the face) is required on both ceremonies: a passkey stands for the
 * password and the second factor together, so it has to prove both.
 * The sign-in is discoverable — the browser offers the passkeys it holds
 * for this site, and nobody types a name.
 */
final class PasskeyService
{
    public const CHALLENGE = 'larapilot_webauthn';

    public const CHALLENGE_TTL = 300;

    /** Largest field a browser sends, base64url: far above any real one. */
    private const FIELD_MAX = 65536;

    public function __construct(
        protected DashboardAuthService $users,
        protected AccessPolicy $policy,
    ) {}

    public function enabled(): bool
    {
        return filter_var(config('larapilot.dashboard_route.auth.passkeys.enabled', true), FILTER_VALIDATE_BOOL);
    }

    public function rpId(Request $request): string
    {
        $configured = config('larapilot.dashboard_route.auth.passkeys.rp_id');

        return is_string($configured) && trim($configured) !== '' ? strtolower(trim($configured)) : strtolower($request->getHost());
    }

    public function rpName(): string
    {
        $name = config('larapilot.dashboard_route.auth.passkeys.rp_name');

        return is_string($name) && trim($name) !== '' ? trim($name) : 'Larapilot';
    }

    /**
     * @return list<string>
     */
    public function origins(Request $request): array
    {
        $configured = config('larapilot.dashboard_route.auth.passkeys.origins');

        if (is_string($configured) && trim($configured) !== '') {
            return array_values(array_filter(array_map('trim', explode(',', $configured))));
        }

        if (is_array($configured) && $configured !== []) {
            return array_values(array_filter($configured, 'is_string'));
        }

        return [$request->getSchemeAndHttpHost()];
    }

    public function timeout(): int
    {
        return max(30000, (int) config('larapilot.dashboard_route.auth.passkeys.timeout', 120000));
    }

    /**
     * `PublicKeyCredentialCreationOptions` for a new passkey of a user, as JSON.
     *
     * @return array<string, mixed>
     */
    public function registrationOptions(string $username, Request $request): array
    {
        $challenge = $this->issue('register', $username);

        return [
            'challenge' => Base64Url::encode($challenge),
            'rp' => ['id' => $this->rpId($request), 'name' => $this->rpName()],
            'user' => [
                'id' => $this->users->webauthnId($username),
                'name' => $username,
                'displayName' => $username,
            ],
            'pubKeyCredParams' => array_map(
                static fn (int $algorithm): array => ['type' => 'public-key', 'alg' => $algorithm],
                CoseKey::supported(),
            ),
            'timeout' => $this->timeout(),
            'attestation' => 'none',
            'authenticatorSelection' => [
                'residentKey' => 'required',
                'requireResidentKey' => true,
                'userVerification' => 'required',
            ],
            'excludeCredentials' => array_map(
                static fn (array $passkey): array => array_filter([
                    'type' => 'public-key',
                    'id' => $passkey['id'],
                    'transports' => $passkey['transports'] !== [] ? $passkey['transports'] : null,
                ], static fn (mixed $value): bool => $value !== null),
                $this->users->passkeys($username),
            ),
        ];
    }

    /**
     * Check what `navigator.credentials.create()` gave and keep the passkey.
     *
     * @param  array<string, mixed>  $credential
     * @return array{id: string, name: string}
     *
     * @throws WebAuthnException when the ceremony does not verify
     */
    public function register(string $username, array $credential, string $name, Request $request): array
    {
        $challenge = $this->redeem('register', $username);
        $response = is_array($credential['response'] ?? null) ? $credential['response'] : [];

        $verified = Ceremony::register(
            $this->field($response, 'clientDataJSON'),
            $this->field($response, 'attestationObject'),
            $challenge,
            $this->rpId($request),
            $this->origins($request),
        );

        $transports = is_array($response['transports'] ?? null) ? array_values($response['transports']) : [];

        try {
            $this->users->addPasskey($username, $verified, $name, $transports);
        } catch (\InvalidArgumentException $exception) {
            throw new WebAuthnException($exception->getMessage(), 0, $exception);
        }

        $kept = $this->users->findPasskey($verified['id']);

        return ['id' => $verified['id'], 'name' => $kept['passkey']['name'] ?? $name];
    }

    /**
     * `PublicKeyCredentialRequestOptions` for a sign-in, as JSON: no list of
     * credentials, so the browser offers whatever passkey it holds here.
     *
     * @return array<string, mixed>
     */
    public function authenticationOptions(Request $request): array
    {
        $challenge = $this->issue('login', null);

        return [
            'challenge' => Base64Url::encode($challenge),
            'rpId' => $this->rpId($request),
            'timeout' => $this->timeout(),
            'userVerification' => 'required',
            'allowCredentials' => [],
        ];
    }

    /**
     * Check what `navigator.credentials.get()` gave: whose passkey it is,
     * and that its signature verifies.
     *
     * @param  array<string, mixed>  $credential
     * @return array{user: string, id: string, name: string}
     *
     * @throws WebAuthnException when the ceremony does not verify
     */
    public function authenticate(array $credential, Request $request): array
    {
        $challenge = $this->redeem('login', null);
        $response = is_array($credential['response'] ?? null) ? $credential['response'] : [];
        $id = is_string($credential['rawId'] ?? null) ? $credential['rawId'] : (is_string($credential['id'] ?? null) ? $credential['id'] : '');

        if ($id === '' || strlen($id) > 1400) {
            throw new WebAuthnException('No credential id.');
        }

        $id = Base64Url::encode(Base64Url::decode($id));
        $found = $this->users->findPasskey($id);

        if ($found === null) {
            throw new WebAuthnException('This passkey is not registered here.');
        }

        $handle = $response['userHandle'] ?? null;

        if (is_string($handle) && $handle !== '' && ! hash_equals((string) $found['webauthn_id'], Base64Url::encode(Base64Url::decode($handle)))) {
            throw new WebAuthnException('The user handle does not match the passkey.');
        }

        $result = Ceremony::authenticate(
            $this->field($response, 'clientDataJSON'),
            $this->field($response, 'authenticatorData'),
            $this->field($response, 'signature'),
            $challenge,
            $this->rpId($request),
            $this->origins($request),
            $found['passkey']['public_key'],
            $found['passkey']['sign_count'],
        );

        $this->users->touchPasskey($found['user'], $id, $result['sign_count'], $result['backed_up']);

        return ['user' => $found['user'], 'id' => $id, 'name' => $found['passkey']['name']];
    }

    /**
     * A fresh challenge for one ceremony, in place of any other.
     */
    protected function issue(string $purpose, ?string $username): string
    {
        $challenge = random_bytes(32);

        session()->put(self::CHALLENGE, [
            'purpose' => $purpose,
            'user' => $username,
            'challenge' => Base64Url::encode($challenge),
            'at' => time(),
        ]);

        return $challenge;
    }

    /**
     * The challenge of the ceremony under way — gone from the session as it
     * is read, so it is good once.
     *
     * @throws WebAuthnException
     */
    protected function redeem(string $purpose, ?string $username): string
    {
        $stored = session()->pull(self::CHALLENGE);

        if (! is_array($stored) || ($stored['purpose'] ?? null) !== $purpose || ! is_string($stored['challenge'] ?? null)) {
            throw new WebAuthnException('No ceremony was started: ask for the options first.');
        }

        if (($stored['user'] ?? null) !== $username) {
            throw new WebAuthnException('The ceremony was started for another user.');
        }

        if (time() - (int) ($stored['at'] ?? 0) > self::CHALLENGE_TTL) {
            throw new WebAuthnException('The ceremony took too long: start again.');
        }

        return Base64Url::decode($stored['challenge']);
    }

    /**
     * @param  array<string, mixed>  $response
     *
     * @throws WebAuthnException
     */
    protected function field(array $response, string $key): string
    {
        $value = $response[$key] ?? null;

        if (! is_string($value) || $value === '' || strlen($value) > self::FIELD_MAX) {
            throw new WebAuthnException("The response has no {$key}.");
        }

        return Base64Url::decode($value);
    }
}
