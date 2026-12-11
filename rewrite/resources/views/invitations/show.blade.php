<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="{{ $isPreview ? 'noindex, nofollow' : 'index, follow' }}">
    @if ($canonicalUrl !== null)
        <link rel="canonical" href="{{ $canonicalUrl }}">
    @endif
    <meta name="description" content="{{ $invitation['couple_names'] ?: 'Undangan digital' }}">
    <title>{{ $invitation['title'] }} | Go Undangan</title>
</head>
<body>
    <main>
        <h1>{{ $invitation['couple_names'] ?: $invitation['title'] }}</h1>
        @if ($invitation['events'] !== [])
            <section aria-labelledby="event-heading">
                <h2 id="event-heading">Acara</h2>
                @foreach ($invitation['events'] as $event)
                    <article>
                        <h3>{{ $event['title'] }}</h3>
                        <p>{{ $event['date'] }} {{ $event['time_start'] }}</p>
                        @if ($event['venue'] !== '')
                            <p>{{ $event['venue'] }}</p>
                        @endif
                        @if ($event['address'] !== '')
                            <p>{{ $event['address'] }}</p>
                        @endif
                    </article>
                @endforeach
            </section>
        @endif
    </main>
</body>
</html>
