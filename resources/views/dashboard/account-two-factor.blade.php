@extends('larapilot::dashboard.layout')

@section('title', 'Set up your authenticator')

@push('styles')
<style>
    .totp-card { max-width: 640px; padding: 24px; }
    .totp-card h3 { margin: 0 0 8px; }
    .totp-steps { margin: 0 0 16px; padding-left: 1.2em; color: var(--muted-foreground); }
    .totp-steps li { margin-bottom: 6px; }
    .totp-pair { display: grid; gap: 16px; align-items: center; margin: 0 0 16px; padding: 16px; border: 1px solid var(--border); border-radius: var(--radius-xl); }
    @media (min-width: 560px) { .totp-pair { grid-template-columns: auto minmax(0, 1fr); } }
    .totp-qr { display: grid; place-items: center; width: fit-content; padding: 10px; background: #fff; border: 1px solid var(--border); border-radius: var(--radius-lg); }
    .totp-qr svg { display: block; width: 168px; height: 168px; }
    .totp-secret { min-width: 0; font-size: 0.8125rem; color: var(--muted-foreground); }
    .totp-secret p { margin: 0 0 6px; }
    .totp-secret strong { color: var(--foreground); }
    .totp-secret code { display: block; margin-top: 6px; padding: 8px 10px; font-size: 0.875rem; letter-spacing: 0.06em; overflow-wrap: anywhere; }
    .totp-card form { display: grid; gap: 16px; margin-top: 8px; }
    .totp-card .field > span { font-size: 0.875rem; font-weight: 500; }
    .totp-card .control.otp { height: 3rem; font-family: var(--font-mono); font-size: 1.5rem; letter-spacing: 0.4em; text-align: center; text-indent: 0.4em; }
    .totp-card .btn { justify-self: start; }
    .totp-card .alert { display: flex; gap: 8px; align-items: flex-start; padding: 10px 12px; border: 1px solid color-mix(in oklab, var(--destructive) 35%, var(--border)); border-radius: var(--radius-lg); color: var(--destructive); font-size: 0.875rem; }
</style>
@endpush

@section('content')
    <header class="page-head">
        <div>
            <h2>Set up your authenticator</h2>
            <p class="sub">A second factor beside the password. Once it is on, every sign-in asks for the code the app shows.</p>
        </div>
        <div class="page-actions">
            <a class="btn ghost" href="{{ route('larapilot.dashboard.account') }}">@include('larapilot::dashboard.partials.icon', ['name' => 'back'])Back to the account</a>
        </div>
    </header>

    <section class="card totp-card">
        @include('larapilot::dashboard.partials.totp-setup', ['action' => route('larapilot.dashboard.account.two-factor.enable')])
    </section>
@endsection
