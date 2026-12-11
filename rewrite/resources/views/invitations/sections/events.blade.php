@if ($invitation['events'] !== [])
    <section id="acara" class="gu-invitation-section" aria-labelledby="events-heading">
        <p class="gu-eyebrow">Catat waktunya</p>
        <h2 id="events-heading">Rangkaian acara</h2>
        <div class="gu-event-grid">
            @foreach ($invitation['events'] as $event)
                <article class="gu-event-card">
                    <h3>{{ $event['title'] }}</h3>
                    <p class="gu-event-time">{{ $event['date'] }}@if ($event['time_start'] !== '') · {{ $event['time_start'] }}@endif</p>
                    @if ($event['venue'] !== '')
                        <p>{{ $event['venue'] }}</p>
                    @endif
                    @if ($event['address'] !== '')
                        <p>{{ $event['address'] }}</p>
                    @endif
                    @if ($event['note'] !== '')
                        <p>{{ $event['note'] }}</p>
                    @endif
                    @if ($event['maps_url'] !== '')
                        <a class="gu-invitation-link" href="{{ $event['maps_url'] }}" target="_blank" rel="noopener noreferrer">Buka peta</a>
                    @endif
                </article>
            @endforeach
        </div>
    </section>
@endif
