@if ($invitation['groom']['name'] !== '' || $invitation['bride']['name'] !== '')
    <x-invitation.section eyebrow="Kedua mempelai" title="Dengan bahagia" title-id="couple-heading">
        <div class="gu-couple-grid">
            @foreach (['groom' => 'Mempelai pria', 'bride' => 'Mempelai wanita'] as $personKey => $label)
                @php($person = $invitation[$personKey])
                @if ($person['name'] !== '')
                    <article class="gu-couple-card">
                        <p class="gu-eyebrow">{{ $label }}</p>
                        <h3>{{ $person['full_name'] ?: $person['name'] }}</h3>
                        @if ($person['bio'] !== '')
                            <p>{{ $person['bio'] }}</p>
                        @endif
                    </article>
                @endif
            @endforeach
        </div>
    </x-invitation.section>
@endif
