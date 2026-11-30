<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Media;
use App\Models\Page;
use App\Services\ImageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

/**
 * Admin > Media: grid / list views (remembered per browser), search, sort, inline alt text, copy URL,
 * "In use" badges (pages whose blocks reference media:ID) and bulk actions (download as ZIP, delete).
 */
class MediaController extends Controller
{
    public const PER_PAGE = 48;

    public function index(Request $request)
    {
        $q = mb_substr(trim((string) $request->query('q', '')), 0, 80);
        $sort = in_array($request->query('sort'), ['new', 'old', 'alt'], true) ? $request->query('sort') : 'new';
        $items = Media::query()
            ->when($q !== '', fn ($w) => $w->where('alt', 'like', '%'.addcslashes($q, '%_\\').'%'))
            ->when($sort === 'new', fn ($w) => $w->latest('id'))
            ->when($sort === 'old', fn ($w) => $w->oldest('id'))
            ->when($sort === 'alt', fn ($w) => $w->orderBy('alt'))
            ->paginate(self::PER_PAGE)->withQueryString();

        $disk = Storage::disk('public');
        $items->getCollection()->transform(function (Media $m) use ($disk) {
            $m->thumb = asset('storage/'.(collect((array) $m->variants)->sortKeys()->first() ?? $m->path));
            $m->url = asset('storage/'.$m->path);
            $m->bytes = $disk->exists($m->path) ? $disk->size($m->path) : null;

            return $m;
        });

        return view('admin.media', ['items' => $items, 'usage' => self::usage(), 'q' => $q, 'sort' => $sort, 'total' => Media::count()]);
    }

    public function store(Request $request, ImageService $images)
    {
        $request->validate(['image' => ['required', 'image', 'max:8192'], 'alt' => ['required', 'string', 'max:190']], ['alt.required' => 'Alt text is required.']);
        try {
            $media = $images->storeMedia($request->file('image'), $request->alt);
        } catch (InvalidArgumentException $e) {
            return $request->wantsJson() ? response()->json(['message' => $e->getMessage()], 422) : back()->withErrors(['image' => $e->getMessage()]);
        }

        // The page builder's photo picker uploads in the background and selects the new photo straight away.
        if ($request->wantsJson()) {
            return response()->json([
                'ref' => 'media:'.$media->id, 'label' => $media->alt, 'alt' => $media->alt,
                'thumb' => asset('storage/'.(collect((array) $media->variants)->sortKeys()->first() ?? $media->path)),
            ]);
        }

        return back()->with('status', 'Uploaded and converted to WebP.');
    }

    /** Inline alt text edit. */
    public function update(Request $request, Media $media)
    {
        $data = $request->validate(['alt' => ['required', 'string', 'max:190']], ['alt.required' => 'Alt text is required.']);
        $media->update($data);

        return back()->with('status', 'Alt text saved.');
    }

    public function destroy(Media $media, ImageService $images)
    {
        $this->remove($media, $images);

        return back()->with('status', 'Deleted.');
    }

    /** Bulk actions on the selected images: download (ZIP of the full-size WebP files) or delete. */
    public function bulk(Request $request, ImageService $images)
    {
        $data = $request->validate([
            'action' => ['required', 'in:download,delete'],
            'ids' => ['required', 'array', 'max:500'],
            'ids.*' => ['integer'],
        ], ['ids.required' => 'Select at least one image first.']);
        $media = Media::whereIn('id', $data['ids'])->get();
        if ($media->isEmpty()) {
            return back()->withErrors(['ids' => 'Those images no longer exist.']);
        }

        if ($data['action'] === 'delete') {
            $media->each(fn ($m) => $this->remove($m, $images));
            $n = $media->count();

            return back()->with('status', $n.' '.($n === 1 ? 'image' : 'images').' deleted.');
        }

        if (! class_exists(\ZipArchive::class)) {
            return back()->withErrors(['ids' => 'ZIP downloads are not available on this server.']);
        }
        $tmp = tempnam(sys_get_temp_dir(), 'media');
        $zip = new \ZipArchive();
        $zip->open($tmp, \ZipArchive::OVERWRITE);
        $disk = Storage::disk('public');
        $used = [];
        foreach ($media as $m) {
            if (! $disk->exists($m->path)) {
                continue;
            }
            // A readable file name from the alt text, unique inside the ZIP.
            $name = \Illuminate\Support\Str::slug(\Illuminate\Support\Str::limit($m->alt, 60, '')) ?: 'image';
            $name = isset($used[$name]) ? $name.'-'.$m->id : $name;
            $used[$name] = true;
            $zip->addFromString($name.'.webp', $disk->get($m->path));
        }
        $zip->close();

        return response()->download($tmp, 'media-'.now()->format('Y-m-d').'.zip', ['Content-Type' => 'application/zip'])->deleteFileAfterSend();
    }

    /** media id => [[page title, admin edit URL], ...] for every page whose blocks reference "media:ID". */
    public static function usage(): array
    {
        $out = [];
        foreach (Page::whereNotNull('blocks')->get(['id', 'title', 'blocks']) as $page) {
            preg_match_all('/media:(\d+)/', json_encode($page->blocks), $m);
            foreach (array_unique($m[1]) as $id) {
                $out[(int) $id][] = [$page->title, route('admin.pages.edit', $page)];
            }
        }

        return $out;
    }

    private function remove(Media $media, ImageService $images): void
    {
        foreach (array_unique(array_merge([$media->path], array_values((array) $media->variants))) as $path) {
            $images->delete($path);
        }
        $media->delete();
    }
}
