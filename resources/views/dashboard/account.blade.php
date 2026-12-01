@extends('larapilot::dashboard.layout')

@section('title', 'Account')

@push('styles')
<style>
    .account-grid { display: grid; gap: 16px; grid-template-columns: minmax(0, 1fr); }
    @media (min-width: 900px) { .account-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    .account-grid > .wide { grid-column: 1 / -1; }
    .account-grid .card { display: flex; flex-direction: column; gap: 16px; padding: 24px; }
    .card-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; }
    .card-head h3 { display: flex; align-items: center; gap: 8px; margin: 0 0 4px; font-size: 1rem; font-weight: 600; }
    .card-head .hint { margin: 0; }
    .profile { display: flex; align-items: center; gap: 14px; }
    .profile .avatar { display: grid; place-items: center; width: 3rem; height: 3rem; flex: none; border-radius: var(--radius-xl); background: var(--muted); font-size: 1.15rem; font-weight: 600; }
    .profile strong { display: block; font-size: 1rem; }
    .facts { display: grid; gap: 10px; margin: 0; }
    .facts > div { display: grid; grid-template-columns: 120px minmax(0, 1fr); gap: 10px; }
    .facts dt { color: var(--muted-foreground); font-size: 0.8125rem; }
    .facts dd { margin: 0; overflow-wrap: anywhere; }
    .account-form { display: grid; gap: 14px; }
    .account-form .actions { display: flex; flex-wrap: wrap; gap: 8px; }
    .control.otp { font-family: var(--font-mono); font-size: 1.25rem; letter-spacing: 0.3em; text-align: center; }
    .state { display: inline-flex; align-items: center; gap: 6px; padding: 1px 8px; border: 1px solid var(--border); border-radius: var(--radius-md); font-size: 0.75rem; font-weight: 500; color: var(--muted-foreground); }
    .state::before { content: ''; width: 7px; height: 7px; border-radius: 999px; background: var(--status-todo); }
    .state.on::before { background: var(--status-done); }
    .passkey-list { display: grid; margin: 0; padding: 0; list-style: none; border: 1px solid var(--border); border-radius: var(--radius-lg); }
    .passkey-item { display: grid; grid-template-columns: auto minmax(0, 1fr) auto; gap: 12px; align-items: center; padding: 12px 14px; }
    .passkey-item + .passkey-item { border-top: 1px solid var(--border); }
    .passkey-ico { display: grid; place-items: center; width: 2.25rem; height: 2.25rem; border-radius: var(--radius-md); background: var(--muted); }
    .passkey-name { font-weight: 500; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .passkey-meta { color: var(--muted-foreground); font-size: 0.8125rem; }
    .passkey-tags { display: inline-flex; gap: 6px; margin-left: 6px; vertical-align: 1px; }
    .tag { padding: 0 6px; border-radius: var(--radius-sm); background: var(--secondary); color: var(--secondary-foreground); font-size: 0.6875rem; font-weight: 500; }
    .passkey-actions { display: flex; gap: 6px; }
    .passkey-actions details { position: relative; }
    .passkey-actions summary { list-style: none; }
    .passkey-actions summary::-webkit-details-marker { display: none; }
    .passkey-pop { position: absolute; right: 0; top: calc(100% + 6px); z-index: 20; display: grid; gap: 10px; width: min(18rem, 80vw); padding: 12px; border: 1px solid var(--border); border-radius: var(--radius-md); background: var(--popover); box-shadow: var(--shadow-md); }
    .passkey-pop p { margin: 0; font-size: 0.8125rem; color: var(--muted-foreground); }
    .passkey-pop form { display: grid; gap: 10px; }
    .passkey-empty { display: grid; justify-items: center; gap: 8px; padding: 28px 16px; border: 1px dashed var(--border); border-radius: var(--radius-lg); text-align: center; color: var(--muted-foreground); }
    .passkey-empty .passkey-ico { width: 2.75rem; height: 2.75rem; color: var(--foreground); }
    .passkey-empty strong { color: var(--foreground); }
    .passkey-add { display: grid; gap: 10px; }
    @media (min-width: 640px) { .passkey-add { grid-template-columns: minmax(0, 1fr) auto; align-items: end; } }
    .passkey-note { margin: 0; }
    .passkey-error { margin: 0; }
</style>
@endpush

@section('content')
    <header class="page-head">
        <div>
            <h2>Your account</h2>
            <p class="sub">Who you are on this dashboard, and how you sign in: your passkeys, your password, your authenticator. The users themselves — who exists and with which role — are the admins' business, on <a href="{{ route('larapilot.dashboard.users') }}">Users</a>.</p>
        </div>
    </header>

    <div class="account-grid">
        <section class="card">
            <div class="profile">
                <span class="avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr((string) $account['name'], 0, 1)) }}</span>
                <div>
                    <strong>{{ $account['name'] }}</strong>
                    <span class="chip">{{ $account['role_label'] }}</span>
                </div>
            </div>
            <p class="hint" style="margin: 0">{{ $account['role_description'] }}</p>
            <dl class="facts">
                <div><dt>Since</dt><dd>{{ $account['created_at'] ? \Illuminate\Support\Carbon::parse($account['created_at'])->format('Y-m-d') : '—' }}</dd></div>
                <div><dt>Last sign-in</dt><dd>{{ $account['last_login_at'] ? \Illuminate\Support\Carbon::parse($account['last_login_at'])->diffForHumans() : '—' }}</dd></div>
                <div><dt>This session</dt><dd>{{ $account['via_passkey'] ? 'Signed in with a passkey' : 'Signed in with the password'.($account['totp'] ? ' and the authenticator' : '') }}</dd></div>
            </dl>
        </section>

        <section class="card" id="two-factor">
            <div class="card-head">
                <div>
                    <h3>Authenticator <span class="state {{ $account['totp'] ? 'on' : 'off' }}">{{ $account['totp'] ? 'On' : 'Off' }}</span></h3>
                    <p class="hint">A six-digit code from an app on your phone, after the password.</p>
                </div>
            </div>
            @if ($account['totp'])
                <p class="hint" style="margin: 0">
                    Every sign-in with the password asks for the code of your app{{ $account['totp_since'] ? ', since '.\Illuminate\Support\Carbon::parse($account['totp_since'])->format('Y-m-d') : '' }}.
                    @if ($totp_mandatory)
                        Production asks it of every user: it cannot be turned off here. Lost the phone? An admin resets it from Users, and you enrol a new one at your next sign-in.
                    @else
                        Lost the phone? An admin resets it from Users.
                    @endif
                </p>
                @unless ($totp_mandatory)
                    <details>
                        <summary class="btn ghost small">Turn the authenticator off</summary>
                        <form class="account-form" method="post" action="{{ route('larapilot.dashboard.account.two-factor.disable') }}" style="margin-top: 14px">
                            @csrf
                            <label class="field"><span>Your password</span><input class="control" type="password" name="password" required autocomplete="current-password"></label>
                            <label class="field"><span>A current code from the app</span><input class="control otp" type="text" name="code" inputmode="numeric" pattern="[0-9 ]*" autocomplete="one-time-code" maxlength="7" required></label>
                            <div class="actions"><button type="submit" class="btn danger">Turn it off</button></div>
                        </form>
                    </details>
                @endunless
            @else
                <p class="hint" style="margin: 0">
                    A second factor beside the password: a six-digit code from an app on your phone, at every sign-in. Google Authenticator, Microsoft Authenticator, 1Password, Authy — any app that reads a QR code.
                    @if ($totp_mandatory)
                        Production asks it of every user.
                    @endif
                </p>
                <div><a class="btn" href="{{ route('larapilot.dashboard.account.two-factor') }}">@include('larapilot::dashboard.partials.icon', ['name' => 'shield'])Set up an authenticator</a></div>
            @endif
        </section>

        @if ($passkeys_enabled)
            <section class="card wide" id="passkeys">
                <div class="card-head">
                    <div>
                        <h3>@include('larapilot::dashboard.partials.icon', ['name' => 'passkey'])Passkeys <span class="state {{ $passkeys !== [] ? 'on' : 'off' }}">{{ count($passkeys) }}</span></h3>
                        <p class="hint">Sign in with Touch ID, Face ID, Windows Hello, your phone, or a security key — no password, no code. The device asks for your fingerprint, face, or PIN every time, so a passkey stands for both. It cannot be phished: it only answers this site.</p>
                    </div>
                </div>

                @if ($passkeys === [])
                    <div class="passkey-empty">
                        <span class="passkey-ico">@include('larapilot::dashboard.partials.icon', ['name' => 'passkey'])</span>
                        <strong>No passkey yet</strong>
                        <span>Add one for this device; add another for your phone, so that losing one never locks you out.</span>
                    </div>
                @else
                    <ul class="passkey-list">
                        @foreach ($passkeys as $passkey)
                            <li class="passkey-item">
                                <span class="passkey-ico" aria-hidden="true">@include('larapilot::dashboard.partials.icon', ['name' => 'passkey'])</span>
                                <div style="min-width: 0">
                                    <div class="passkey-name">
                                        {{ $passkey['name'] }}
                                        <span class="passkey-tags">
                                            @if ($passkey['current'])<span class="tag">This session</span>@endif
                                            @if ($passkey['backed_up'])<span class="tag" title="Synced by your password manager or platform to your other devices">Synced</span>@endif
                                        </span>
                                    </div>
                                    <div class="passkey-meta">
                                        Added {{ $passkey['created_at'] ? \Illuminate\Support\Carbon::parse($passkey['created_at'])->format('Y-m-d') : '—' }}
                                        · {{ $passkey['last_used_at'] ? 'last used '.\Illuminate\Support\Carbon::parse($passkey['last_used_at'])->diffForHumans() : 'never used yet' }}
                                        · {{ $passkey['algorithm_label'] }}
                                    </div>
                                </div>
                                <div class="passkey-actions">
                                    <details data-menu>
                                        <summary class="btn ghost small" aria-label="Rename {{ $passkey['name'] }}">@include('larapilot::dashboard.partials.icon', ['name' => 'pencil'])<span class="sr-only">Rename</span></summary>
                                        <div class="passkey-pop">
                                            <form method="post" action="{{ route('larapilot.dashboard.account.passkeys.rename', ['passkey' => $passkey['id']]) }}">
                                                @csrf
                                                <label class="field"><span>Name</span><input class="control" type="text" name="name" value="{{ $passkey['name'] }}" maxlength="64" required></label>
                                                <button type="submit" class="btn small">Rename</button>
                                            </form>
                                        </div>
                                    </details>
                                    <details data-menu>
                                        <summary class="btn ghost small" aria-label="Remove {{ $passkey['name'] }}">@include('larapilot::dashboard.partials.icon', ['name' => 'trash'])<span class="sr-only">Remove</span></summary>
                                        <div class="passkey-pop">
                                            <p>Remove <strong>{{ $passkey['name'] }}</strong>? It stops opening the dashboard at once{{ $passkey['current'] ? ' — and this session, which stands on it, is signed out' : '' }}.</p>
                                            <form method="post" action="{{ route('larapilot.dashboard.account.passkeys.delete', ['passkey' => $passkey['id']]) }}">
                                                @csrf
                                                <button type="submit" class="btn danger small">Remove the passkey</button>
                                            </form>
                                        </div>
                                    </details>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif

                <div class="flash flash--error passkey-error" role="alert" data-passkey-error hidden><span class="flash-icon">@include('larapilot::dashboard.partials.icon', ['name' => 'circle-alert'])</span><strong data-passkey-message></strong></div>

                <form class="passkey-add" data-passkey-add>
                    <label class="field"><span>Name of the new passkey</span><input class="control" type="text" name="name" maxlength="64" placeholder="MacBook · Touch ID" data-passkey-name></label>
                    <button type="submit" class="btn" data-passkey-button>
                        <span data-passkey-idle style="display: contents">@include('larapilot::dashboard.partials.icon', ['name' => 'plus'])Add a passkey</span>
                        <span data-passkey-busy hidden style="display: contents">Waiting for your device…</span>
                    </button>
                </form>
                <p class="hint passkey-note" data-passkey-unsupported hidden>This browser does not offer passkeys here: they need a recent browser and HTTPS (or <code>localhost</code>).</p>
            </section>
        @endif

        <section class="card {{ $passkeys_enabled ? 'wide' : '' }}">
            <div class="card-head">
                <div>
                    <h3>Password</h3>
                    <p class="hint">At least {{ $password_min }} characters; anything goes but your username. Changing it signs out every other session of yours.</p>
                </div>
            </div>
            <form class="account-form" method="post" action="{{ route('larapilot.dashboard.account.password') }}" style="max-width: 28rem">
                @csrf
                <label class="field"><span>Current password</span><input class="control" type="password" name="current_password" required autocomplete="current-password"></label>
                <label class="field"><span>New password</span><input class="control" type="password" name="password" required minlength="{{ $password_min }}" autocomplete="new-password"></label>
                <label class="field"><span>New password, again</span><input class="control" type="password" name="password_confirmation" required minlength="{{ $password_min }}" autocomplete="new-password"></label>
                <div class="actions"><button type="submit" class="btn">Change password</button></div>
            </form>
        </section>
    </div>
@endsection

@if ($passkeys_enabled)
    @push('scripts')
        @include('larapilot::shared.webauthn')
        <script>
            (function () {
                var passkeys = window.LarapilotPasskeys;
                var form = document.querySelector('[data-passkey-add]');

                if (!form) {
                    return;
                }

                if (!passkeys || !passkeys.supported()) {
                    form.hidden = true;
                    document.querySelector('[data-passkey-unsupported]').hidden = false;

                    return;
                }

                var input = form.querySelector('[data-passkey-name]');
                var button = form.querySelector('[data-passkey-button]');
                var error = document.querySelector('[data-passkey-error]');
                var message = document.querySelector('[data-passkey-message]');

                input.placeholder = passkeys.deviceName();

                function busy(on) {
                    button.disabled = on;
                    button.querySelector('[data-passkey-idle]').hidden = on;
                    button.querySelector('[data-passkey-busy]').hidden = !on;
                }

                form.addEventListener('submit', function (event) {
                    event.preventDefault();
                    error.hidden = true;
                    busy(true);

                    passkeys.register(@json(route('larapilot.dashboard.account.passkeys.options')), @json(route('larapilot.dashboard.account.passkeys')), input.value.trim() || passkeys.deviceName())
                        .then(function (result) {
                            var target = new URL(result.redirect, window.location.href);

                            if (target.pathname === window.location.pathname) {
                                window.location.hash = target.hash;
                                window.location.reload();
                            } else {
                                window.location.assign(target.href);
                            }
                        })
                        .catch(function (failure) {
                            busy(false);
                            message.textContent = passkeys.explain(failure);
                            error.hidden = false;
                        });
                });
            })();
        </script>
    @endpush
@endif
