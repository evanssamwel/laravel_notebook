<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $notebook->title }} — Print Book</title>
    <style>
        @page {
            margin: 18mm 20mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            background: #f5f2eb;
            color: #343028;
            font-family: Georgia, "Times New Roman", serif;
            line-height: 1.75;
            margin: 0;
            padding: 2rem 1.25rem 4rem;
        }
        .print-toolbar {
            align-items: center;
            background: #fffdf8;
            border: 1px solid #e6dece;
            border-radius: 10px;
            display: flex;
            gap: 1rem;
            justify-content: space-between;
            margin: 0 auto 2rem;
            max-width: 780px;
            padding: .85rem 1.25rem;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
        }
        .print-toolbar a,
        .print-toolbar button {
            border-radius: 6px;
            cursor: pointer;
            font-size: .88rem;
            padding: .5rem 1rem;
            text-decoration: none;
        }
        .btn-back {
            background: transparent;
            border: 1px solid #d4c6b0;
            color: #5c4b35;
        }
        .btn-print {
            background: #806747;
            border: 1px solid #806747;
            color: #fffdf8;
        }
        .book-shell {
            background: #fffdf8;
            border: 1px solid #e6dece;
            border-radius: 6px;
            box-shadow: 0 12px 34px rgba(62, 49, 31, .07);
            margin: 0 auto;
            max-width: 780px;
            padding: 3.5rem clamp(1.5rem, 5vw, 4rem);
        }
        .book-cover {
            border-bottom: 1px solid #e6dece;
            margin-bottom: 3rem;
            padding-bottom: 2.5rem;
            text-align: center;
        }
        .book-eyebrow {
            color: #8d7555;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            font-size: .72rem;
            font-weight: 700;
            letter-spacing: .18em;
            margin: 0 0 .75rem;
            text-transform: uppercase;
        }
        .book-cover h1 {
            font-size: 2.4rem;
            font-weight: 400;
            margin: 0 0 .6rem;
        }
        .book-meta {
            color: #7d7365;
            font-size: .92rem;
            font-style: italic;
            margin: 0;
        }
        .book-entry {
            border-bottom: 1px solid #eee7da;
            margin-bottom: 2.75rem;
            padding-bottom: 2.5rem;
            break-inside: avoid-page;
        }
        .book-entry:last-child {
            border-bottom: 0;
            margin-bottom: 0;
            padding-bottom: 0;
        }
        .entry-date {
            color: #8d7555;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            font-size: .78rem;
            letter-spacing: .08em;
            margin: 0 0 .35rem;
            text-transform: uppercase;
        }
        .book-entry h2 {
            font-size: 1.65rem;
            font-weight: 400;
            margin: 0 0 .65rem;
        }
        .entry-meta-pills {
            color: #7b7163;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            font-size: .8rem;
            margin: 0 0 1.25rem;
        }
        .entry-body p {
            margin: 0 0 1rem;
        }
        .entry-body blockquote {
            border-left: 3px solid #cbb99d;
            color: #6b6154;
            font-style: italic;
            margin: 1rem 0;
            padding-left: 1rem;
        }
        .entry-body img {
            border-radius: 4px;
            display: block;
            margin: 1.25rem auto;
            max-width: 100%;
        }
        .polaroid-grid {
            display: grid;
            gap: 1.15rem;
            grid-template-columns: repeat(auto-fill, minmax(190px, 1fr));
            margin-top: 1.5rem;
        }
        .polaroid-card {
            background: #fff;
            border: 1px solid #e7dfd1;
            box-shadow: 0 4px 12px rgba(52, 40, 26, .08);
            padding: .55rem .55rem 1.3rem;
            break-inside: avoid;
        }
        .polaroid-card img {
            aspect-ratio: 4 / 3;
            display: block;
            object-fit: cover;
            width: 100%;
        }
        .polaroid-caption {
            color: #6b6154;
            font-size: .82rem;
            font-style: italic;
            margin: .55rem 0 0;
            text-align: center;
        }
        @media print {
            body {
                background: #fff;
                padding: 0;
            }
            .print-toolbar {
                display: none;
            }
            .book-shell {
                border: 0;
                box-shadow: none;
                max-width: 100%;
                padding: 0;
            }
            .book-cover {
                break-after: page;
                padding-top: 25vh;
            }
        }
    </style>
</head>
<body>
    <div class="print-toolbar">
        <a href="{{ route('notebook.index') }}" class="btn-back">← Back to journal</a>
        <button type="button" class="btn-print" onclick="window.print()">Print / Save as PDF</button>
    </div>

    <main class="book-shell">
        <header class="book-cover">
            <p class="book-eyebrow">{{ $singleMode ? 'JOURNAL PAGE' : 'PRIVATE JOURNAL EDITION' }}</p>
            <h1>{{ $notebook->title }}</h1>
            <p class="book-meta">
                {{ $notes->count() }} {{ $notes->count() === 1 ? 'entry' : 'entries' }}
                · Printed {{ now()->format('F j, Y') }}
            </p>
        </header>

        @forelse ($notes as $note)
            <article class="book-entry">
                <p class="entry-date">
                    {{ $note->date }}
                    @if($note->location) · {{ $note->location }} @endif
                    @if($note->weather) · {{ $note->weather }} @endif
                    @if($note->is_pinned) · ★ Pinned @endif
                </p>
                <h2>{{ $note->title }}</h2>

                @if ($note->mood || (is_array($note->tags) && count($note->tags)))
                    <p class="entry-meta-pills">
                        @if ($note->mood)
                            Mood: {{ ucfirst($note->mood) }}
                        @endif
                        @if ($note->mood && is_array($note->tags) && count($note->tags))
                            ·
                        @endif
                        @if (is_array($note->tags) && count($note->tags))
                            {{ implode(' ', array_map(fn ($t) => '#'.$t, $note->tags)) }}
                        @endif
                    </p>
                @endif

                <div class="entry-body">
                    {!! $note->content !!}
                </div>

                @if (is_array($note->photos) && count($note->photos))
                    <div class="polaroid-grid">
                        @foreach ($note->photos as $photo)
                            <figure class="polaroid-card">
                                <img src="{{ $photo['url'] }}" alt="{{ $photo['caption'] ?? 'Journal photo' }}">
                                @if (! empty($photo['caption']))
                                    <figcaption class="polaroid-caption">{{ $photo['caption'] }}</figcaption>
                                @endif
                            </figure>
                        @endforeach
                    </div>
                @endif
            </article>
        @empty
            <p class="book-meta" style="text-align:center;">No entries in this journal yet.</p>
        @endforelse
    </main>
</body>
</html>
