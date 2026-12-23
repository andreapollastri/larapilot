{{-- Where the work stands, as larapilot:next says it to an agent: one line, the skill that goes on, and what waits for a person. --}}
@php
    $stepAccess = app(\Larapilot\Services\Auth\DashboardSession::class);
    $stepStory = $step['story']['code'] ?? null;
    $stepSkill = isset($step['skill']) ? '/'.$step['skill'].($stepStory !== null ? ' '.$stepStory : '') : null;
    // The skill is for who builds: a client who follows the board reads the line alone.
    $stepBuilds = $stepAccess->allows('skills');
    $stepAgent = $stepSkill !== null
        && app(\Larapilot\Services\ConfigService::class)->agentBrowsable()
        && Route::has('larapilot.dashboard.agent')
        && $stepAccess->allows('agent');
    $stepPerson = ($step['person'] ?? false) === true || in_array($step['state'], ['answer', 'blocked'], true);
@endphp

@once
    @push('styles')
    <style>
        .next-step {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 12px 16px;
            margin-bottom: 14px;
            padding: 14px 16px;
        }

        .next-step-mark {
            display: grid;
            flex: none;
            place-items: center;
            width: 32px;
            height: 32px;
            border-radius: 999px;
            background: color-mix(in oklab, var(--primary) 12%, transparent);
            color: var(--primary);
        }

        .next-step-mark .icon { width: 16px; height: 16px; }
        .next-step-text { flex: 1 1 320px; min-width: 0; }
        .next-step-text p { margin: 0; line-height: 1.45; overflow-wrap: anywhere; }
        .next-step-text .next-step-label { color: var(--muted-foreground); font-size: 0.78rem; font-weight: 550; }
        .next-step-notes { display: flex; flex-wrap: wrap; gap: 2px 14px; margin-top: 4px; color: var(--muted-foreground); font-size: 0.82rem; }
        .next-step-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
        .next-step-skill { max-width: 100%; font-family: var(--font-mono); }
        .next-step-skill span { overflow: hidden; text-overflow: ellipsis; }

        @media (max-width: 640px) {
            .next-step-mark { display: none; }
            .next-step-actions, .next-step-actions .btn { width: 100%; }
        }
    </style>
    @endpush
@endonce

<section class="card next-step" aria-label="Next step">
    <span class="next-step-mark">@include('larapilot::dashboard.partials.icon', ['name' => $stepPerson ? 'user' : 'arrow-right'])</span>
    <div class="next-step-text">
        <p class="next-step-label">{{ $stepPerson ? 'Waits for a person' : 'Next step' }}</p>
        <p>
            @if ($stepStory !== null && str_starts_with($step['say'], $stepStory.' '))
                <a href="{{ route('larapilot.dashboard.spec', $stepStory) }}">{{ $stepStory }}</a>{{ substr($step['say'], strlen($stepStory)) }}
            @else
                {{ $step['say'] }}
            @endif
        </p>
        @if (($step['attention'] ?? []) !== [])
            <div class="next-step-notes">
                @foreach ($step['attention'] as $row)
                    @if (count($row['specs']) === 1)
                        <a href="{{ route('larapilot.dashboard.spec', $row['specs'][0]) }}">{{ $row['say'] }}</a>
                    @else
                        <span title="{{ implode(', ', $row['specs']) }}">{{ $row['say'] }}</span>
                    @endif
                @endforeach
            </div>
        @endif
    </div>
    @if ($stepSkill !== null && $stepBuilds)
        <div class="next-step-actions">
            <button type="button" class="btn outline small next-step-skill" data-copy-skill="{{ $stepSkill }}" title="Copy, then paste it to your agent">@include('larapilot::dashboard.partials.icon', ['name' => 'copy'])<span>{{ $stepSkill }}</span></button>
            @if ($stepAgent)
                <a class="btn small" href="{{ route('larapilot.dashboard.agent', ['prompt' => $stepSkill]) }}">@include('larapilot::dashboard.partials.icon', ['name' => 'agent'])Open in Agent</a>
            @endif
        </div>
    @endif
</section>

@once
    @push('scripts')
    <script>
        document.querySelectorAll('[data-copy-skill]').forEach(function (button) {
            var label = button.querySelector('span');

            button.addEventListener('click', function () {
                var text = button.dataset.copySkill;
                var done = function () {
                    label.textContent = 'Copied';
                    setTimeout(function () { label.textContent = text; }, 1400);
                };
                // Over plain http on a name of its own the clipboard API is not there: the old way still copies.
                var legacy = function () {
                    var box = document.createElement('textarea');
                    box.value = text;
                    box.style.position = 'fixed';
                    box.style.opacity = '0';
                    document.body.appendChild(box);
                    box.select();
                    document.execCommand('copy');
                    box.remove();
                };

                (navigator.clipboard ? navigator.clipboard.writeText(text).catch(legacy) : Promise.resolve(legacy())).then(done);
            });
        });
    </script>
    @endpush
@endonce
