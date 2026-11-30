{{-- Admin > Media: grid or list view (remembered per browser in localStorage "adm-media-view"), search + sort, checkboxes with a
     bulk action bar (download as ZIP, delete), "In use" badges (pages whose blocks use the image), inline alt text, copy URL.
     Server side: Admin\MediaController (index, store, update, destroy, bulk). --}}
@extends('admin.layout')
@section('title', 'Media')
@section('heading', 'Media library')

@section('actions')
<x-button type="button" variant="secondary" x-data x-on:click="$dispatch('media-upload')">Upload image</x-button>
@endsection

@php
    $kb = fn (?int $b) => $b === null ? '–' : ($b >= 1048576 ? number_format($b / 1048576, 1).' MB' : max(1, round($b / 1024)).' KB');
    $pageIds = $items->pluck('id')->all();
    $inUse = collect($pageIds)->filter(fn ($id) => isset($usage[$id]))->values()->all();
@endphp

@section('content')
<div x-data="mediaLib(@js(['ids' => $pageIds, 'inUse' => $inUse]))" x-on:media-upload.window="upload = true; $nextTick(() => $refs.file?.focus())" class="space-y-5">

    {{-- Upload panel (opens from the header button, or by itself when the library is empty / an upload failed) --}}
    <form x-show="upload" x-cloak method="POST" action="{{ route('admin.media.store') }}" enctype="multipart/form-data"
          class="rounded-xl border border-line bg-white p-5 shadow-sm" x-data="{ name: '' }">
        @csrf
        <div class="flex items-start justify-between gap-4">
            <h2 class="font-display text-xl text-brand">Upload an image</h2>
            <button type="button" class="text-sm text-muted underline" x-on:click="upload = false">Close</button>
        </div>
        <div class="mt-4 grid gap-4 md:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_auto] md:items-end">
            <label class="flex cursor-pointer flex-col items-center justify-center gap-1 rounded-lg border border-dashed border-secondary bg-ivory px-4 py-5 text-center text-sm hover:border-brand">
                <svg viewBox="0 0 24 24" class="h-6 w-6 text-secondary" fill="none" stroke="currentColor" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 16V4M7 9l5-5 5 5M4 16v3a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-3"/></svg>
                <span x-text="name || 'Choose a JPG, PNG or WebP'" class="max-w-full truncate font-medium text-brand"></span>
                <span class="text-xs text-muted">Max 8 MB. Saved as WebP in 480, 960 and 1600 px.</span>
                <input x-ref="file" type="file" name="image" accept="image/jpeg,image/png,image/webp" required class="sr-only" x-on:change="name = $event.target.files[0]?.name || ''">
            </label>
            <label class="block text-sm">
                <span class="mb-1 block font-medium text-brand">Alt text <span class="text-muted">(required)</span></span>
                <input name="alt" required maxlength="190" value="{{ old('alt') }}" placeholder="What the photo shows, e.g. Hallstatt in winter" class="w-full rounded-lg border border-line px-3 py-2">
            </label>
            <x-button type="submit" variant="secondary">Upload</x-button>
        </div>
    </form>

    {{-- Toolbar: search, sort, count, view switch --}}
    <form method="GET" action="{{ route('admin.media.index') }}" class="flex flex-wrap items-center gap-3">
        <label class="relative min-w-56 flex-1 sm:max-w-sm">
            <span class="sr-only">Search alt text</span>
            <svg viewBox="0 0 24 24" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-secondary" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="6.5"/><path d="m16 16 4 4"/></svg>
            <input type="search" name="q" value="{{ $q }}" placeholder="Search by alt text" class="w-full rounded-lg border border-line bg-white py-2 pl-9 pr-3 text-sm">
        </label>
        <label class="text-sm"><span class="sr-only">Sort</span>
            <select name="sort" onchange="this.form.submit()" class="rounded-lg border border-line bg-white px-3 py-2 text-sm">
                <option value="new" @selected($sort === 'new')>Newest first</option>
                <option value="old" @selected($sort === 'old')>Oldest first</option>
                <option value="alt" @selected($sort === 'alt')>Alt text A–Z</option>
            </select>
        </label>
        <button class="rounded-lg border border-line bg-white px-3 py-2 text-sm text-brand hover:border-brand">Search</button>
        @if($q !== '')<a href="{{ route('admin.media.index', ['sort' => $sort]) }}" class="text-sm text-muted underline">Clear search</a>@endif
        <p class="text-sm text-muted sm:ml-auto">{{ $items->total() }} {{ $items->total() === 1 ? 'image' : 'images' }}@if($q !== '') of {{ $total }}@endif</p>
        <div class="inline-flex rounded-lg border border-line bg-white p-0.5" role="group" aria-label="Display mode">
            <button type="button" x-on:click="setView('grid')" :aria-pressed="view === 'grid'" :class="view === 'grid' ? 'bg-brand text-white' : 'text-brand hover:bg-brand-soft'" class="inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 text-sm">
                <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.25" aria-hidden="true"><rect x="4" y="4" width="6.5" height="6.5" rx="1"/><rect x="13.5" y="4" width="6.5" height="6.5" rx="1"/><rect x="4" y="13.5" width="6.5" height="6.5" rx="1"/><rect x="13.5" y="13.5" width="6.5" height="6.5" rx="1"/></svg>Grid
            </button>
            <button type="button" x-on:click="setView('list')" :aria-pressed="view === 'list'" :class="view === 'list' ? 'bg-brand text-white' : 'text-brand hover:bg-brand-soft'" class="inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 text-sm">
                <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.25" stroke-linecap="round" aria-hidden="true"><path d="M9 6h11M9 12h11M9 18h11"/><circle cx="5" cy="6" r=".8"/><circle cx="5" cy="12" r=".8"/><circle cx="5" cy="18" r=".8"/></svg>List
            </button>
        </div>
    </form>

    @if($items->isEmpty())
        <div class="rounded-xl border border-line bg-white p-10 text-center">
            <p class="text-muted">{{ $q !== '' ? 'No images match "'.$q.'".' : 'No images yet.' }}</p>
            @if($q === '')<button type="button" class="mt-3 text-sm font-medium text-brand underline" x-on:click="upload = true">Upload the first image</button>@endif
        </div>
    @else

    {{-- Bulk bar: select all on this page, count, action + apply. Sticks to the top while scrolling. --}}
    <form method="POST" action="{{ route('admin.media.bulk') }}" x-ref="bulk" x-on:submit="return confirmBulk($event)"
          class="sticky top-[4.5rem] z-20 flex flex-wrap items-center gap-3 rounded-xl border px-4 py-3 text-sm transition md:top-3"
          :class="selected.length ? 'border-brand bg-brand text-white shadow-card' : 'border-line bg-white'">
        @csrf
        <label class="inline-flex items-center gap-2 font-medium">
            <input type="checkbox" class="h-4 w-4 accent-[#DBA12C]" :checked="allChecked" x-effect="$el.indeterminate = someChecked" x-on:change="toggleAll($event.target.checked)">
            <span x-text="selected.length ? selected.length + ' selected' : 'Select all on this page'"></span>
        </label>
        <template x-for="id in selected" :key="id"><input type="hidden" name="ids[]" :value="id"></template>
        <div class="ml-auto flex flex-wrap items-center gap-2" x-show="selected.length" x-cloak>
            <button type="button" class="underline opacity-90 hover:opacity-100" x-on:click="selected = []">Clear</button>
            <label><span class="sr-only">Bulk action</span>
                <select name="action" x-model="action" class="rounded-lg border border-white/30 bg-brand-dark px-3 py-1.5 text-white">
                    <option value="">Bulk actions…</option>
                    <option value="download">Download as ZIP</option>
                    <option value="delete">Delete permanently</option>
                </select>
            </label>
            <button type="submit" :disabled="! action" class="rounded-lg bg-cta px-4 py-1.5 font-semibold text-brand hover:bg-cta-dark disabled:opacity-50">Apply</button>
        </div>
        <span class="ml-auto text-xs text-muted" x-show="! selected.length">Tick images to download or delete several at once.</span>
    </form>

    {{-- GRID --}}
    <ul x-show="view === 'grid'" class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5">
        @foreach($items as $m)
            @php $used = $usage[$m->id] ?? []; @endphp
            <li class="group relative flex flex-col overflow-hidden rounded-xl border bg-white transition"
                :class="isSel({{ $m->id }}) ? 'border-brand ring-2 ring-accent' : 'border-line hover:shadow-card'" x-data="{ edit: false, copied: false }">
                <button type="button" class="relative block aspect-[4/3] overflow-hidden bg-brand-soft" x-on:click="toggle({{ $m->id }})" :aria-pressed="isSel({{ $m->id }})" aria-label="Select {{ $m->alt }}">
                    <img src="{{ $m->thumb }}" alt="" loading="lazy" class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
                </button>
                <label class="absolute left-2.5 top-2.5 inline-flex rounded-md bg-white/95 p-1.5 shadow transition"
                       :class="isSel({{ $m->id }}) || selected.length ? 'opacity-100' : 'opacity-0 group-hover:opacity-100 focus-within:opacity-100'">
                    <input type="checkbox" class="h-4 w-4 accent-[#0F3B59]" :checked="isSel({{ $m->id }})" x-on:change="toggle({{ $m->id }})" aria-label="Select {{ $m->alt }}">
                </label>
                @if($used)<span class="absolute right-2.5 top-2.5 rounded-full bg-brand px-2 py-0.5 text-[11px] font-semibold tracking-wide text-white" title="Used on: {{ collect($used)->pluck(0)->implode(', ') }}">In use</span>@endif
                <div class="flex flex-1 flex-col p-3">
                    <p x-show="! edit" class="line-clamp-2 text-sm text-ink" title="{{ $m->alt }}">{{ $m->alt }}</p>
                    <form x-show="edit" x-cloak method="POST" action="{{ route('admin.media.update', $m) }}" class="flex gap-1.5">
                        @csrf @method('PATCH')
                        <input name="alt" value="{{ $m->alt }}" required maxlength="190" aria-label="Alt text" class="min-w-0 flex-1 rounded-md border border-line px-2 py-1 text-sm" x-ref="alt">
                        <button class="rounded-md bg-brand px-2 text-xs font-semibold text-white">Save</button>
                    </form>
                    <p class="mt-1 text-xs text-secondary">{{ $m->width }}×{{ $m->height }} · {{ $kb($m->bytes) }}</p>
                    <div class="mt-auto flex items-center gap-3 border-t border-line pt-2 text-xs">
                        <button type="button" class="text-brand hover:underline" x-on:click="edit = ! edit; $nextTick(() => $refs.alt?.focus())" x-text="edit ? 'Cancel' : 'Edit alt'"></button>
                        <button type="button" class="text-brand hover:underline" x-on:click="navigator.clipboard.writeText(@js($m->url)); copied = true; setTimeout(() => copied = false, 1500)" x-text="copied ? 'Copied' : 'Copy URL'"></button>
                        <a href="{{ $m->url }}" target="_blank" rel="noopener" class="text-brand hover:underline">Open</a>
                    </div>
                </div>
            </li>
        @endforeach
    </ul>

    {{-- LIST --}}
    <div x-show="view === 'list'" x-cloak class="min-w-0 overflow-x-auto rounded-xl border border-line bg-white">
        <table class="w-full text-sm">
            <thead class="bg-sand text-left"><tr>
                <th class="w-10 p-3"><span class="sr-only">Select</span></th>
                <th class="p-3">Image</th>
                <th class="p-3">Alt text</th>
                <th class="hidden p-3 md:table-cell">Size</th>
                <th class="hidden p-3 lg:table-cell">Used on</th>
                <th class="hidden p-3 lg:table-cell">Uploaded</th>
                <th class="p-3 text-right">Actions</th>
            </tr></thead>
            <tbody>
            @foreach($items as $m)
                @php $used = $usage[$m->id] ?? []; @endphp
                <tr class="border-t border-line align-middle" :class="isSel({{ $m->id }}) ? 'bg-brand-soft' : ''" x-data="{ edit: false, copied: false }">
                    <td class="p-3"><input type="checkbox" class="h-4 w-4 accent-[#0F3B59]" :checked="isSel({{ $m->id }})" x-on:change="toggle({{ $m->id }})" aria-label="Select {{ $m->alt }}"></td>
                    <td class="p-3"><button type="button" x-on:click="toggle({{ $m->id }})" class="block" aria-label="Select {{ $m->alt }}"><img src="{{ $m->thumb }}" alt="" loading="lazy" class="h-12 w-[72px] rounded object-cover"></button></td>
                    <td class="max-w-md p-3">
                        <span x-show="! edit" class="line-clamp-2">{{ $m->alt }}</span>
                        <form x-show="edit" x-cloak method="POST" action="{{ route('admin.media.update', $m) }}" class="flex gap-1.5">
                            @csrf @method('PATCH')
                            <input name="alt" value="{{ $m->alt }}" required maxlength="190" aria-label="Alt text" class="min-w-0 flex-1 rounded-md border border-line px-2 py-1" x-ref="alt">
                            <button class="rounded-md bg-brand px-3 text-xs font-semibold text-white">Save</button>
                        </form>
                    </td>
                    <td class="hidden whitespace-nowrap p-3 text-muted md:table-cell">{{ $m->width }}×{{ $m->height }}<br><span class="text-xs">{{ $kb($m->bytes) }}</span></td>
                    <td class="hidden p-3 lg:table-cell">
                        @forelse($used as [$title, $url])<a href="{{ $url }}" class="mr-2 inline-block text-brand underline">{{ $title }}</a>@empty<span class="text-secondary">Not used</span>@endforelse
                    </td>
                    <td class="hidden whitespace-nowrap p-3 text-muted lg:table-cell">{{ $m->created_at?->format('M j, Y') }}</td>
                    <td class="whitespace-nowrap p-3 text-right text-xs">
                        <button type="button" class="text-brand hover:underline" x-on:click="edit = ! edit; $nextTick(() => $refs.alt?.focus())" x-text="edit ? 'Cancel' : 'Edit alt'"></button>
                        <span class="mx-1 text-line">|</span>
                        <button type="button" class="text-brand hover:underline" x-on:click="navigator.clipboard.writeText(@js($m->url)); copied = true; setTimeout(() => copied = false, 1500)" x-text="copied ? 'Copied' : 'Copy URL'"></button>
                        <span class="mx-1 text-line">|</span>
                        <a href="{{ $m->url }}" target="_blank" rel="noopener" class="text-brand hover:underline">Open</a>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>

    <div>{{ $items->links() }}</div>
    @endif
