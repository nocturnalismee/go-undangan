{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
@foreach ($invitations as $invitation)
    <url>
        <loc>{{ route('invitation.show', ['slug' => $invitation->slug]) }}</loc>
        @if ($invitation->updated_at !== null)
            <lastmod>{{ $invitation->updated_at->toAtomString() }}</lastmod>
        @endif
    </url>
@endforeach
</urlset>
