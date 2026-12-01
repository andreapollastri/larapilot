@extends('larapilot::dashboard.layout')

@section('title', $query !== '' ? 'Search: '.$query : 'Search')

@push('styles')
<style>
    .search-page { display: grid; gap: 20px; max-width: 64rem; }
    .search-form { display: flex; gap: 8px; }
    .search-form .search-field { position: relative; flex: 1; }
    .search-form .search-field .icon { position: absolute; top: 50%; left: 12px; transform: translateY(-50%); color: var(--muted-foreground); pointer-events: none; }
    .search-form input[type="search"] {
        width: 100%;
        height: 2.5rem;
        padding: 0 12px 0 36px;
        border: 1px solid var(--input);
        border-radius: var(--radius-md);
        background: transparent;
        color: var(--foreground);
        font: inherit;
        font-size: 0.9375rem;
        box-shadow: var(--shadow-xs);
        outline: none;
        appearance: none;
    }
    .search-form input[type="search"]:focus-visible { border-color: var(--ring); box-shadow: 0 0 0 3px color-mix(in oklab, var(--ring) 50%, transparent); }
    .search-form .btn { height: 2.5rem; }
    .search-scope { display: flex; flex-wrap: wrap; gap: 6px; }
    .search-scope .chip .count { margin-left: 4px; color: var(--muted-foreground); font-variant-numeric: tabular-nums; }
    .search-group { display: grid; gap: 8px; }
    .search-group-head { display: flex; align-items: baseline; justify-content: space-between; gap: 12px; }
    .search-group-head h3 { display: flex; align-items: center; gap: 8px; margin: 0; font-size: 0.9375rem; font-weight: 600; }
    .search-group-head h3 .icon { color: var(--muted-foreground); }
    .search-results { display: grid; margin: 0; padding: 0; list-style: none; }
    .search-result { display: grid; gap: 2px; padding: 12px 16px; color: inherit; text-decoration: none; }
    .search-results li + li .search-result { border-top: 1px solid var(--border); }
    .search-result:hover { background: var(--accent); text-decoration: none; }
    .search-result-title { font-weight: 500; }
    .search-result-meta { color: var(--muted-foreground); font-size: 0.75rem; }
    .search-result-snippet { color: var(--muted-foreground); font-size: 0.8125rem; line-height: 1.5; }
    .search-result mark, .cmdk-result mark { padding: 0 1px; border-radius: 3px; background: color-mix(in srgb, var(--warn-fill) 35%, transparent); color: inherit; }
    .search-empty { padding: 32px 16px; text-align: center; color: var(--muted-foreground); }
</style>
@endpush

@section('content')
    <div class="search-page">
        <header class="page-head">
            <div>
                <h2>Search</h2>
                <p class="sub">Every story and task, the PRD section by section, the decisions, the versions and their notes, the documents under <code>.larapilot/docs/</code> and <code>.larapilot/research/</code>, the mockups, the inception, the skills, and the settings — what your role may open.</p>
            </div>
        </header>

        <form class="search-form" method="get" action="{{ route('larapilot.dashboard.search') }}" role="search">
            <label class="search-field">
                <span class="sr-only">Search Larapilot</span>
                @include('larapilot::dashboard.partials.icon', ['name' => 'search'])
                <input type="search" name="q" value="{{ $query }}" placeholder="A word, a phrase, or a code — US-012, TASK-03, FR-004" autocomplete="off" spellcheck="false" @if ($query === '') autofocus @endif>
            </label>
            @if ($in)
                <input type="hidden" name="in" value="{{ $in }}">
            @endif
            <button type="submit" class="btn">Search</button>
        </form>

        @if ($query !== '' && $total > 0)
            <nav class="search-scope chips" aria-label="Search in">
                <a href="{{ route('larapilot.dashboard.search', ['q' => $query]) }}" @class(['chip', 'current' => $in === null])>All<span class="count">{{ $total }}</span></a>
                @foreach (\Larapilot\Services\SearchService::GROUPS as $key => $group)
                    @if (($counts[$key] ?? 0) > 0)
                        <a href="{{ route('larapilot.dashboard.search', ['q' => $query, 'in' => $key]) }}" @class(['chip', 'current' => $in === $key])>{{ $group['label'] }}<span class="count">{{ $counts[$key] }}</span></a>
                    @endif
                @endforeach
            </nav>
        @endif

        @if ($query === '')
            <p class="search-empty">Type a word, a phrase, or a code. <kbd data-cmdk-kbd>Ctrl K</kbd> searches from any page.</p>
        @elseif (mb_strlen($query) < 2)
            <p class="search-empty">Type at least two characters.</p>
        @elseif ($results['total'] === 0)
            <p class="search-empty">Nothing in Larapilot matches “{{ $query }}”. Every word must be found; try fewer.</p>
        @else
            @foreach ($results['groups'] as $group)
                <section class="search-group" aria-label="{{ $group['label'] }}">
                    <div class="search-group-head">
                        <h3>@include('larapilot::dashboard.partials.icon', ['name' => $group['icon']]){{ $group['label'] }} <span class="badge">{{ $group['total'] }}</span></h3>
                        @if ($group['total'] > count($group['results']))
                            <a href="{{ route('larapilot.dashboard.search', ['q' => $query, 'in' => $group['key']]) }}">All {{ $group['total'] }} →</a>
                        @endif
                    </div>
                    <ul class="card search-results">
                        @foreach ($group['results'] as $result)
                            <li>
                                <a class="search-result" href="{{ $result['url'] }}">
                                    <span class="search-result-title">{!! $result['title_html'] !!}</span>
                                    @if ($result['meta'] !== '')
                                        <span class="search-result-meta">{{ $result['meta'] }}</span>
                                    @endif
                                    @if ($result['snippet_html'] !== '')
                                        <span class="search-result-snippet">{!! $result['snippet_html'] !!}</span>
                                    @endif
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endforeach
        @endif
    </div>
@endsection
