@extends('admin.layout')
@section('title', 'Menus')
@section('heading', 'Menus & footer')
@section('actions')<x-button :href="route('home')" variant="outline" target="_blank" rel="noopener">View site &nearr;</x-button>@endsection

@php
    $card = 'rounded-xl border border-line bg-white p-5 sm:p-6';
    $in = 'w-full rounded-lg border border-line bg-white px-3 py-2';
    $sm = 'rounded border border-line bg-white px-2 py-1 text-sm disabled:opacity-30';
@endphp

@section('content')
<form method="POST" action="{{ route('admin.menus.update') }}" @submit="dirty = false"
      x-data="menuEditor(@js(['header' => $header, 'footer' => $footer, 'choices' => $choices, 'headerLabels' => $headerLabels, 'footerLabels' => $footerLabels, 'mega' => $megaMenus, 'megaChoices' => $megaChoices, 'megaKeys' => $mega]))"
      class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_320px]">
    @csrf @method('PUT')
    <input type="hidden" name="header_json" :value="json(h)">
    <input type="hidden" name="footer_json" :value="json(f)">
    <input type="hidden" name="mega_json" :value="json(m)">


    <div class="min-w-0 space-y-6">
        {{-- ============ HEADER ============ --}}
        <section class="{{ $card }}">
            <h2 class="text-2xl">Header menu</h2>
            <p class="mb-4 text-sm text-muted">Rename, reorder or hide the menu items. Items with a dropdown keep it (its content comes from your destinations, tour types, travel styles and pages). Add your own links anywhere. The mobile menu follows the same order.</p>
            <ol class="space-y-2">
                <template x-for="(it, i) in h.items" :key="i">
                    <li class="flex flex-wrap items-center gap-2 rounded-lg border p-3" :class="it.hidden ? 'border-dashed border-secondary bg-sand/30 opacity-70' : 'border-line bg-white'">
                        <span class="grid size-7 shrink-0 place-items-center rounded-full bg-brand text-xs font-semibold text-white" x-text="i + 1"></span>
                        <div class="min-w-48 flex-1">
                            <input type="text" x-model="it.label" maxlength="40" class="{{ $in }}" :aria-label="'Menu label ' + (i + 1)" placeholder="Label">
                            <p class="mt-1 text-xs text-muted" x-show="it.key !== 'link'"><span x-text="'Built-in: ' + builtinName(it)"></span><span x-show="hasMega(it)"> (with dropdown)</span><span x-show="it.hidden" class="text-amber-800"> · hidden</span></p>
                            <div x-show="it.key === 'link'" class="mt-2 flex flex-wrap gap-2">
                                <select class="{{ $in }} max-w-56 text-sm" @change="pick(it, $event.target.value); $event.target.value = ''"><option value="">Pick a page…</option><template x-for="c in choices" :key="c.url"><option :value="c.url" x-text="c.label"></option></template></select>
                                <input type="text" x-model="it.url" maxlength="300" placeholder="/page or https://…" class="{{ $in }} min-w-48 flex-1 text-sm" aria-label="Link address">
                            </div>
                        </div>
                        <div class="flex flex-wrap gap-1">
                            <button type="button" class="{{ $sm }}" @click="move(h.items, i, -1)" :disabled="i === 0" aria-label="Move up">&uarr;</button>
                            <button type="button" class="{{ $sm }}" @click="move(h.items, i, 1)" :disabled="i === h.items.length - 1" aria-label="Move down">&darr;</button>
                            <button type="button" class="{{ $sm }}" @click="it.hidden = ! it.hidden" x-text="it.hidden ? 'Show' : 'Hide'"></button>
                            <button type="button" class="{{ $sm }} border-red-300 text-red-800" x-show="it.key === 'link'" @click="remove(h.items, i)">Remove</button>
                        </div>
                    </li>
                </template>
            </ol>
            <button type="button" class="mt-3 rounded-full border-2 border-brand px-4 py-1.5 text-sm font-semibold text-brand disabled:opacity-40" @click="addHeaderLink()" :disabled="h.items.length >= 12">+ Add a link</button>
            <p class="mt-2 text-xs text-muted">Tip: 6 or 7 items fit on one line on laptop screens.</p>

            <div class="mt-6 grid gap-4 border-t border-line pt-5 sm:grid-cols-2">
                <div><label class="mb-1 block text-sm font-medium" for="cta-l">Header button label</label><input id="cta-l" type="text" x-model="h.cta_label" maxlength="40" class="{{ $in }}" placeholder="Empty hides the button"></div>
                <div><label class="mb-1 block text-sm font-medium" for="cta-u">Header button link</label>
                    <input id="cta-u" type="text" x-model="h.cta_url" maxlength="300" class="{{ $in }}" placeholder="Empty opens the quote form">
                    <p class="mt-1 text-xs text-muted">Leave empty to open the quote form (best for Google Ads leads).</p></div>
            </div>
        </section>

        {{-- ============ MEGA MENUS (App\Support\MegaMenus) ============ --}}
        <section class="{{ $card }}" id="mega-menus">
            <h2 class="text-2xl">Mega menus</h2>
            <p class="mb-4 text-sm text-muted">The dropdown panels of Destinations, Austria Vacations, Travel Style and About Us (desktop; the mobile menu follows the lists and links). Edit the headings, choose what shows and change the side panel. Journeys, places, tour types and styles themselves come from their own screens.</p>

            <div class="mb-5 flex flex-wrap gap-1 rounded-lg bg-sand/40 p-1" role="tablist" aria-label="Mega menu">
                @foreach($megaPanels as $pk => $pl)
                    <button type="button" role="tab" :aria-selected="megaTab === '{{ $pk }}'" @click="megaTab = '{{ $pk }}'"
                            class="rounded-md px-3 py-1.5 text-sm font-medium" :class="megaTab === '{{ $pk }}' ? 'bg-white text-brand shadow-sm' : 'text-muted hover:text-brand'">{{ $pl }}</button>
                @endforeach
            </div>

            {{-- Destinations --}}
            <div x-show="megaTab === 'destinations'" class="space-y-5">
                <div class="grid gap-4 sm:grid-cols-3">
                    <div><label class="mb-1 block text-sm font-medium" for="md-ht">Heading above the photo cards</label><input id="md-ht" type="text" x-model="m.destinations.heading_top" maxlength="40" class="{{ $in }}"></div>
                    <div><label class="mb-1 block text-sm font-medium" for="md-ha">Heading above the list</label><input id="md-ha" type="text" x-model="m.destinations.heading_all" maxlength="40" class="{{ $in }}"></div>
                    <div><label class="mb-1 block text-sm font-medium" for="md-ml">Link to /destinations</label><input id="md-ml" type="text" x-model="m.destinations.more_label" maxlength="40" class="{{ $in }}" placeholder="Empty hides the link"></div>
                </div>
                <div>
                    <p class="mb-1 text-sm font-medium">The 4 photo cards</p>
                    <p class="mb-2 text-xs text-muted">Leave on "Automatic" to show the places with the most journeys. Only places we hold a photo of can be cards.</p>
                    <div class="grid gap-2 sm:grid-cols-4">
                        <template x-for="i in [0, 1, 2, 3]" :key="i">
                            <select class="{{ $in }} text-sm" :aria-label="'Photo card ' + (i + 1)" @change="setTop(i, $event.target.value)">
                                <option value="" :selected="! m.destinations.top[i]" x-text="'Card ' + (i + 1) + ': automatic'"></option>
                                <template x-for="p in mc.places.filter((p) => p.photo)" :key="p.key"><option :value="p.key" :selected="m.destinations.top[i] === p.key" x-text="p.name"></option></template>
                            </select>
                        </template>
                    </div>
                </div>
                <div>
                    <p class="mb-2 text-sm font-medium">Places in the list <span class="font-normal text-muted">(untick to hide; places only show when a journey goes there)</span></p>
                    <div class="flex flex-wrap gap-2">
                        <template x-for="p in mc.places" :key="p.key">
                            <label class="inline-flex cursor-pointer items-center gap-1.5 rounded-full border px-3 py-1 text-sm" :class="m.destinations.hidden.includes(p.key) ? 'border-dashed border-secondary text-muted line-through' : 'border-line bg-white text-ink'">
                                <input type="checkbox" class="h-3.5 w-3.5 accent-[#0F3B59]" :checked="! m.destinations.hidden.includes(p.key)" @change="toggleKey(m.destinations.hidden, p.key)"><span x-text="p.name"></span>
                            </label>
                        </template>
                    </div>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div><label class="mb-1 block text-sm font-medium" for="md-side">Right-hand side</label>
                        <select id="md-side" x-model="m.destinations.side" class="{{ $in }}">@foreach($megaChoices['sides'] as $sk => $sl)<option value="{{ $sk }}">{{ $sl }}</option>@endforeach</select></div>
                    <div x-show="m.destinations.side === 'package'"><label class="mb-1 block text-sm font-medium" for="md-pkg">Journey to feature</label>
                        <select id="md-pkg" x-model.number="m.destinations.package_id" class="{{ $in }}"><option value="">Choose a journey…</option><template x-for="p in mc.packages" :key="p.id"><option :value="p.id" :selected="m.destinations.package_id === p.id" x-text="p.title"></option></template></select></div>
                </div>
                <p class="text-xs text-muted" x-show="m.destinations.side === 'featured'">Shows the first journey marked "Featured" in Admin &gt; Packages (or the first published one). If there is none, the text panel below shows instead.</p>
            </div>

            {{-- Austria Vacations --}}
            <div x-show="megaTab === 'vacations'" x-cloak class="space-y-5">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div><label class="mb-1 block text-sm font-medium" for="mv-h">Heading</label><input id="mv-h" type="text" x-model="m.vacations.heading" maxlength="40" class="{{ $in }}"></div>
                    <div><label class="mb-1 block text-sm font-medium" for="mv-ml">Link to /austria-vacations</label><input id="mv-ml" type="text" x-model="m.vacations.more_label" maxlength="40" class="{{ $in }}" placeholder="Empty hides the link"></div>
                </div>
                <p class="text-xs text-muted">The cards are your tour types (name, tagline, photo): edit them in Admin &gt; Tour types.</p>
            </div>

            {{-- Travel Style --}}
            <div x-show="megaTab === 'styles'" x-cloak class="space-y-5">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div><label class="mb-1 block text-sm font-medium" for="ms-h">Heading</label><input id="ms-h" type="text" x-model="m.styles.heading" maxlength="40" class="{{ $in }}"></div>
                    <div><label class="mb-1 block text-sm font-medium" for="ms-ml">Link to /travel-styles</label><input id="ms-ml" type="text" x-model="m.styles.more_label" maxlength="40" class="{{ $in }}" placeholder="Empty hides the link"></div>
                </div>
                <div>
                    <p class="mb-2 text-sm font-medium">Styles shown <span class="font-normal text-muted">(untick to hide from the menu)</span></p>
                    <div class="flex flex-wrap gap-2">
                        <template x-for="st in mc.styles" :key="st.key">
                            <label class="inline-flex cursor-pointer items-center gap-1.5 rounded-full border px-3 py-1 text-sm" :class="m.styles.hidden.includes(st.key) ? 'border-dashed border-secondary text-muted line-through' : 'border-line bg-white text-ink'">
                                <input type="checkbox" class="h-3.5 w-3.5 accent-[#0F3B59]" :checked="! m.styles.hidden.includes(st.key)" @change="toggleKey(m.styles.hidden, st.key)"><span x-text="st.name"></span>
                            </label>
                        </template>
                    </div>
                </div>
            </div>

            {{-- About Us --}}
            <div x-show="megaTab === 'about'" x-cloak class="space-y-5">
                <div class="sm:max-w-xs"><label class="mb-1 block text-sm font-medium" for="ma-h">Heading</label><input id="ma-h" type="text" x-model="m.about.heading" maxlength="40" class="{{ $in }}"></div>
                <div>
                    <p class="mb-2 text-sm font-medium">Links <span class="font-normal text-muted">(label, one-line description, link; {brand} is replaced)</span></p>
                    <div class="space-y-2">
                        <template x-for="(l, j) in m.about.links" :key="j">
                            <div class="flex gap-3 rounded-lg border border-line bg-white p-3">
                                <span class="grid size-7 shrink-0 place-items-center rounded-full bg-brand text-xs font-semibold text-white" x-text="j + 1"></span>
                                <div class="grid min-w-0 flex-1 gap-2 sm:grid-cols-[minmax(0,1fr)_minmax(0,1.6fr)]">
                                    <input type="text" x-model="l.label" maxlength="50" placeholder="Label" class="{{ $in }} text-sm" :aria-label="'Link ' + (j + 1) + ' label'">
                                    <input type="text" x-model="l.text" maxlength="80" placeholder="Short description" class="{{ $in }} text-sm" :aria-label="'Link ' + (j + 1) + ' description'">
                                    <select class="{{ $in }} text-sm" @change="pick(l, $event.target.value); $event.target.value = ''" :aria-label="'Link ' + (j + 1) + ': pick a page'"><option value="">Pick a page…</option><template x-for="c in choices" :key="c.url"><option :value="c.url" x-text="c.label"></option></template></select>
                                    <input type="text" x-model="l.url" maxlength="300" placeholder="/page or https://…" class="{{ $in }} text-sm" :aria-label="'Link ' + (j + 1) + ' address'">
                                </div>
                                <div class="flex shrink-0 flex-col gap-1">
                                    <button type="button" class="{{ $sm }}" @click="move(m.about.links, j, -1)" :disabled="j === 0" aria-label="Move up">&uarr;</button>
                                    <button type="button" class="{{ $sm }}" @click="move(m.about.links, j, 1)" :disabled="j === m.about.links.length - 1" aria-label="Move down">&darr;</button>
                                    <button type="button" class="{{ $sm }} border-red-300 text-red-800" @click="remove(m.about.links, j)" aria-label="Remove link">&times;</button>
                                </div>
                            </div>
                        </template>
                    </div>
                    <button type="button" class="mt-2 text-sm font-semibold text-brand underline" @click="addAboutLink()" x-show="m.about.links.length < 8">+ Add link</button>
                    <p class="mt-1 text-xs text-muted">Pages placed in "About Us menu" (Admin &gt; Pages) are added after these automatically.</p>
                </div>
                <div class="grid gap-3 sm:grid-cols-3">
                    <label class="inline-flex items-center gap-2 text-sm"><input type="checkbox" x-model="m.about.show_legal" class="h-4 w-4 accent-[#0F3B59]"> Show Terms / Privacy / Photo credits</label>
                    <label class="inline-flex items-center gap-2 text-sm"><input type="checkbox" x-model="m.about.show_post" class="h-4 w-4 accent-[#0F3B59]"> Show the latest journal article</label>
                    <div x-show="m.about.show_post"><label class="sr-only" for="ma-ph">Journal heading</label><input id="ma-ph" type="text" x-model="m.about.post_heading" maxlength="40" class="{{ $in }} text-sm" placeholder="Heading above the article"></div>
                </div>
            </div>

            {{-- Side panel of the current tab (same fields for every panel) --}}
            @foreach(['destinations', 'vacations', 'styles', 'about'] as $pk)
                <div x-show="megaTab === '{{ $pk }}'" @if($pk !== 'destinations') x-cloak @endif class="mt-6 space-y-3 rounded-lg bg-sand/30 p-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h3 class="text-lg">{{ $pk === 'destinations' ? 'Text panel' : 'Side panel' }}</h3>
                        @if($pk !== 'destinations')<label class="inline-flex items-center gap-2 text-sm"><input type="checkbox" x-model="m.{{ $pk }}.show_side" class="h-4 w-4 accent-[#0F3B59]"> Show the side panel</label>@endif
                    </div>
                    @if($pk === 'destinations')<p class="text-xs text-muted">Shown when the right-hand side is set to "Text panel" (or when there is no journey to feature).</p>@endif
                    <div class="grid gap-3 sm:grid-cols-2" @if($pk !== 'destinations') x-show="m.{{ $pk }}.show_side" @endif>
                        <div><label class="mb-1 block text-sm font-medium">Small label</label><input type="text" x-model="m.{{ $pk }}.promo.kicker" maxlength="40" class="{{ $in }}"></div>
                        <div><label class="mb-1 block text-sm font-medium">Title</label><input type="text" x-model="m.{{ $pk }}.promo.title" maxlength="80" class="{{ $in }}"></div>
                        <div class="sm:col-span-2"><label class="mb-1 block text-sm font-medium">Text</label><textarea x-model="m.{{ $pk }}.promo.text" rows="2" maxlength="240" class="{{ $in }}"></textarea></div>
                        <div><label class="mb-1 block text-sm font-medium">Button label</label><input type="text" x-model="m.{{ $pk }}.promo.button" maxlength="40" class="{{ $in }}" placeholder="Empty hides the button"></div>
                        <div><label class="mb-1 block text-sm font-medium">Button link</label><input type="text" x-model="m.{{ $pk }}.promo.url" maxlength="300" class="{{ $in }}" placeholder="Empty opens the quote form"></div>
                    </div>
                </div>
            @endforeach
        </section>

        {{-- ============ FOOTER ============ --}}
        <section class="{{ $card }} space-y-5">
            <h2 class="text-2xl">Footer</h2>

            <div class="space-y-3 rounded-lg bg-sand/30 p-4">
                <h3 class="text-lg">Call to action above the footer</h3>
                <div><label class="mb-1 block text-sm font-medium" for="f-ct">Heading</label><input id="f-ct" type="text" x-model="f.cta_title" maxlength="120" class="{{ $in }}"></div>
                <div><label class="mb-1 block text-sm font-medium" for="f-cx">Text</label><input id="f-cx" type="text" x-model="f.cta_text" maxlength="240" class="{{ $in }}"></div>
                <div class="sm:max-w-xs"><label class="mb-1 block text-sm font-medium" for="f-cb">Button label (opens the quote form)</label><input id="f-cb" type="text" x-model="f.cta_button" maxlength="40" class="{{ $in }}"></div>
                <p class="text-xs text-muted">Some pages show their own heading here (a package, a tour type, a region); this is the default everywhere else.</p>
            </div>

            <div>
                <h3 class="mb-2 text-lg">Columns</h3>
                <ol class="space-y-2">
                    <template x-for="(col, i) in f.columns" :key="i">
                        <li class="rounded-lg border p-3" :class="col.hidden ? 'border-dashed border-secondary bg-sand/30 opacity-70' : 'border-line bg-white'">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="grid size-7 shrink-0 place-items-center rounded-full bg-brand-dark text-xs font-semibold text-white" x-text="i + 1"></span>
                                <div class="min-w-48 flex-1">
                                    <input type="text" x-model="col.title" maxlength="40" class="{{ $in }}" :placeholder="col.key === 'contact' || col.key === 'brand' ? 'Heading (optional)' : 'Heading'">
                                    <p class="mt-1 text-xs text-muted" x-show="col.key !== 'links'" x-text="'Built-in: ' + footerLabels[col.key] + (col.key === 'destinations' || col.key === 'styles' ? ' (links listed automatically)' : '')"></p>
                                </div>
                                <div class="flex flex-wrap gap-1">
                                    <button type="button" class="{{ $sm }}" @click="move(f.columns, i, -1)" :disabled="i === 0" aria-label="Move left">&uarr;</button>
                                    <button type="button" class="{{ $sm }}" @click="move(f.columns, i, 1)" :disabled="i === f.columns.length - 1" aria-label="Move right">&darr;</button>
                                    <button type="button" class="{{ $sm }}" @click="col.hidden = ! col.hidden" x-text="col.hidden ? 'Show' : 'Hide'"></button>
                                    <button type="button" class="{{ $sm }} border-red-300 text-red-800" x-show="col.key === 'links'" @click="remove(f.columns, i)">Remove</button>
                                </div>
                            </div>
                            <div x-show="col.key === 'brand'" class="mt-3"><label class="mb-1 block text-sm font-medium">Text under the logo</label><textarea x-model="f.brand_text" rows="2" maxlength="400" class="{{ $in }}"></textarea><p class="mt-1 text-xs text-muted">{brand} is replaced with your brand name.</p></div>
                            <div x-show="col.key === 'links'" class="mt-3 space-y-2">
                                <template x-for="(l, j) in col.links" :key="j">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <input type="text" x-model="l.label" maxlength="60" placeholder="Label" class="{{ $in }} max-w-48 text-sm">
                                        <select class="{{ $in }} max-w-44 text-sm" @change="pick(l, $event.target.value); $event.target.value = ''"><option value="">Pick a page…</option><template x-for="c in choices" :key="c.url"><option :value="c.url" x-text="c.label"></option></template></select>
                                        <input type="text" x-model="l.url" maxlength="300" placeholder="/page or https://…" class="{{ $in }} min-w-40 flex-1 text-sm">
                                        <button type="button" class="{{ $sm }}" @click="move(col.links, j, -1)" aria-label="Move up">&uarr;</button>
                                        <button type="button" class="{{ $sm }} border-red-300 text-red-800" @click="remove(col.links, j)" aria-label="Remove link">&times;</button>
                                    </div>
                                </template>
                                <button type="button" class="text-sm font-semibold text-brand underline" @click="addLink(col.links)" x-show="col.links.length < 10">+ Add link</button>
                            </div>
                        </li>
                    </template>
                </ol>
                <button type="button" class="mt-3 rounded-full border-2 border-brand px-4 py-1.5 text-sm font-semibold text-brand disabled:opacity-40" @click="addColumn()" :disabled="f.columns.length >= 8">+ Add a link column</button>
            </div>

            <div>
                <h3 class="mb-2 text-lg">Bottom bar links</h3>
                <div class="space-y-2">
                    <template x-for="(l, j) in f.bottom_links" :key="j">
                        <div class="flex flex-wrap items-center gap-2">
                            <input type="text" x-model="l.label" maxlength="60" placeholder="Label" class="{{ $in }} max-w-48 text-sm">
                            <select class="{{ $in }} max-w-44 text-sm" @change="pick(l, $event.target.value); $event.target.value = ''"><option value="">Pick a page…</option><template x-for="c in choices" :key="c.url"><option :value="c.url" x-text="c.label"></option></template></select>
                            <input type="text" x-model="l.url" maxlength="300" placeholder="/page or https://…" class="{{ $in }} min-w-40 flex-1 text-sm">
                            <button type="button" class="{{ $sm }}" @click="move(f.bottom_links, j, -1)" :disabled="j === 0" aria-label="Move up">&uarr;</button>
                            <button type="button" class="{{ $sm }} border-red-300 text-red-800" @click="remove(f.bottom_links, j)" aria-label="Remove link">&times;</button>
                        </div>
                    </template>
                </div>
                <button type="button" class="mt-2 text-sm font-semibold text-brand underline" @click="addLink(f.bottom_links)" x-show="f.bottom_links.length < 12">+ Add link</button>
                <p class="mt-1 text-xs text-muted">Pages you place in "Footer links" (Admin &gt; Pages) are added after these automatically. Keep Terms and Privacy here: the consent checkbox links to them.</p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2"><label class="mb-1 block text-sm font-medium" for="f-cp">Copyright line</label><input id="f-cp" type="text" x-model="f.copyright" maxlength="160" class="{{ $in }}"><p class="mt-1 text-xs text-muted">{year} and {brand} are filled in automatically.</p></div>
                <div><label class="mb-1 block text-sm font-medium" for="f-cs">Sticky bar text (before the phone number)</label><input id="f-cs" type="text" x-model="f.consult_text" maxlength="80" class="{{ $in }}"></div>
                <div><label class="mb-1 block text-sm font-medium" for="f-cq">Sticky bar button</label><input id="f-cq" type="text" x-model="f.consult_button" maxlength="40" class="{{ $in }}"></div>
            </div>
        </section>
    </div>

    <aside class="space-y-4 xl:sticky xl:top-6 xl:self-start">
        <section class="{{ $card }} space-y-3">
            <p x-show="dirty" class="text-sm text-amber-800">You have unsaved changes.</p>
            <x-button type="submit" variant="secondary" class="w-full">Save menus</x-button>
            <button type="submit" form="menus-reset" class="w-full rounded border border-red-300 px-3 py-2 text-sm text-red-800">Reset to the original menus</button>
        </section>
        <section class="{{ $card }} text-sm text-muted space-y-2">
            <p><b class="text-ink">Phone, email and address</b> in the footer come from Admin &gt; Trust &amp; tracking. Social links come from Admin &gt; Settings.</p>
            <p><b class="text-ink">Links</b> can be a page on this site (start with /), a full https:// address, mailto: or tel:.</p>
        </section>
    </aside>
</form>
<form id="menus-reset" method="POST" action="{{ route('admin.menus.reset') }}" onsubmit="return confirm('Reset the header menu, the mega menus and the footer to the original?')">@csrf</form>
@endsection
