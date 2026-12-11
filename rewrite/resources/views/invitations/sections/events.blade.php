@if ($invitation['events'] !== [])
    <x-invitation.section id="acara" eyebrow="Catat waktunya" title="Rangkaian acara" title-id="events-heading">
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
    </x-invitation.section>
@endif
