<?php

declare(strict_types=1);

namespace Larapilot\Support;

/**
 * Reads the parts of a user story the workflow acts on: the acceptance
 * criteria (each with its `AC-n` id, EARS form, how it is verified, and
 * what it traces to) and the open questions that keep a story from being
 * planned. The body stays Markdown a person reads; these are the lines a
 * machine can check.
 *
 *     **Acceptance Criteria**
 *     - [ ] **AC-1** — When a guest submits valid credentials, the app shall open the dashboard. `verify: test` `traces: FR-003`
 *
 *     **Open questions**
 *     - [ ] **Q-1** — Does a locked account get an email?
 */
final class StoryBody
{
    /** How a criterion is proven: a Pest test, a measured benchmark, or a person who looked. */
    public const VERIFY = ['test', 'benchmark', 'manual'];

    /** The modal verb of an EARS requirement, in the artifact languages. */
    private const SHALL = '/\b(shall|deve|devono|dovrà|dovranno|debe|deben|deberá|deberán|doit|doivent|devra|devront|muss|müssen)\b/iu';

    /**
     * The keyword an EARS requirement opens with, per pattern.
     *
     * @var array<string, list<string>>
     */
    private const PATTERNS = [
        'event' => ['when', 'quando', 'cuando', 'quand', 'lorsque', 'wenn'],
        'state' => ['while', 'mentre', 'finché', 'mientras', 'tant que', 'pendant que', 'solange'],
        'unwanted' => ['if', 'se', 'si', 'falls'],
        'optional' => ['where', 'ove', 'dove', 'donde', 'où', 'wo'],
    ];

    /**
     * @return list<string>
     */
    public static function openQuestionNames(): array
    {
        return ['Open questions', 'Open Questions', 'Domande aperte', 'Preguntas abiertas', 'Questions ouvertes', 'Offene Fragen'];
    }

    /**
     * @return list<string>
     */
    public static function screenNames(): array
    {
        return ['Screens', 'Schermate', 'Pantallas', 'Écrans', 'Bildschirme', 'How it works', 'Come funziona', 'Cómo funciona', 'Comment ça marche', 'Architecture', 'Architettura', 'Arquitectura'];
    }

    /**
     * Every acceptance criterion of the story, in order.
     *
     * @return list<array{key: string, id: string|null, position: int, text: string, done: bool, verify: string, verify_raw: string|null, traces: list<string>, ears: bool, pattern: string|null}>
     */
    public static function criteria(string $body): array
    {
        $section = self::section($body, ArtifactSections::spec()['Acceptance Criteria']);

        if ($section === null) {
            return [];
        }

        $criteria = [];

        foreach (self::items($section) as $position => $item) {
            $text = $item['text'];
            $id = null;

            if (preg_match('/^\**\s*(AC-\d+[a-z]?)\s*\**\s*(?:[—–:·.)|-]\s*)*/iu', $text, $match) === 1) {
                $id = strtoupper($match[1]);
                $text = substr($text, strlen($match[0]));
            }

            $verifyRaw = null;

            if (preg_match('/`?\bverify\s*:\s*([a-z]+)`?/i', $text, $match) === 1) {
                $verifyRaw = strtolower($match[1]);
                $text = str_replace($match[0], '', $text);
            }

            $traces = [];

            if (preg_match('/`?\btraces?\s*:\s*([^`\n]+?)`?\s*$/i', rtrim($text), $match) === 1
                || preg_match('/`\btraces?\s*:\s*([^`\n]+)`/i', $text, $match) === 1) {
                $traces = array_values(array_filter(array_map(
                    static fn (string $id): string => trim($id, " \t*`"),
                    preg_split('/[,·;]+|\s+/u', $match[1]) ?: []
                ), static fn (string $id): bool => preg_match('/^[A-Z]+-[\w.-]+$/i', $id) === 1));
                $text = str_replace($match[0], '', $text);
            }

            $text = trim((string) preg_replace('/[\s—–·|-]+$/u', '', trim($text)));
            $ears = preg_match(self::SHALL, $text) === 1;

            $criteria[] = [
                'key' => $id ?? 'AC-'.($position + 1),
                'id' => $id,
                'position' => $position + 1,
                'text' => $text,
                'done' => $item['done'],
                'verify' => in_array($verifyRaw, self::VERIFY, true) ? $verifyRaw : 'test',
                'verify_raw' => $verifyRaw,
                'traces' => $traces,
                'ears' => $ears,
                'pattern' => $ears ? self::pattern($text) : null,
            ];
        }

        // A criterion with no id is named after its place in the list — unless
        // a numbered one already has that name: two criteria under one key
        // would share their tests and their evidence.
        $taken = array_fill_keys(array_filter(array_column($criteria, 'id')), true);

        foreach ($criteria as $index => $criterion) {
            if ($criterion['id'] !== null) {
                continue;
            }

            for ($number = $criterion['position']; isset($taken['AC-'.$number]); $number++);

            $taken['AC-'.$number] = true;
            $criteria[$index]['key'] = 'AC-'.$number;
        }

        return $criteria;
    }

