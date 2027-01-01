@php $menit = max(2, (int) ceil(str_word_count(strip_tags($a->summary.' '.implode(' ', (array) $a->steps).' '.$a->note.' '.$a->body)) / 180)); @endphp
<a href="{{ route('panduan.show', $a->slug) }}" class="apr2">
    <span class="th">@if ($a->image)<img src="{{ \App\Support\Situs::gambar($a->image) }}" alt="" class="ok" width="84" height="84" loading="lazy" decoding="async">@endif</span>
    <span class="tx">
        @if ($a->audience)<em style="color:#236457">{{ $a->audience }}</em>@endif
        <b>{{ $a->title }}</b>
        <small>{{ \Illuminate\Support\Str::before($a->author ?: 'Tim Agronomi', ' AkarTanah') }} · {{ $menit }} mnt baca</small>
    </span>
</a>
