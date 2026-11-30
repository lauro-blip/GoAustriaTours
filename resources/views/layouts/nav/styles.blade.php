{{-- Travel Style mega menu (dropdown panel of a built-in header item; data from the layouts.site composer).
     Each style = a row with a small photo (`{image}-240.webp`), name, one-line text and journey count; promo panel on the right.
     Heading, hidden styles and the side panel come from Admin > Menus > Mega menus ($menuMega['styles']). --}}
@php $mm = $menuMega['styles']; @endphp
<div class="mega">
    <div @class(['mega-in', 'sty', 'no-side' => ! $mm['show_side']])>
        <div>
            <h5>{{ $mm['heading'] }}</h5>
            <ul class="sty-list">
                @foreach(config('goaustria.travel_styles', []) as $slug => $st)
                    @continue(in_array($slug, $mm['hidden'], true))
                    @php $sc = $navStyles[$slug]['count'] ?? 0; @endphp
                    <li><a href="{{ route('packages.index', ['style' => $slug]) }}">
                        <span class="sty-img"><img src="{{ asset('images/'.$st['image'].'-240.webp') }}" alt="" loading="lazy" width="240" height="160"></span>
                        <span class="sty-txt"><b>{{ $st['name'] }}</b><em>{{ $st['text'] }}</em><small>@if($sc > 0){{ $sc }} {{ $sc === 1 ? 'journey' : 'journeys' }}@else Discover @endif <i aria-hidden="true">&rarr;</i></small></span>
                    </a></li>
                @endforeach
            </ul>
            @if(! $mm['show_side'] && $mm['more_label'] !== '')<a class="more" href="{{ route('styles.index') }}">{{ $mm['more_label'] }} &rarr;</a>@endif
        </div>
        @if($mm['show_side'])
        @php $p = $mm['promo']; $pb = \App\Support\MegaMenus::button($p); @endphp
        <aside class="sty-promo">
            @if($p['kicker'] !== '')<p class="mp-k">{{ $p['kicker'] }}</p>@endif
            @if($p['title'] !== '')<h5>{{ \App\Support\Menus::fill($p['title'], $brand) }}</h5>@endif
            @if($p['text'] !== '')<p>{{ \App\Support\Menus::fill($p['text'], $brand) }}</p>@endif
            @if($p['button'] !== '')<a class="btn sm" href="{{ $pb['href'] }}" @if($pb['quote']) data-quote data-interest="Travel style advice" @endif>{{ $p['button'] }} <i aria-hidden="true">&rarr;</i></a>@endif
            @if($mm['more_label'] !== '')<a class="sty-all" href="{{ route('styles.index') }}">{{ $mm['more_label'] }} <i aria-hidden="true">&rarr;</i></a>@endif
        </aside>
        @endif
    </div>
</div>
