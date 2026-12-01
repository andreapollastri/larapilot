<?php

declare(strict_types=1);

namespace Larapilot\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Larapilot\Services\Auth\AccessPolicy;
use Larapilot\Services\Auth\AuthAuditService;
use Larapilot\Services\Auth\DashboardSession;
use Larapilot\Services\Auth\PasskeyService;
use Larapilot\Services\ConfigService;
use Larapilot\Services\DashboardAuthService;
use Larapilot\Support\WebAuthn\WebAuthnException;

/**
 * Passkeys: the sign-in with one at the door, and — behind the gate, from
 * one's own account — adding, renaming, and removing them. The two
 * ceremonies speak JSON to the script of the page; everything else is a
 * form, like the rest of the dashboard.
 */
class PasskeyController
{
    public function __construct(
        protected ConfigService $config,
        protected PasskeyService $passkeys,
        protected DashboardSession $session,
        protected DashboardAuthService $users,
        protected AccessPolicy $policy,
        protected AuthAuditService $audit,
    ) {}

    // ---- the door ----

    public function loginOptions(Request $request): JsonResponse
    {
        $this->guardDoor();

        $locked = $this->session->passkeyLockedFor($request);

        if ($locked > 0) {
            return response()->json(['message' => "Too many attempts. Try again in {$locked} seconds."], 429);
        }

        return response()->json($this->passkeys->authenticationOptions($request));
    }

    public function login(Request $request): JsonResponse
    {
        $this->guardDoor();

        $locked = $this->session->passkeyLockedFor($request);

        if ($locked > 0) {
            return response()->json(['message' => "Too many attempts. Try again in {$locked} seconds."], 429);
        }

        try {
            $result = $this->passkeys->authenticate((array) $request->input('credential', []), $request);
        } catch (WebAuthnException $exception) {
            $this->session->passkeyFailed($request, $exception->getMessage());

            return response()->json(['message' => 'This passkey was not accepted. Use another one, or sign in with your password.'], 422);
        }

        if (! $this->session->signInWithPasskey($result['user'], $result['id'], $request)) {
            return response()->json(['message' => 'This passkey was not accepted. Use another one, or sign in with your password.'], 422);
        }

        return response()->json(['redirect' => redirect()->intended(route('larapilot.dashboard.index'))->getTargetUrl()]);
    }

    // ---- one's own passkeys ----

    public function registerOptions(Request $request): JsonResponse
    {
        $user = $this->signedIn();

        if ($user === null) {
            return response()->json(['message' => 'Sign in first.'], 401);
        }

        if (count($this->users->passkeys($user)) >= DashboardAuthService::PASSKEYS_MAX) {
            return response()->json(['message' => 'You keep '.DashboardAuthService::PASSKEYS_MAX.' passkeys already: remove one first.'], 422);
        }

        return response()->json($this->passkeys->registrationOptions($user, $request));
    }

    public function register(Request $request): JsonResponse
    {
        $user = $this->signedIn();

        if ($user === null) {
            return response()->json(['message' => 'Sign in first.'], 401);
        }

        try {
            $passkey = $this->passkeys->register(
                $user,
                (array) $request->input('credential', []),
                mb_substr(trim((string) $request->input('name', '')), 0, 200),
                $request,
            );
        } catch (WebAuthnException $exception) {
            $this->audit->record('passkey.failed', ['user' => $user, 'actor' => $user, 'reason' => mb_substr($exception->getMessage(), 0, 120)]);

            return response()->json(['message' => 'The passkey was not added: '.$exception->getMessage()], 422);
        }

        $this->audit->record('passkey.added', ['user' => $user, 'actor' => $user, 'passkey' => $passkey['name']]);

        session()->flash('larapilot_success', "Passkey “{$passkey['name']}” added. Next time, sign in with it — no password, no code.");

        return response()->json(['redirect' => route('larapilot.dashboard.account').'#passkeys']);
    }

    public function rename(Request $request, string $passkey): RedirectResponse
    {
        $user = $this->signedIn();

        if ($user === null) {
            return redirect()->route('larapilot.dashboard.index');
        }

        try {
            $this->users->renamePasskey($user, $passkey, (string) $request->input('name', ''));
        } catch (InvalidArgumentException) {
            abort(404);
        }

        return $this->back('The passkey is renamed.');
    }

    public function destroy(string $passkey): RedirectResponse
    {
        $user = $this->signedIn();

        if ($user === null) {
            return redirect()->route('larapilot.dashboard.index');
        }

        $current = $this->session->viaPasskey() === $passkey;

        if (! $this->users->removePasskey($user, $passkey)) {
            abort(404);
        }

        $this->audit->record('passkey.removed', ['user' => $user, 'actor' => $user]);

        if ($current) {
            // The session stood on that passkey: it goes with it.
            return redirect()->route('larapilot.auth.login')->with('larapilot_success', 'The passkey you signed in with is removed, and so is this session. Sign in again.');
        }

        return $this->back('The passkey is removed. It no longer opens the dashboard — delete it from your device or password manager too.');
    }

    protected function signedIn(): ?string
    {
        if (! $this->config->dashboardBrowsable() || ! $this->passkeys->enabled()) {
            abort(404);
        }

        return $this->session->user()['name'] ?? null;
    }

    protected function back(string $message): RedirectResponse
    {
        return redirect()->to(route('larapilot.dashboard.account').'#passkeys')->with('larapilot_success', $message);
    }

    protected function guardDoor(): void
    {
        if (! $this->config->dashboardBrowsable() || ! $this->passkeys->enabled() || ! $this->policy->requiresSignIn() || ! $this->users->hasUsers()) {
            abort(404);
        }
    }
}