</div>

<script>
    function mediaLib({ ids, inUse }) {
        let saved = 'grid';
        try { saved = localStorage.getItem('adm-media-view') || 'grid'; } catch (e) {}
        return {
            view: saved === 'list' ? 'list' : 'grid',
            upload: {{ ($items->isEmpty() && $q === '') || $errors->has('image') || $errors->has('alt') ? 'true' : 'false' }},
            selected: [],
            action: '',
            setView(v) { this.view = v; try { localStorage.setItem('adm-media-view', v); } catch (e) {} },
            isSel(id) { return this.selected.includes(id); },
            toggle(id) { this.selected = this.isSel(id) ? this.selected.filter((x) => x !== id) : [...this.selected, id]; },
            get allChecked() { return ids.length > 0 && ids.every((id) => this.selected.includes(id)); },
            get someChecked() { return this.selected.length > 0 && ! this.allChecked; },
            toggleAll(on) { this.selected = on ? [...ids] : []; },
            confirmBulk() {
                if (! this.selected.length || ! this.action) return false;
                if (this.action !== 'delete') return true;
                const n = this.selected.length;
                const used = this.selected.filter((id) => inUse.includes(id)).length;
                let msg = `Delete ${n} ${n === 1 ? 'image' : 'images'} permanently? This cannot be undone.`;
                if (used) msg += `\n\n${used} of them ${used === 1 ? 'is' : 'are'} used on a page: ${used === 1 ? 'that photo' : 'those photos'} will disappear from the site.`;
                return confirm(msg);
            },
        };
    }
</script>
@endsection
