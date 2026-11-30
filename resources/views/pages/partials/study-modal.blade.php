{{-- Quote popup for the design studies: opened by any [data-quote] link (they keep a real href as the no-JS fallback).
     Posts to the ONE enquiry endpoint as form_name "header-modal" (same consent, honeypot, reCAPTCHA and server rules as every other form). --}}
@php
    $mFailed = old('form_name') === 'header-modal';
    $mErr = fn ($f) => $mFailed ? $errors->first($f) : null;
    $mKey = \App\Models\Setting::get('recaptcha_site_key', config('goaustria.recaptcha.site_key'));
    $mPackage = $mFailed ? \App\Models\Package::find(old('package_id')) : null;
@endphp
<dialog class="qm" data-qm data-site-key="{{ $mKey }}" @if($mFailed) data-open @endif aria-labelledby="qm-title">
    <form method="POST" action="{{ route('enquiry.store') }}" novalidate data-qm-form>
        @csrf
        <input type="hidden" name="form_name" value="header-modal">
        <input type="hidden" name="page_url" value="{{ url()->full() }}">
        <input type="hidden" name="package_id" value="{{ $mPackage?->id }}" data-qm-package-id>
        <div class="hp" aria-hidden="true"><label>Leave this field empty <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
        <button type="button" class="qm-x" data-qm-close aria-label="Close">&times;</button>
        <span class="qtag">Complimentary &middot; No obligation</span>
        <h2 id="qm-title">Tell us about your trip</h2>
        <p class="qm-for" data-qm-for @if(! $mPackage) hidden @endif>@if($mPackage)Enquiring about: <b>{{ $mPackage->title }}</b>@endif</p>
        <p class="qm-sub">A personal quote from a local Austria expert.</p>
        {{-- Labels stay for screen readers (.sr-only) but are hidden: placeholders keep the popup short enough to fit without scrolling. --}}
        <div class="fields">
            <label class="q-half"><span class="sr-only">First name</span><input name="first_name" value="{{ $mFailed ? old('first_name') : '' }}" placeholder="First name" required autocomplete="given-name">@if($mErr('first_name'))<em class="err">{{ $mErr('first_name') }}</em>@endif</label>
            <label class="q-half"><span class="sr-only">Last name</span><input name="last_name" value="{{ $mFailed ? old('last_name') : '' }}" placeholder="Last name" required autocomplete="family-name">@if($mErr('last_name'))<em class="err">{{ $mErr('last_name') }}</em>@endif</label>
            <label class="wide"><span class="sr-only">Email</span><input type="email" name="email" value="{{ $mFailed ? old('email') : '' }}" placeholder="Email" required autocomplete="email">@if($mErr('email'))<em class="err">{{ $mErr('email') }}</em>@endif</label>
            <label class="q-cc"><span class="sr-only">Country</span><select name="country" autocomplete="country">@foreach(\App\Support\Countries::options() as $iso => [$dial, $label])<option value="{{ $iso }}" @selected(($mFailed ? old('country', 'US') : 'US') === $iso)>{{ $iso }} {{ $dial }}</option>@endforeach</select></label>
            <label class="q-ph"><span class="sr-only">Phone</span><input type="tel" name="phone" value="{{ $mFailed ? old('phone') : '' }}" placeholder="Phone" required inputmode="tel" autocomplete="tel" data-phone>@if($mErr('phone'))<em class="err">{{ $mErr('phone') }}</em>@endif</label>
            @php $mDate = $mFailed ? old('travel_date') : ''; @endphp
            {{-- Date inputs cannot show a placeholder, so .q-dph stands in for one until a date is picked (study-modal.js toggles .filled). --}}
            <label class="wide q-dt{{ $mDate ? ' filled' : '' }}"><span class="sr-only">Preferred travel date (optional, an approximate date is fine)</span><span class="q-dph" aria-hidden="true">Preferred travel date (approximate is fine)</span><input type="date" name="travel_date" value="{{ $mDate }}" min="{{ now()->format('Y-m-d') }}" max="{{ now()->addYears(3)->format('Y-m-d') }}" data-date>@if($mErr('travel_date'))<em class="err">{{ $mErr('travel_date') }}</em>@endif</label>
            <label class="wide"><span class="sr-only">Anything we should know? (optional)</span><textarea name="special_request" rows="2" placeholder="Anything we should know? (optional)">{{ $mFailed ? old('special_request') : '' }}</textarea></label>
        </div>
        <label class="consent"><input type="checkbox" name="consent" value="1" required><span>{!! \App\Support\Consent::html() !!}</span></label>
        @if($mErr('consent'))<em class="err">{{ $mErr('consent') }}</em>@endif
        <div class="captcha" data-qm-captcha></div>
        <p class="err" data-qm-captcha-err hidden>Please tick &ldquo;I&rsquo;m not a robot&rdquo;.</p>
        @if($mErr('g-recaptcha-response'))<em class="err">{{ $mErr('g-recaptcha-response') }}</em>@endif
        <button type="submit" class="btn qm-submit">Request my quote <i aria-hidden="true">&rarr;</i></button>
    </form>
</dialog>
