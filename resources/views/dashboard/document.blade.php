@extends('larapilot::dashboard.layout')

@section('title', $title)

@push('styles')
<style>
    .document-page { display: grid; gap: 16px; max-width: 60rem; }
    .document-page .markdown, .document-text { padding: 24px 28px; }
    .document-text { margin: 0; white-space: pre-wrap; font-family: var(--font-mono); font-size: 0.8125rem; line-height: 1.6; }
    .document-page mark { padding: 0 1px; border-radius: 3px; background: color-mix(in srgb, var(--warn-fill) 35%, transparent); color: inherit; }
</style>
@endpush

@section('content')
    <div class="document-page">
        <header class="page-head">
            <div>
                <h2>{{ $title }}</h2>
                <p class="sub"><code>{{ $path }}</code> · updated {{ $updated_at }} · read-only: the skills write it.</p>
            </div>
            @if ($query !== '')
                <a class="btn outline" href="{{ route('larapilot.dashboard.search', ['q' => $query]) }}">@include('larapilot::dashboard.partials.icon', ['name' => 'back'])Back to the results</a>
            @endif
        </header>

        @if ($html !== null)
            <article class="card markdown" data-document>{!! $html !!}</article>
        @else
            <pre class="card document-text" data-document>{{ $text }}</pre>
        @endif
    </div>
@endsection

@if ($query !== '')
    @push('scripts')
    <script>
        (function () {
            // Mark the words of the search in the document, and go to the first.
            var root = document.querySelector('[data-document]');
            var words = @json(array_values(array_filter(preg_split('/\s+/', mb_strtolower($query)) ?: [], static fn (string $word): bool => mb_strlen($word) > 1)));

            if (!root || !words.length) {
                return;
            }

            var pattern = new RegExp('(' + words.map(function (word) { return word.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'); }).join('|') + ')', 'gi');
            var walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT);
            var nodes = [];

            while (walker.nextNode()) {
                if (pattern.test(walker.currentNode.nodeValue)) {
                    nodes.push(walker.currentNode);
                }

                pattern.lastIndex = 0;
            }

            nodes.forEach(function (node) {
                var fragment = document.createDocumentFragment();

                node.nodeValue.split(pattern).forEach(function (piece, index) {
                    if (index % 2 === 1) {
                        var mark = document.createElement('mark');
                        mark.textContent = piece;
                        fragment.appendChild(mark);
                    } else if (piece !== '') {
                        fragment.appendChild(document.createTextNode(piece));
                    }
                });

                node.parentNode.replaceChild(fragment, node);
            });

            var first = root.querySelector('mark');

            if (first) {
                first.scrollIntoView({ block: 'center' });
            }
        })();
    </script>
    @endpush
@endif
