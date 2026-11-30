{{-- Destinations mega menu (dropdown panel of a built-in header item; data from the layouts.site composer).
     Destinations are PLACES (App\Support\Places::withJourneys), no regions: a row of 4 photo cards, every place below in 3 columns
     sorted by journey count, and a side panel. Headings, the 4 cards, hidden places and the side panel come from
     Admin > Menus > Mega menus ($menuMega['destinations'], App\Support\MegaMenus). Styles: "Destinations mega menu" in home.css. --}}
@php
    $mm = $menuMega['destinations'];
    $topPlaces = \App\Support\MegaMenus::topPlaces($navPlaces, $mm);
    $listPlaces = \App\Support\MegaMenus::listPlaces($navPlaces, $mm);
    $feat = null;
    if ($mm['side'] === 'featured') {
        $feat = $navFeatured;
    } elseif ($mm['side'] === 'package' && $mm['package_id']) {
        $fp = \App\Models\Package::published()->with('tourType')->find($mm['package_id']);
        $feat = $fp ? \App\Support\Places::card($fp) : $navFeatured;
    }
@endphp
<div class="mega">
    <div @class(['mega-in', 'dmm', 'no-side' => $mm['side'] === 'none'])>
        <div class="dmm-main">
            <div class="dmm-head"><h5>{{ $mm['heading_top'] }}</h5>@if($mm['more_label'] !== '')<a class="more" href="{{ route('destinations.index') }}">{{ $mm['more_label'] }} &rarr;</a>@endif</div>
            <div class="dmm-cards">
                @foreach($topPlaces as $key => $pl)
                    <a href="{{ route('packages.index', ['place' => $key]) }}"><img src="{{ $pl['imageUrl'] }}" alt="" loading="lazy" width="400" height="300"><span><b>{{ $pl['name'] }}</b><small>{{ $pl['count'] }} {{ $pl['count'] === 1 ? 'journey' : 'journeys' }}</small></span></a>
                @endforeach
            </div>
            @if($listPlaces->isNotEmpty())
            <h5 class="dmm-sub">{{ $mm['heading_all'] }}</h5>
            <ul class="dmm-list">
                @foreach($listPlaces as $key => $pl)<li><a href="{{ route('packages.index', ['place' => $key]) }}"><span>{{ $pl['name'] }}</span><small>{{ $pl['count'] }}</small></a></li>@endforeach
            </ul>
            @endif
        </div>
        @if($feat)
        @php $np = $feat->p; @endphp
        <aside class="mega-feat" aria-label="Featured journey">
            <a class="mf-img" href="{{ route('packages.show', $np) }}" tabindex="-1" aria-hidden="true"><img src="{{ $feat->image }}" alt="" loading="lazy">@if($np->tourType)<span class="mf-tag">{{ $np->tourType->name }}</span>@endif</a>
            <div class="mf-body">
                <p class="mp-k">Featured journey</p>
                <h5><a href="{{ route('packages.show', $np) }}">{{ $np->title }}</a></h5>
                <p class="mf-meta">@if($np->nights)<b>{{ $np->nights + 1 }}</b> days &middot; <b>{{ $np->nights }}</b> nights @endif @if($feat->price)<span>From <b>{{ $feat->price }}</b></span>@endif</p>
                <a class="btn sm" href="{{ route('packages.show', $np) }}">View journey <i aria-hidden="true">&rarr;</i></a>
            </div>
        </aside>
        @elseif($mm['side'] !== 'none')
        @include('layouts.nav._promo', ['p' => $mm['promo'], 'cls' => 'mega-promo'])
        @endif
    </div>
</div>
