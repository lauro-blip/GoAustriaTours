{{-- About Us mega menu (dropdown panel of a built-in header item; data from the layouts.site composer).
     Links, legal links, journal post and side panel from Admin > Menus > Mega menus ($menuMega['about']); pages placed in the
     About Us menu from Admin > Pages are added after the links. "{brand}" in texts is replaced. --}}
@php $mm = $menuMega['about']; @endphp
<div class="mega">
    <div @class(['mega-in', 'ab', 'no-post' => ! ($mm['show_post'] && $navPost), 'no-side' => ! $mm['show_side']])>
        <div>
            <h5>{{ $mm['heading'] }}</h5>
            <ul class="mega-links">
                @foreach($mm['links'] as $l)<li><a href="{{ \App\Support\Menus::href($l['url']) }}"><b>{{ \App\Support\Menus::fill($l['label'], $brand) }}</b>@if($l['text'] !== '')<em>{{ \App\Support\Menus::fill($l['text'], $brand) }}</em>@endif</a></li>@endforeach
                @foreach($navPages['about'] ?? [] as $np)<li><a href="{{ route('pages.show', $np->slug) }}"><b>{{ $np->title }}</b>@if($np->intro)<em>{{ \Illuminate\Support\Str::limit($np->intro, 48) }}</em>@endif</a></li>@endforeach
            </ul>
            @if($mm['show_legal'])<p class="mega-legal"><a href="{{ route('terms') }}">Terms &amp; Conditions</a><a href="{{ route('privacy') }}">Privacy Policy</a><a href="{{ route('photo-credits') }}">Photo credits</a></p>@endif
        </div>
        @if($mm['show_post'] && $navPost)
        <div>
            <h5>{{ $mm['post_heading'] }}</h5>
            <article class="mega-feat mega-post">
                <a class="mf-img" href="{{ route('journal.show', $navPost) }}" tabindex="-1" aria-hidden="true"><img src="{{ $navPost->imageUrl() }}" alt="" loading="lazy">@if($navPost->category)<span class="mf-tag">{{ $navPost->category }}</span>@endif</a>
                <div class="mf-body">
                    <h5><a href="{{ route('journal.show', $navPost) }}">{{ $navPost->title }}</a></h5>
                    <a class="more" href="{{ route('journal.show', $navPost) }}">Read article &rarr;</a>
                </div>
            </article>
        </div>
        @endif
        @if($mm['show_side'])@include('layouts.nav._promo', ['p' => $mm['promo'], 'cls' => 'mega-help', 'withPhone' => true])@endif
    </div>
</div>
