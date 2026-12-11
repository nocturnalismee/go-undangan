@php($familySides = ['groom_family' => 'Keluarga mempelai pria', 'bride_family' => 'Keluarga mempelai wanita'])
@php($hasFamily = collect($familySides)->keys()->contains(fn ($key) => is_array($invitation['family'][$key] ?? null) && array_filter($invitation['family'][$key])))

@if ($hasFamily)
    <section class="gu-invitation-section" aria-labelledby="family-heading">
        <p class="gu-eyebrow">Dengan hormat</p>
        <h2 id="family-heading">Keluarga</h2>
        <div class="gu-couple-grid">
            @foreach ($familySides as $sideKey => $label)
                @php($side = $invitation['family'][$sideKey] ?? [])
                @if (is_array($side) && $side !== [])
                    <article class="gu-couple-card">
                        <h3>{{ $label }}</h3>
                        @foreach (['father' => 'Bapak', 'mother' => 'Ibu'] as $parentKey => $parentLabel)
                            @php($parent = $side[$parentKey] ?? '')
                            @if (is_string($parent) && trim($parent) !== '')
                                <p>{{ $parentLabel }} {{ $parent }}</p>
                            @endif
                        @endforeach
                    </article>
                @endif
            @endforeach
        </div>
    </section>
@endif