    /**
     * The questions the story lists, answered or not. A question is answered
     * when its box is ticked or it carries an answer (`**Answer:** …`, or
     * `→ …` after the question mark).
     *
     * @return list<array{id: string, text: string, open: bool}>
     */
    public static function questions(string $body): array
    {
        $section = self::section($body, self::openQuestionNames());

        if ($section === null) {
            return [];
        }

        $questions = [];

        foreach (self::items($section) as $position => $item) {
            $text = $item['text'];

            if (preg_match('/^(none|nessuna|nessuno|ninguna|aucune|keine|n\/a|-)\.?$/iu', trim($text, " _*\t")) === 1) {
                continue;
            }

            $id = '#'.($position + 1);

            if (preg_match('/^\**\s*(Q-\w+(?:[.-]\w+)*)\s*\**\s*(?:[—–:·.)|-]\s*)*/iu', $text, $match) === 1) {
                $id = strtoupper($match[1]);
                $text = substr($text, strlen($match[0]));
            }

            // An arrow is an answer only after the question: `PENDING → SHIPPED?`
            // asks about a transition, and says nothing yet.
            $answered = $item['done']
                || preg_match('/\*\*(answer|risposta|respuesta|réponse|antwort)\b/iu', $text) === 1
                || preg_match('/[?？].*→\s*\S/us', $text) === 1;

            $questions[] = ['id' => $id, 'text' => trim($text), 'open' => ! $answered];
        }

        return $questions;
    }

    /**
     * @return list<array{id: string, text: string, open: bool}>
     */
    public static function openQuestions(string $body): array
    {
        return array_values(array_filter(self::questions($body), static fn (array $question): bool => $question['open']));
    }

    /**
     * The body with one question ticked and its answer written beside it.
     *
     * @throws \InvalidArgumentException when the story has no such question
     */
    public static function answer(string $body, string $question, string $answer): string
    {
        $wanted = strtoupper(trim($question));
        $answer = trim((string) preg_replace('/\s+/', ' ', $answer));
        $lines = preg_split('/\R/', $body) ?: [];
        $inside = false;
        $fenced = false;
        $position = 0;

        foreach ($lines as $index => $line) {
            if (preg_match('/^\s*(```|~~~)/', $line) === 1) {
                $fenced = ! $fenced;

                continue;
            }

            if (! $fenced && self::isMarker($line)) {
                if ($inside) {
                    break;
                }

                $inside = self::markerMatches($line, self::openQuestionNames());

                continue;
            }

            if (! $inside || $fenced || preg_match('/^ ?[-*+]\s+(?:\[( |x|X)\]\s+)?(.+)$/', $line, $match) !== 1) {
                continue;
            }

            $position++;
            $id = preg_match('/^\**\s*(Q-\w+(?:[.-]\w+)*)\s*\**\s*(?:[—–:·.)|-]\s*)*/iu', $match[2], $idMatch) === 1
                ? strtoupper($idMatch[1])
                : '#'.$position;

            if ($id !== $wanted && '#'.$position !== $wanted) {
                continue;
            }

            $lines[$index] = '- [x] '.rtrim($match[2]).' — **Answer:** '.$answer;

            return implode("\n", $lines);
        }

        throw new \InvalidArgumentException("The story has no open question {$question}.");
    }

    /**
     * @return list<string>
     */
    public static function tldrNames(): array
    {
        return ['TL;DR', 'TLDR', 'In breve', 'En resumen', 'En bref', 'Kurz gesagt'];
    }

