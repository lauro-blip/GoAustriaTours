{{-- Austria Vacations mega menu (dropdown panel of a built-in header item; data from the layouts.site composer).
     Tour type cards come from Admin > Tour types; heading, link label and side panel from Admin > Menus > Mega menus ($menuMega['vacations']). --}}
@php $mm = $menuMega['vacations']; @endphp
<div class="mega">
    <div @class(['mega-in', 'tt', 'no-side' => ! $mm['show_side']])>
        <div>
            <h5>{{ $mm['heading'] }}</h5>
            <div class="mega-cards c3">
                @foreach($tourTypes as $t)
                    @php $tn = $pkgCounts['type'][$t->id] ?? 0; @endphp
                    <a href="{{ route('tours.show', $t->slug) }}"><img src="{{ $w($wayImg[$t->slug] ?? $winter[($loop->index + 2) % count($winter)], '-768') }}" alt="" loading="lazy"><span><b>{{ $t->name }}</b><em>{{ \Illuminate\Support\Str::limit((string) $t->tagline, 40) }}</em>@if($tn)<small>{{ $tn }} {{ $tn === 1 ? 'journey' : 'journeys' }}</small>@endif</span></a>
                @endforeach
            </div>
            @if($mm['more_label'] !== '')<a class="more" href="{{ route('tours.index') }}">{{ $mm['more_label'] }} &rarr;</a>@endif
        </div>
        @if($mm['show_side'])@include('layouts.nav._promo', ['p' => $mm['promo'], 'cls' => 'mega-help'])@endif
    </div>
</div>
