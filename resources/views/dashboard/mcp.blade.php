@extends('larapilot::dashboard.layout')

@section('title', 'MCP servers')

@push('styles')
<style>
    .mcp-grid { display: grid; gap: 16px; grid-template-columns: minmax(0, 1fr); }
    @media (min-width: 960px) { .mcp-grid.two { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    .mcp-card { display: flex; flex-direction: column; gap: 14px; padding: 24px; }
    .mcp-card h3 { display: flex; align-items: center; gap: 8px; margin: 0; font-size: 1rem; font-weight: 600; }
    .mcp-card .hint { margin: 0; }
    .section-title { display: flex; align-items: baseline; justify-content: space-between; gap: 12px; margin: 32px 0 12px; }
    .section-title h3 { margin: 0; font-size: 1.05rem; font-weight: 600; }
    .section-title .hint { margin: 0; }
    .snippet { position: relative; margin: 0; padding: 10px 44px 10px 12px; border: 1px solid var(--border); border-radius: var(--radius-lg); background: var(--muted); font-family: var(--font-mono); font-size: 0.8125rem; line-height: 1.55; white-space: pre-wrap; overflow-wrap: anywhere; }
    .snippet code { padding: 0; background: none; font-size: inherit; }
    .copy { position: absolute; top: 6px; right: 6px; }
    .pill { display: inline-flex; align-items: center; gap: 6px; padding: 1px 8px; border: 1px solid var(--border); border-radius: var(--radius-md); color: var(--muted-foreground); font-size: 0.75rem; font-weight: 500; white-space: nowrap; }
    .pill::before { content: ''; width: 7px; height: 7px; border-radius: 999px; background: var(--status-todo); }
    .pill.ok::before { background: var(--status-done); }
    .pill.warn::before { background: var(--warn-fill); }
    .pill.off::before { background: var(--danger-fill); }
    .pill.plain::before { display: none; }
    .agents-row { display: flex; flex-wrap: wrap; gap: 6px; }
    .agent-chip { display: inline-flex; align-items: center; gap: 5px; padding: 1px 8px; border-radius: var(--radius-md); font-size: 0.75rem; font-weight: 500; background: var(--secondary); color: var(--secondary-foreground); }
    .agent-chip.absent { background: transparent; border: 1px dashed var(--border); color: var(--muted-foreground); font-weight: 400; }
    .server-list { display: grid; margin: 0; padding: 0; list-style: none; border: 1px solid var(--border); border-radius: var(--radius-xl); background: var(--card); box-shadow: var(--shadow-xs); overflow: hidden; }
    .server { display: grid; gap: 10px; padding: 16px 20px; scroll-margin-top: calc(var(--header-height) + 16px); }
    .server + .server { border-top: 1px solid var(--border); }
    .server-head { display: flex; flex-wrap: wrap; align-items: center; gap: 8px 10px; }
    .server-name { font-size: 0.9375rem; font-weight: 600; }
    .server-target { min-width: 0; font-family: var(--font-mono); font-size: 0.8125rem; color: var(--muted-foreground); overflow-wrap: anywhere; }
    .server-actions { display: flex; gap: 6px; margin-left: auto; }
    .server-actions form { margin: 0; }
    .kv { display: flex; flex-wrap: wrap; gap: 6px; font-family: var(--font-mono); font-size: 0.75rem; }
    .kv span { padding: 1px 6px; border-radius: var(--radius-sm); background: var(--muted); color: var(--muted-foreground); }
    .check { display: grid; gap: 4px; padding: 10px 12px; border: 1px solid var(--border); border-radius: var(--radius-lg); font-size: 0.8125rem; }
    .check.ok { border-color: color-mix(in oklab, var(--ok-fill) 40%, var(--border)); }
    .check.auth { border-color: color-mix(in oklab, var(--warn-fill) 45%, var(--border)); }
    .check.error { border-color: color-mix(in oklab, var(--destructive) 40%, var(--border)); }
    .check .tools { color: var(--muted-foreground); font-family: var(--font-mono); font-size: 0.75rem; }
    .agents-table { display: grid; gap: 8px; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); }
    .agent-card { display: grid; gap: 4px; padding: 12px 14px; border: 1px solid var(--border); border-radius: var(--radius-lg); background: var(--card); }
    .agent-card strong { font-weight: 500; }
    .agent-card code { justify-self: start; font-size: 0.75rem; }
    .catalog { display: grid; gap: 12px; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); }
    .preset { display: flex; flex-direction: column; gap: 8px; padding: 16px; }
    .preset-head { display: flex; align-items: center; gap: 10px; }
    .preset-mark { display: grid; place-items: center; width: 2rem; height: 2rem; flex: none; border-radius: var(--radius-md); background: var(--primary); color: var(--primary-foreground); font-weight: 600; font-size: 0.8125rem; }
    .preset-head strong { font-weight: 600; }
    .preset p { margin: 0; flex: 1; color: var(--muted-foreground); font-size: 0.8125rem; }
    .preset form { margin: 0; }
    .preset > .pill { align-self: flex-start; }
    .preset .meta { color: var(--muted-foreground); font-size: 0.75rem; }
    .custom-form { display: grid; gap: 16px; }
    .custom-grid { display: grid; gap: 16px; grid-template-columns: minmax(0, 1fr); }
    @media (min-width: 760px) { .custom-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    .seg { display: inline-flex; padding: 3px; gap: 2px; border-radius: var(--radius-md); background: var(--muted); }
    .seg label { display: inline-flex; align-items: center; gap: 6px; padding: 4px 12px; border-radius: var(--radius-sm); font-size: 0.8125rem; font-weight: 500; color: var(--muted-foreground); cursor: pointer; }
    .seg input { position: absolute; opacity: 0; pointer-events: none; }
    .seg label:has(input:checked) { background: var(--background); color: var(--foreground); box-shadow: var(--shadow-xs); }
    .checks { display: flex; flex-wrap: wrap; gap: 8px 16px; }
    .checks label { display: inline-flex; align-items: center; gap: 6px; font-size: 0.875rem; }
    .tool-list { display: grid; gap: 8px; margin: 0; padding: 0; list-style: none; }
    .tool-list li { display: grid; grid-template-columns: auto minmax(0, 1fr); gap: 2px 10px; font-size: 0.8125rem; }
    .tool-list code { grid-row: span 2; align-self: start; }
    .tool-list span { color: var(--muted-foreground); }
</style>
@endpush

@section('content')
    <header class="page-head">
        <div>
            <h2>MCP servers</h2>
            <p class="sub">The tools your agents reach through the Model Context Protocol: Larapilot's own server — on this machine and over HTTP — and the servers every agent of the project reads from its own file. One list for Claude Code, Cursor, VS Code, Gemini CLI, Junie, Kiro, and OpenCode; a server added here lands in all of them.</p>
        </div>
    </header>

    {{-- Larapilot itself --}}
    <div class="mcp-grid two">
        <section class="card mcp-card">
            <div>
                <h3>@include('larapilot::dashboard.partials.icon', ['name' => 'terminal'])Larapilot on this machine <span class="pill {{ isset($installed['larapilot']) ? 'ok' : 'warn' }}">{{ isset($installed['larapilot']) ? 'In the agents' : 'Not in the agents yet' }}</span></h3>
                <p class="hint">Over stdio: the agent starts it with Artisan and reads the backlog, a spec, the diagnostics, and the read-only commands mid-conversation.</p>
            </div>
            <pre class="snippet"><code data-copy-source>{{ $larapilot['command'] }} {{ implode(' ', $larapilot['args']) }}</code><button type="button" class="icon-btn ghost copy" data-copy title="Copy">@include('larapilot::dashboard.partials.icon', ['name' => 'copy'])</button></pre>
            <ul class="tool-list">
                <li><code>BacklogListTool</code><span>The backlog, filtered by status, epic, or version.</span></li>
                <li><code>SpecShowTool</code><span>One spec with its plan and tasks.</span></li>
                <li><code>SearchTool</code><span>Everything Larapilot keeps, by words or a code.</span></li>
                <li><code>DiagnosticsTool</code><span>Status and redacted logs, for triage.</span></li>
                <li><code>RunArtisanTool</code><span>The read and validate commands of Larapilot, and nothing that writes.</span></li>
            </ul>
            @if ($can_write && ! isset($installed['larapilot']))
                <form method="post" action="{{ route('larapilot.dashboard.mcp.store') }}">
                    @csrf
                    <input type="hidden" name="preset" value="larapilot">
                    <button type="submit" class="btn">@include('larapilot::dashboard.partials.icon', ['name' => 'plus'])Add Larapilot to every agent</button>
                </form>
            @endif
        </section>

        <section class="card mcp-card">
            <div>
                <h3>@include('larapilot::dashboard.partials.icon', ['name' => 'server'])Larapilot over HTTP
                    @if ($http === null)
                        <span class="pill off">Off</span>
                    @elseif ($token_configured)
                        <span class="pill ok">Behind the API token</span>
                    @elseif ($open)
                        <span class="pill warn">Open on this machine</span>
                    @else
                        <span class="pill off">Closed until a token exists</span>
                    @endif
                </h3>
                <p class="hint">The same tools over Streamable HTTP, for agents that are not on this machine: a teammate's editor, Studio, a CI runner.</p>
            </div>
            @if ($http === null)
                <p class="hint">Turned off with <code>LARAPILOT_MCP_HTTP=false</code>. Remove it from <code>.env</code> to serve <code>/{{ trim((string) config('larapilot.dashboard_route.prefix', 'larapilot'), '/') }}/mcp</code>.</p>
            @else
                <pre class="snippet"><code data-copy-source>{{ $http }}</code><button type="button" class="icon-btn ghost copy" data-copy title="Copy">@include('larapilot::dashboard.partials.icon', ['name' => 'copy'])</button></pre>
                <pre class="snippet"><code data-copy-source>claude mcp add --transport http larapilot {{ $http }} \
  --header "Authorization: Bearer ${LARAPILOT_API_TOKEN}"</code><button type="button" class="icon-btn ghost copy" data-copy title="Copy">@include('larapilot::dashboard.partials.icon', ['name' => 'copy'])</button></pre>
                <p class="hint">
                    @if ($token_configured)
                        Every call carries the API token{{ $token ? ' ('.$token['prefix'].'…)' : '' }}, as a bearer token or in <code>X-Larapilot-Token</code>.
                    @elseif ($open)
                        No token exists, so it answers on this machine without one, like the JSON API. Make one on <a href="{{ route('larapilot.dashboard.api-token') }}">API token</a> before you expose it.
                    @else
                        It answers nobody until an admin makes the token on <a href="{{ route('larapilot.dashboard.api-token') }}">API token</a>.
                    @endif
                </p>
            @endif
        </section>
    </div>

    {{-- the servers of the project --}}
    <div class="section-title">
        <h3>Servers of the project</h3>
        <span class="hint">{{ count($servers) }} {{ count($servers) === 1 ? 'server' : 'servers' }} · {{ count(array_filter($agents, static fn ($agent) => $agent['exists'])) }} agent {{ count(array_filter($agents, static fn ($agent) => $agent['exists'])) === 1 ? 'file' : 'files' }}</span>
    </div>

    @if ($servers === [])
        <section class="card empty">
            <p><strong>No MCP server in the project yet.</strong></p>
            <p>None of <code>.mcp.json</code>, <code>.cursor/mcp.json</code>, <code>.vscode/mcp.json</code>, <code>.gemini/settings.json</code>, <code>.junie/mcp/mcp.json</code>, <code>.kiro/settings/mcp.json</code>, <code>opencode.json</code> lists one. {{ $can_write ? 'Add Larapilot and the services the team works with below.' : 'An admin adds them from this page.' }}</p>
        </section>
    @else
        <ul class="server-list">
            @foreach ($servers as $server)
                <li class="server" id="server-{{ $server['name'] }}">
                    <div class="server-head">
                        <span class="server-name">{{ $server['name'] }}</span>
                        <span class="pill plain">{{ $server['transport'] === 'stdio' ? 'stdio' : strtoupper($server['transport']) }}</span>
                        @if ($server['kind'] === 'larapilot')
                            <span class="pill ok">Larapilot</span>
                        @elseif ($server['kind'] === 'boost')
                            <span class="pill ok">Laravel Boost</span>
                        @elseif ($server['kind'] !== null && isset($catalog[$server['kind']]))
                            <span class="pill plain">{{ $catalog[$server['kind']]['label'] }}</span>
                        @endif
                        @if ($server['transport'] === 'stdio' && $server['found'] === false)
                            <span class="pill warn" title="Looked up on the PATH of the server this dashboard runs on — a developer's machine may well have it">{{ $server['command'] }} not found here</span>
                        @endif
                        @if ($server['differs'])
                            <span class="pill warn" title="The agents list it with different commands or addresses">Differs between agents</span>
                        @endif
                        @if ($can_write)
                            <div class="server-actions">
                                @if ($server['url'] !== null)
                                    <form method="post" action="{{ route('larapilot.dashboard.mcp.check', ['server' => $server['name']]) }}">
                                        @csrf
                                        <button type="submit" class="btn ghost small">@include('larapilot::dashboard.partials.icon', ['name' => 'refresh'])Check</button>
                                    </form>
                                @endif
                                <form method="post" action="{{ route('larapilot.dashboard.mcp.delete', ['server' => $server['name']]) }}" onsubmit="return confirm('Remove {{ addslashes($server['name']) }} from every agent of the project?')">
                                    @csrf
                                    <button type="submit" class="btn ghost small" aria-label="Remove {{ $server['name'] }}">@include('larapilot::dashboard.partials.icon', ['name' => 'trash'])Remove</button>
                                </form>
                            </div>
                        @endif
                    </div>
                    <div class="server-target">{{ $server['url'] ?? trim($server['command'].' '.implode(' ', $server['args'])) }}</div>
                    @if ($server['env'] !== [] || $server['headers'] !== [])
                        <div class="kv">
                            @foreach ($server['env'] as $key => $value)<span>{{ $key }}={{ $value }}</span>@endforeach
                            @foreach ($server['headers'] as $key => $value)<span>{{ $key }}: {{ $value }}</span>@endforeach
                        </div>
                    @endif
                    <div class="agents-row">
                        @foreach ($agents as $agent)
                            @if ($agent['exists'])
                                <span @class(['agent-chip', 'absent' => ! in_array($agent['key'], $server['agents'], true)]) title="{{ $agent['path'] }}">{{ $agent['label'] }}</span>
                            @endif
                        @endforeach
                    </div>
                    @if (is_array($check) && ($check['name'] ?? null) === $server['name'])
                        <div class="check {{ $check['status'] }}" role="status">
                            <strong>{{ $check['message'] }}</strong>
                            <span class="hint">
                                {{ $check['server'] ? $check['server'].($check['version'] ? ' '.$check['version'] : '').' · ' : '' }}{{ $check['http'] ? 'HTTP '.$check['http'].' · ' : '' }}{{ $check['ms'] }} ms{{ $check['protocol'] ? ' · protocol '.$check['protocol'] : '' }}
                            </span>
                            @if ($check['names'] !== [])
                                <span class="tools">{{ implode(' · ', $check['names']) }}</span>
                            @endif
                        </div>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif

    {{-- the agents --}}
    <div class="section-title">
        <h3>Agents of the project</h3>
        <span class="hint">An agent counts when its file exists, or when <code>boost.json</code> names it.</span>
    </div>

    <div class="agents-table">
        @foreach ($all_agents as $key => $agent)
            @php $known = collect($agents)->firstWhere('key', $key); @endphp
            <div class="agent-card">
                <strong>{{ $agent['label'] }}</strong>
                <code>{{ $agent['path'] }}</code>
                <span class="hint">
                    @if ($known === null)
                        Not set up in this project.
                    @elseif (! $known['exists'])
                        Named in boost.json; the file is made with the first server.
                    @elseif (! $known['valid'])
                        Not valid JSON — Larapilot leaves it alone.
                    @else
                        {{ $known['count'] }} {{ $known['count'] === 1 ? 'server' : 'servers' }}{{ $known['boost'] ? ' · in boost.json' : '' }}
                    @endif
                </span>
            </div>
        @endforeach
    </div>

    @if ($can_write)
        {{-- the catalog --}}
        <div class="section-title">
            <h3>Add a server</h3>
            <span class="hint">Hosted servers sign in with OAuth from the agent the first time: nothing secret goes into the files.</span>
        </div>

        <div class="catalog">
            @foreach ($catalog as $key => $entry)
                <section class="card preset">
                    <div class="preset-head">
                        <span class="preset-mark" aria-hidden="true">{{ mb_substr($entry['label'], 0, 1) }}</span>
                        <div>
                            <strong>{{ $entry['label'] }}</strong>
                            <div class="meta">{{ $entry['category'] }} · {{ $entry['transport'] === 'stdio' ? 'local' : 'hosted' }}</div>
                        </div>
                    </div>
                    <p>{{ $entry['description'] }}</p>
                    <span class="meta">{{ $entry['auth'] }} · <a href="{{ $entry['docs'] }}" target="_blank" rel="noopener noreferrer">docs</a></span>
                    @if (isset($installed[$key]))
                        <span class="pill ok">Added as “{{ $installed[$key] }}”</span>
                    @else
                        <form method="post" action="{{ route('larapilot.dashboard.mcp.store') }}">
                            @csrf
                            <input type="hidden" name="preset" value="{{ $key }}">
                            <button type="submit" class="btn ghost small">@include('larapilot::dashboard.partials.icon', ['name' => 'plus'])Add to every agent</button>
                        </form>
                    @endif
                </section>
            @endforeach
        </div>

        <section class="card mcp-card" style="margin-top: 16px">
            <div>
                <h3>Any other server</h3>
                <p class="hint">A command that starts it on the developer's machine, or the address of a hosted one. For a secret, write a reference to a variable — <code>${GITHUB_TOKEN}</code> — never the value: these files are committed.</p>
            </div>
            <form class="custom-form" method="post" action="{{ route('larapilot.dashboard.mcp.store') }}" data-mcp-form>
                @csrf
                <div class="custom-grid">
                    <label class="field"><span>Name</span><input class="control" type="text" name="name" value="{{ old('name') }}" required pattern="[A-Za-z0-9][A-Za-z0-9_.\-]*" maxlength="64" placeholder="my-server"></label>
                    <div class="field">
                        <span>Transport</span>
                        <div class="seg" role="radiogroup" aria-label="Transport">
                            <label><input type="radio" name="transport" value="stdio" @checked(old('transport', 'stdio') === 'stdio')>Local (stdio)</label>
                            <label><input type="radio" name="transport" value="http" @checked(old('transport') === 'http')>Hosted (HTTP)</label>
                            <label><input type="radio" name="transport" value="sse" @checked(old('transport') === 'sse')>SSE</label>
                        </div>
                    </div>
                </div>
                <div class="custom-grid" data-when="stdio">
                    <label class="field"><span>Command</span><input class="control" type="text" name="command" value="{{ old('command') }}" placeholder="npx"></label>
                    <label class="field"><span>Arguments, one per line</span><textarea class="control" name="args" rows="3" placeholder="-y&#10;@some/mcp-server">{{ old('args') }}</textarea></label>
                    <label class="field"><span>Environment, KEY=value per line</span><textarea class="control" name="env" rows="2" placeholder="API_KEY=${API_KEY}">{{ old('env') }}</textarea></label>
                </div>
                <div class="custom-grid" data-when="http" hidden>
                    <label class="field"><span>URL</span><input class="control" type="url" name="url" value="{{ old('url') }}" placeholder="https://mcp.example.com/mcp"></label>
                    <label class="field"><span>Headers, Name: value per line</span><textarea class="control" name="headers" rows="2" placeholder="Authorization: Bearer ${TOKEN}">{{ old('headers') }}</textarea></label>
                </div>
                <div class="field">
                    <span>Agents</span>
                    <div class="checks">
                        @foreach ($all_agents as $key => $agent)
                            @php $known = collect($agents)->firstWhere('key', $key); @endphp
                            <label><input type="checkbox" name="agents[]" value="{{ $key }}" @checked($known !== null || ($agents === [] && $key === 'claude'))>{{ $agent['label'] }}</label>
                        @endforeach
                    </div>
                </div>
                <div><button type="submit" class="btn">@include('larapilot::dashboard.partials.icon', ['name' => 'plus'])Add the server</button></div>
            </form>
        </section>
    @else
        <p class="hint" style="margin-top: 24px">Only an admin adds or removes MCP servers: a server is a command that runs on every developer's machine.</p>
    @endif
@endsection

@push('scripts')
<script>
    (function () {
        document.querySelectorAll('[data-copy]').forEach(function (button) {
            button.addEventListener('click', function () {
                var source = button.parentNode.querySelector('[data-copy-source]');

                if (!source || !navigator.clipboard) {
                    return;
                }

                navigator.clipboard.writeText(source.textContent.trim()).then(function () {
                    button.setAttribute('title', 'Copied');
                    setTimeout(function () { button.setAttribute('title', 'Copy'); }, 1500);
                });
            });
        });

        var form = document.querySelector('[data-mcp-form]');

        if (!form) {
            return;
        }

        function sync() {
            var checked = form.querySelector('input[name="transport"]:checked');
            var remote = checked && checked.value !== 'stdio';

            form.querySelector('[data-when="stdio"]').hidden = remote;
            form.querySelector('[data-when="http"]').hidden = !remote;
            form.querySelector('input[name="command"]').required = !remote;
            form.querySelector('input[name="url"]').required = remote;
        }

        form.querySelectorAll('input[name="transport"]').forEach(function (radio) {
            radio.addEventListener('change', sync);
        });

        sync();
    })();
</script>
@endpush
