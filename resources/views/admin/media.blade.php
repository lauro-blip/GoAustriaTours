{{-- Admin > Media: grid or list view (remembered per browser in localStorage "adm-media-view"), search + sort, checkboxes with a
     bulk action bar (download as ZIP, delete), "In use" badges (pages whose blocks use the image), inline alt text, copy URL.
     Server side: Admin\MediaController (index, store, update, destroy, bulk). --}}
@extends('admin.layout')
@section('title', 'Media')
@section('heading', 'Media library')

@section('actions')
<x-button type="button" variant="secondary" x-data x-on:click="$dispatch('media-upload')">Upload images</x-button>
@endsection

@php
    $kb = fn (?int $b) => $b === null ? '–' : ($b >= 1048576 ? number_format($b / 1048576, 1).' MB' : max(1, round($b / 1024)).' KB');
    $pageIds = $items->pluck('id')->all();
    $inUse = collect($pageIds)->filter(fn ($id) => isset($usage[$id]))->values()->all();
@endphp

@section('content')
<div x-data="mediaLib(@js(['ids' => $pageIds, 'inUse' => $inUse]))" x-on:media-upload.window="upload = true; $nextTick(() => $refs.file?.focus())" class="space-y-5">

    {{-- Upload panel (opens from the header button, or by itself when the library is empty / an upload failed).
         Several files at once (choose or drag in); each gets a preview and its own alt text (pre-filled from the file name, required),
         then they upload one by one to the same endpoint as before (JSON), so every file gets the normal server checks. --}}
    <form x-show="upload" x-cloak method="POST" action="{{ route('admin.media.store') }}" enctype="multipart/form-data"
          class="rounded-xl border border-line bg-white p-5 shadow-sm" x-data="mediaUploader()" x-on:submit.prevent="start()">
        @csrf
        <div class="flex items-start justify-between gap-4">
            <div>
                <h2 class="font-display text-xl text-brand">Upload images</h2>
                <p class="mt-0.5 text-xs text-muted">Choose or drop up to 30 JPG, PNG or WebP files (max 8 MB each). Saved as WebP in 480, 960 and 1600 px.</p>
            </div>
            <button type="button" class="text-sm text-muted underline" x-on:click="upload = false" :disabled="busy">Close</button>
        </div>

        <label class="mt-4 flex cursor-pointer flex-col items-center justify-center gap-1 rounded-lg border border-dashed px-4 py-6 text-center text-sm transition"
               :class="over ? 'border-brand bg-brand-soft' : 'border-secondary bg-ivory hover:border-brand'"
               x-on:dragover.prevent="over = true" x-on:dragleave.prevent="over = false" x-on:drop.prevent="over = false; add($event.dataTransfer.files)">
            <svg viewBox="0 0 24 24" class="h-7 w-7 text-secondary" fill="none" stroke="currentColor" stroke-width="1.25" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 16V4M7 9l5-5 5 5M4 16v3a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-3"/></svg>
            <span class="font-medium text-brand">Drop images here or <span class="underline">choose files</span></span>
            <span class="text-xs text-muted">You can select several at once</span>
            <input x-ref="file" type="file" name="image" accept="image/jpeg,image/png,image/webp" multiple class="sr-only" x-on:change="add($event.target.files); $event.target.value = ''">
        </label>

        <ul class="mt-4 divide-y divide-line rounded-lg border border-line" x-show="queue.length" x-cloak>
            <template x-for="(f, i) in queue" :key="f.id">
                <li class="flex items-center gap-3 p-3" :class="f.status === 'error' ? 'bg-red-50' : (f.status === 'done' ? 'bg-green-50' : '')">
                    <img x-show="f.preview" :src="f.preview" alt="" class="h-14 w-20 flex-none rounded object-cover bg-brand-soft">
                    <span x-show="! f.preview" class="flex h-14 w-20 flex-none items-center justify-center rounded bg-sand text-xs font-semibold uppercase text-muted" x-text="(f.file.name.split('.').pop() || 'file').slice(0, 5)"></span>
                    <div class="min-w-0 flex-1">
                        <label class="block text-xs text-muted"><span class="truncate" x-text="f.file.name + ' · ' + size(f.file.size)"></span>
                            <input x-show="f.preview" x-model="f.alt" :disabled="f.status === 'uploading' || f.status === 'done'" required maxlength="190" placeholder="Alt text: what the photo shows" aria-label="Alt text"
                                   class="mt-1 w-full rounded-md border px-2 py-1.5 text-sm text-ink" :class="f.status === 'error' && ! f.alt.trim() ? 'border-red-400' : 'border-line'">
                        </label>
                        <p class="mt-1 text-xs" x-show="f.msg" :class="f.status === 'error' ? 'text-red-800' : 'text-green-800'" x-text="f.msg"></p>
                    </div>
                    <span class="w-20 flex-none text-right text-xs font-semibold"
                          :class="{ 'text-secondary': f.status === 'ready', 'text-brand': f.status === 'uploading', 'text-green-800': f.status === 'done', 'text-red-800': f.status === 'error' }"
                          x-text="{ ready: 'Ready', uploading: 'Uploading…', done: 'Uploaded', error: 'Failed' }[f.status]"></span>
                    <button type="button" class="flex-none rounded p-1 text-muted hover:bg-sand hover:text-ink disabled:opacity-30" x-on:click="remove(i)" :disabled="f.status === 'uploading'" aria-label="Remove from the list">
                        <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
                    </button>
                </li>
            </template>
        </ul>

        <div class="mt-4 flex flex-wrap items-center gap-3" x-show="queue.length" x-cloak>
            <x-button type="submit" variant="secondary" x-bind:disabled="busy || ! pending()" class="disabled:opacity-50">
                <span x-text="busy ? 'Uploading ' + step + ' of ' + total + '…' : 'Upload ' + pending() + ' ' + (pending() === 1 ? 'image' : 'images')"></span>
            </x-button>
            <button type="button" class="text-sm text-muted underline" x-on:click="clear()" x-show="! busy">Clear list</button>
            <p class="text-sm text-muted" x-show="note" x-text="note"></p>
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
    // Multi-file upload queue: previews, alt text per file (pre-filled from the file name), sequential JSON uploads to media.store.
    function mediaUploader() {
        const MAX_FILES = 30, MAX_BYTES = 8 * 1024 * 1024, TYPES = ['image/jpeg', 'image/png', 'image/webp'];
        const altFrom = (name) => {
            const t = name.replace(/\.[^.]+$/, '').replace(/[-_]+/g, ' ').replace(/\s+/g, ' ').trim();
            return /^(img|dsc|image|photo|screenshot|pxl)?\s?\d[\d\s]*$/i.test(t) ? '' : t.charAt(0).toUpperCase() + t.slice(1);
        };
        let seq = 0;
        return {
            queue: [], over: false, busy: false, note: '', total: 0, step: 0,
            size(b) { return b >= 1048576 ? (b / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round(b / 1024)) + ' KB'; },
            pending() { return this.queue.filter((f) => f.preview && (f.status === 'ready' || f.status === 'error')).length; },
            add(files) {
                this.note = '';
                for (const file of Array.from(files || [])) {
                    if (this.queue.length >= MAX_FILES) { this.note = `Up to ${MAX_FILES} files at a time.`; break; }
                    const f = { id: ++seq, file, alt: altFrom(file.name), preview: '', status: 'ready', msg: '' };
                    if (! TYPES.includes(file.type)) { f.status = 'error'; f.msg = 'Only JPG, PNG or WebP images.'; }
                    else if (file.size > MAX_BYTES) { f.status = 'error'; f.msg = 'Larger than 8 MB.'; }
                    else { f.preview = URL.createObjectURL(file); }
                    this.queue.push(f);
                }
            },
            remove(i) { const [f] = this.queue.splice(i, 1); if (f?.preview) URL.revokeObjectURL(f.preview); },
            clear() { this.queue.forEach((f) => f.preview && URL.revokeObjectURL(f.preview)); this.queue = []; this.note = ''; },
            async start() {
                const todo = this.queue.filter((f) => (f.status === 'ready' || f.status === 'error') && f.preview);
                const missing = todo.filter((f) => ! f.alt.trim());
                if (missing.length) {
                    missing.forEach((f) => { f.status = 'error'; f.msg = 'Alt text is required.'; });
                    this.note = 'Add alt text to every image first.';
                    return;
                }
                this.busy = true; this.note = ''; this.total = todo.length;
                this.step = 0;
                let ok = 0;
                for (const f of todo) {
                    this.step++; f.status = 'uploading'; f.msg = '';
                    const body = new FormData();
                    body.append('_token', @js(csrf_token()));
                    body.append('image', f.file);
                    body.append('alt', f.alt.trim());
                    try {
                        const res = await fetch(@js(route('admin.media.store')), { method: 'POST', body, headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
                        const data = await res.json().catch(() => ({}));
                        if (res.ok) { f.status = 'done'; f.msg = ''; ok++; }
                        else { f.status = 'error'; f.msg = data.errors ? Object.values(data.errors).flat()[0] : (data.message || `Upload failed (${res.status}).`); }
                    } catch (e) { f.status = 'error'; f.msg = 'Network error. Check the connection and try again.'; }
                }
                this.busy = false;
                const failed = todo.length - ok;
                if (ok && ! failed) { this.note = `${ok} ${ok === 1 ? 'image' : 'images'} uploaded. Refreshing…`; setTimeout(() => location.assign(@js(route('admin.media.index'))), 700); }
                else if (ok) { this.note = `${ok} uploaded, ${failed} failed. Fix the ones in red and upload again, or reload to see the new images.`; }
                else { this.note = 'Nothing was uploaded. See the messages above.'; }
            },
        };
    }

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
