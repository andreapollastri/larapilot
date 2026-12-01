@extends('larapilot::auth.layout')

@section('title', 'Sign in')

@section('content')
    <div class="heading">
        <h1>Sign in to the dashboard</h1>
        <p class="lead">
            This environment (<code>APP_ENV={{ app()->environment() }}</code>) asks for a user.
            @if ($totp_mandatory)
                Production asks every user for an authenticator app as well, or a passkey: you set the app up right after your first sign-in.
            @endif
        </p>
    </div>

    @if (session('larapilot_success'))
        <div class="alert ok" role="status">@include('larapilot::dashboard.partials.icon', ['name' => 'circle-check'])<span>{{ session('larapilot_success') }}</span></div>
    @endif

    @if ($errors->any())
        <div class="alert error" role="alert">@include('larapilot::dashboard.partials.icon', ['name' => 'circle-alert'])<span>{{ $errors->first() }}</span></div>
    @endif

    @if ($passkeys)
        <div class="alert error" role="alert" data-passkey-error hidden>@include('larapilot::dashboard.partials.icon', ['name' => 'circle-alert'])<span data-passkey-message></span></div>

        <div data-passkey-block hidden>
            <button type="button" class="btn outline passkey" data-passkey-signin>
                <span data-passkey-idle style="display: contents">@include('larapilot::dashboard.partials.icon', ['name' => 'passkey'])Sign in with a passkey</span>
                <span data-passkey-busy hidden style="display: contents"><span class="spinner" aria-hidden="true"></span>Waiting for your passkey…</span>
            </button>

            <div class="divider"><span>or with your password</span></div>
        </div>
    @endif

    <form method="post" action="{{ route('larapilot.auth.login.attempt') }}">
        @csrf
        <label class="field">
            <span>Username</span>
            <input class="control" type="text" name="username" value="{{ old('username') }}" required autofocus autocomplete="username webauthn" autocapitalize="none" spellcheck="false" maxlength="255" @if ($errors->any()) aria-invalid="true" @endif>
        </label>
        <label class="field">
            <span>Password</span>
            <input class="control" type="password" name="password" required autocomplete="current-password" @if ($errors->any()) aria-invalid="true" @endif>
        </label>
        <button type="submit" class="btn">Sign in</button>
    </form>

    <div class="aside">
        <p>There is no sign-up and no password reset: an admin creates users and sets passwords on the <strong>Users</strong> page of the dashboard, or with <code>php artisan larapilot:dashboard-user</code>.</p>
        @if ($passkeys)
            <p>Once in, add a passkey from <strong>Account</strong> and sign in next time with Touch ID, Windows Hello, your phone, or a security key.</p>
        @endif
    </div>
@endsection

@if ($passkeys)
    @push('scripts')
        @include('larapilot::shared.webauthn')
        <script>
            (function () {
                var passkeys = window.LarapilotPasskeys;
                var block = document.querySelector('[data-passkey-block]');
                var button = document.querySelector('[data-passkey-signin]');
                var error = document.querySelector('[data-passkey-error]');
                var message = document.querySelector('[data-passkey-message]');

                if (!passkeys || !passkeys.supported() || !block) {
                    return;
                }

                block.hidden = false;

                function busy(on) {
                    button.disabled = on;
                    button.querySelector('[data-passkey-idle]').hidden = on;
                    button.querySelector('[data-passkey-busy]').hidden = !on;
                }

                button.addEventListener('click', function () {
                    error.hidden = true;
                    busy(true);

                    passkeys.signIn(@json(route('larapilot.auth.passkey.options')), @json(route('larapilot.auth.passkey.login')))
                        .then(function (result) {
                            window.location.assign(result.redirect);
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
