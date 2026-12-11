@props(['eyebrow' => null, 'title' => null, 'titleId' => null])

<section {{ $attributes->class(['gu-invitation-section']) }} @if ($titleId !== null) aria-labelledby="{{ $titleId }}" @endif>
    @if ($eyebrow !== null)
        <p class="gu-eyebrow">{{ $eyebrow }}</p>
    @endif
    @if ($title !== null)
        <h2 @if ($titleId !== null) id="{{ $titleId }}" @endif>{{ $title }}</h2>
    @endif
    {{ $slot }}
</section>
