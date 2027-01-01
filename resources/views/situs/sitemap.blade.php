{!! '<'.'?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
@foreach ($url as $u)
    <url>
        <loc>{{ $u['loc'] }}</loc>
        @if (! empty($u['mod']))<lastmod>{{ $u['mod']->toAtomString() }}</lastmod>@endif
        <priority>{{ $u['prio'] }}</priority>
    </url>
@endforeach
</urlset>
