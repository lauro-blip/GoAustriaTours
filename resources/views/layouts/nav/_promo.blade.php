{{-- Side panel of a mega menu (texts from Admin > Menus > Mega menus). Vars: $p (promo: kicker, title, text, button, url), $cls (mega-promo | mega-help), $withPhone (opt). --}}
@php $pb = \App\Support\MegaMenus::button($p); @endphp
<aside class="{{ $cls }}" aria-label="{{ $p['kicker'] ?: $p['title'] ?: 'Personal planning' }}">
    @if($p['kicker'] !== '')<p class="mp-k">{{ $p['kicker'] }}</p>@endif
    @if($p['title'] !== '')<h5>{{ \App\Support\Menus::fill($p['title'], $brand) }}</h5>@endif
    @if($p['text'] !== '')<p @class(['mh-lead' => $cls === 'mega-help'])>{{ \App\Support\Menus::fill($p['text'], $brand) }}</p>@endif
    @if($p['button'] !== '')<a class="btn sm" href="{{ $pb['href'] }}" @if($pb['quote']) data-quote @endif>{{ $p['button'] }} <i aria-hidden="true">&rarr;</i></a>@endif
    @if(! empty($withPhone) && $phone && ! str_contains($phone, '[CONFIRM'))<a class="mh-call" href="tel:{{ $tel }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z"/></svg>{{ $phone }}</a>@endif
</aside>
