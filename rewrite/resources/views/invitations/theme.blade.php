@extends('layouts.public')

@section('title', $invitation['title'].' | Go Undangan')
@section('description', $invitation['couple_names'] ?: 'Undangan digital Go Undangan.')
@section('canonical', $canonicalUrl ?? '')
@section('robots', $isPreview || $isPersonalized ? 'noindex,nofollow' : 'index,follow')
@section('body-class', 'gu-invitation-page')

@section('content')
    <div class="gu-invitation" data-theme="{{ $theme['key'] }}" style="{{ $themeStyle }}">
        @foreach ($theme['sections'] as $section)
            @include('invitations.sections.'.$section, ['invitation' => $invitation])
        @endforeach
    </div>
@endsection
