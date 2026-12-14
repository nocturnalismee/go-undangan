@extends('layouts.public')

@section('title', $invitation['title'].' | Go Undangan')
@section('description', $invitation['couple_names'] ?: 'Undangan digital Go Undangan.')
@section('canonical', $canonicalUrl ?? '')
@section('robots', $isPreview || $isPersonalized ? 'noindex,nofollow' : 'index,follow')
@section('body-class', 'gu-invitation-page')

@section('content')
    @php($motionPreset = \App\Support\ThemeMotion::preset($theme['motion'] ?? null))
    <div class="gu-invitation" data-theme="{{ $theme['key'] }}" @if ($motionPreset !== null) data-motion-preset="{{ $motionPreset }}" @endif style="{{ $themeStyle }}">
        @foreach ($theme['sections'] as $section)
            @include('invitations.sections.'.$section, ['invitation' => $invitation])
        @endforeach
    </div>
@endsection
