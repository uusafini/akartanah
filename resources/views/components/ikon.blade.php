@props(['nama', 'tebal' => 2])
<svg {{ $attributes->merge(['class' => 'lucide lucide-'.$nama]) }} xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="{{ $tebal }}" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! config('situs_ikon.'.$nama) !!}</svg>
