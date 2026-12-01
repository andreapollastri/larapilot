{{--
    Shown in place of the dashboard, or of the JSON API, when a project setting
    protects the area and the one thing that opens it is still missing: a first
    dashboard user (a shared host or production) or the API token.

    Stands on the door's layout — no sidebar, no project data — because whoever
    reads it has not signed in.
--}}
@php
    $isApi = ($area ?? 'dashboard') === 'api';
    $heading = $isApi ? 'This API is protected' : 'This dashboard is protected';
@endphp
@extends('larapilot::auth.layout')

@section('title', $heading)

@section('body-class', 'wide')

@section('content')
    <div class="heading">
        <span class="eyebrow">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
            Protected area
        </span>
        <h1>{{ $heading }}</h1>
    </div>

    @if ($isApi)
        <p>
            The Larapilot API asks for a token in this environment and none has been made yet. Until there is
            one, the API stays closed rather than answer anyone.
        </p>

        <h2>Make a token to open it</h2>
        <p>An admin makes it on the <strong>API token</strong> page of the dashboard, or from the shell of the project:</p>
        <pre><code>php artisan larapilot:api-token generate</code></pre>
        <p>
            It is shown once; only its hash is kept in <code>.larapilot/auth.yaml</code>, out of Git. Send it on
            every request as <code>Authorization: Bearer &lt;token&gt;</code> or in the
            <code>X-Larapilot-Token</code> header. A token set in the <code>.env</code> of this server works too:
        </p>
        <pre><code>LARAPILOT_API_TOKEN=your-long-random-string</code></pre>

        <div class="aside">
            <p>
                On a developer's machine (<code>APP_ENV=local</code>) the API reads without a token as long as none
                exists, unless the <code>api_auth</code> setting is ON — lift it there with
                <code>php artisan larapilot:settings-set --api-auth=NO</code>.
            </p>
        </div>
    @else
        <p>
            The Larapilot dashboard asks for a sign-in in this environment
            (<code>APP_ENV={{ app()->environment() }}</code>) and no user has been created yet. Until there is
            one, the dashboard stays closed rather than open to anyone. There is no sign-up.
        </p>

        <h2>Create the first admin to open it</h2>
        <p>Run this in the project on this server, with the username you want:</p>
        <pre><code>php artisan larapilot:dashboard-user add &lt;username&gt; --role=admin</code></pre>
        <p>
            It asks for a password (at least twelve characters) and keeps only its hash in
            <code>.larapilot/auth.yaml</code>, out of Git — so a fresh clone or a new server starts here.
            Reload this page afterwards and sign in. The admin then creates every other user, with their
            role, on the Users page — and each of them can add a passkey from their account.
        </p>

        <div class="aside">
            <p>
                On a developer's machine (<code>APP_ENV=local</code>) no sign-in is asked. In production the
                dashboard is served only with <code>LARAPILOT_FORCE_IN_PROD=true</code>, and every user signs
                in with an authenticator app or a passkey as well.
            </p>
        </div>
    @endif
@endsection

@section('foot')
    <span>Nothing is broken: the area opens as soon as the step above is done.</span>
    @if ($isApi && Route::has('larapilot.dashboard.index'))
        <a href="{{ route('larapilot.dashboard.index') }}">Back to the dashboard</a>
    @endif
@endsection