    /**
     * The story in a sentence or two — its **TL;DR** — on one line, or null.
     */
    public static function tldr(string $body, int $limit = 280): ?string
    {
        $section = self::section($body, self::tldrNames());
        $text = trim((string) preg_replace('/\s+/u', ' ', (string) $section));

        if ($text === '') {
            return null;
        }

        return mb_strlen($text) > $limit ? rtrim(mb_substr($text, 0, $limit - 1)).'…' : $text;
    }

    /**
     * Whether the story shows something besides prose: a functional screen,
     * a diagram, a mockup, or an image.
     */
    public static function hasPicture(string $body): bool
    {
        if (preg_match('/^\s*(```|~~~)\s*(mermaid|text|wireframe|ascii|plantuml)\b/mi', $body) === 1
            || preg_match('/!\[[^\]]*\]\([^)]+\)|\/mockups\//', $body) === 1) {
            return true;
        }

        return self::section($body, self::screenNames()) !== null;
    }

    /**
     * The lines under the first heading or bold label that matches one of the
     * names, up to the next one. Null when the story has no such section.
     *
     * @param  list<string>  $names
     */
    public static function section(string $body, array $names): ?string
    {
        $inside = false;
        $fenced = false;
        $lines = [];

        foreach (preg_split('/\R/', $body) ?: [] as $line) {
            if (preg_match('/^\s*(```|~~~)/', $line) === 1) {
                $fenced = ! $fenced;
            } elseif (! $fenced && self::isMarker($line)) {
                if ($inside) {
                    break;
                }

                $inside = self::markerMatches($line, $names);

                continue;
            }

            if ($inside) {
                $lines[] = $line;
            }
        }

        return $inside ? implode("\n", $lines) : null;
    }

    /**
     * The body without the first section that matches one of the names.
     *
     * @param  list<string>  $names
     */
    public static function without(string $body, array $names): string
    {
        $inside = false;
        $done = false;
        $fenced = false;
        $kept = [];

        foreach (preg_split('/\R/', $body) ?: [] as $line) {
            if (preg_match('/^\s*(```|~~~)/', $line) === 1) {
                $fenced = ! $fenced;
            } elseif (! $fenced && self::isMarker($line)) {
                if ($inside) {
                    $inside = false;
                    $done = true;
                } elseif (! $done && self::markerMatches($line, $names)) {
                    $inside = true;

                    continue;
                }
            }

            if (! $inside) {
                $kept[] = $line;
            }
        }

        return implode("\n", $kept);
    }

    /**
     * Top-level list items of a section, code blocks left out.
     *
     * @return list<array{text: string, done: bool}>
     */
    private static function items(string $section): array
    {
        $items = [];
        $fenced = false;

        foreach (preg_split('/\R/', $section) ?: [] as $line) {
            if (preg_match('/^\s*(```|~~~)/', $line) === 1) {
                $fenced = ! $fenced;

                continue;
            }

            if ($fenced || preg_match('/^ ?[-*+]\s+(?:\[( |x|X)\]\s+)?(.+)$/', $line, $match) !== 1) {
                continue;
            }

            $items[] = ['text' => trim($match[2]), 'done' => strtolower($match[1]) === 'x'];
        }

        return $items;
    }

    private static function isMarker(string $line): bool
    {
        return preg_match('/^\s*#{1,6}\s+\S/', $line) === 1
            || preg_match('/^\s*\*\*[^*\n]+\*\*\s*(?:_[^_\n]*_)?\s*:?\s*$/u', $line) === 1;
    }

    /**
     * @param  list<string>  $names
     */
    private static function markerMatches(string $line, array $names): bool
    {
        $label = trim((string) preg_replace('/_[^_\n]*_/u', '', str_replace(['#', '*', ':'], '', $line)));

        foreach ($names as $name) {
            if (mb_stripos($label, $name) !== false) {
                return true;
            }
        }

        return false;
    }

    private static function pattern(string $text): string
    {
        $opening = mb_strtolower(ltrim($text, " *_\t"));

        foreach (self::PATTERNS as $pattern => $keywords) {
            foreach ($keywords as $keyword) {
                if (str_starts_with($opening, $keyword.' ') || str_starts_with($opening, $keyword.',')) {
                    return $pattern;
                }
            }
        }

        return 'ubiquitous';
    }
}
