<?php

namespace App\Support;

use App\Models\Package;
use App\Models\Setting;
use Illuminate\Support\Str;

/**
 * Admin > Menus > Mega menus: the wording and content choices of the four dropdown panels (layouts/nav/{destinations,vacations,styles,about}).
 * Saved as JSON in the setting "menu_mega"; anything missing falls back to the defaults below (the original panels), so an empty
 * setting shows the site exactly as before. Lists of journeys, places, tour types and styles still come from the data; this only
 * decides headings, which items show, and the side panels. Side panel button link: empty = opens the quote form.
 */
class MegaMenus
{
    public const PANELS = ['destinations' => 'Destinations', 'vacations' => 'Austria Vacations', 'styles' => 'Travel Style', 'about' => 'About Us'];

    /** Right-hand side of the Destinations panel. */
    public const DEST_SIDE = ['featured' => 'Featured journey (automatic)', 'package' => 'A journey I choose', 'promo' => 'Text panel', 'none' => 'Nothing'];

    public static function defaults(): array
    {
        return [
            'destinations' => [
                'heading_top' => 'Top destinations', 'heading_all' => 'All destinations', 'more_label' => 'Map of all destinations',
                'top' => [],                 // place keys for the 4 photo cards; empty = most-visited places with a photo
                'hidden' => [],              // place keys left out of the "All destinations" list
                'side' => 'featured', 'package_id' => null,
                'promo' => self::promo('Personal planning', 'Not sure where to start?', 'Answer a few quick questions and a travel specialist will plan your route.', 'Plan my journey'),
            ],
            'vacations' => [
                'heading' => 'Choose how you travel', 'more_label' => 'Compare the ways to travel', 'show_side' => true,
                'promo' => self::promo('Personal planning', 'Not sure which way to travel?', 'A specialist will suggest the best fit, free and with no obligation.', 'Plan my journey'),
            ],
            'styles' => [
                'heading' => 'Travel by what you love', 'more_label' => 'Explore all travel styles', 'hidden' => [], 'show_side' => true,
                'promo' => self::promo('Personal planning', 'Not sure which style suits you?', 'Mix as many as you like. Tell us what you enjoy and a specialist will shape one journey around it.', 'Help me choose'),
            ],
            'about' => [
                'heading' => 'About us',
                'links' => [
                    ['label' => 'About {brand}', 'text' => 'Who we are and how we plan your trip', 'url' => '/about'],
                    ['label' => 'Journal', 'text' => 'Travel ideas and guides to Austria', 'url' => '/journal'],
                    ['label' => 'Guest stories', 'text' => 'What our travellers say', 'url' => '/testimonials'],
                ],
                'show_legal' => true, 'show_post' => true, 'post_heading' => 'From the journal', 'show_side' => true,
                'promo' => self::promo('Get in touch', 'Talk to a travel specialist', 'Tell us about the trip you have in mind and we will reply with a free quote.', 'Request a quote'),
            ],
        ];
    }

    private static function promo(string $kicker, string $title, string $text, string $button): array
    {
        return ['kicker' => $kicker, 'title' => $title, 'text' => $text, 'button' => $button, 'url' => ''];
    }

    /** The saved panels, cleaned and merged over the defaults. */
    public static function get(): array
    {
        $v = Setting::get('menu_mega');
        $d = is_string($v) ? json_decode($v, true) : null;

        return self::clean(is_array($d) ? $d : []);
    }

    private static function text(mixed $v, int $max): string
    {
        return Str::limit(trim(strip_tags((string) $v)), $max, '');
    }

    /** Whitelists every field; unknown keys are dropped, texts trimmed, links cleaned, keys checked against real places / styles / journeys. */
    public static function clean(array $in): array
    {
        $def = self::defaults();
        $txt = fn (array $src, array $d, string $k, int $max) => self::text(array_key_exists($k, $src) ? $src[$k] : $d[$k], $max);
        $bool = fn (array $src, array $d, string $k) => (bool) (array_key_exists($k, $src) ? $src[$k] : $d[$k]);
        $promo = function (array $src, array $d) use ($txt) {
            $p = (array) ($src['promo'] ?? []);

            return [
                'kicker' => $txt($p, $d['promo'], 'kicker', 40), 'title' => $txt($p, $d['promo'], 'title', 80),
                'text' => $txt($p, $d['promo'], 'text', 240), 'button' => $txt($p, $d['promo'], 'button', 40),
                'url' => Blocks::cleanLink((string) ($p['url'] ?? '')),
            ];
        };
        $keys = fn ($list, array $allowed, int $max) => array_values(array_slice(array_unique(array_filter((array) $list, fn ($k) => is_string($k) && in_array($k, $allowed, true))), 0, $max));
        $places = array_keys(Places::ALL);
        $styles = array_keys(config('goaustria.travel_styles', []));

        $d = (array) ($in['destinations'] ?? []);
        $side = in_array($d['side'] ?? null, array_keys(self::DEST_SIDE), true) ? $d['side'] : $def['destinations']['side'];
        $pkg = isset($d['package_id']) && is_numeric($d['package_id']) ? (int) $d['package_id'] : null;
        $out['destinations'] = [
            'heading_top' => $txt($d, $def['destinations'], 'heading_top', 40),
            'heading_all' => $txt($d, $def['destinations'], 'heading_all', 40),
            'more_label' => $txt($d, $def['destinations'], 'more_label', 40),
            'top' => $keys($d['top'] ?? [], $places, 4),
            'hidden' => $keys($d['hidden'] ?? [], $places, count($places)),
            'side' => $side, 'package_id' => $pkg,
            'promo' => $promo($d, $def['destinations']),
        ];

        $v = (array) ($in['vacations'] ?? []);
        $out['vacations'] = [
            'heading' => $txt($v, $def['vacations'], 'heading', 40), 'more_label' => $txt($v, $def['vacations'], 'more_label', 40),
            'show_side' => $bool($v, $def['vacations'], 'show_side'), 'promo' => $promo($v, $def['vacations']),
        ];

        $s = (array) ($in['styles'] ?? []);
        $out['styles'] = [
            'heading' => $txt($s, $def['styles'], 'heading', 40), 'more_label' => $txt($s, $def['styles'], 'more_label', 40),
            'hidden' => $keys($s['hidden'] ?? [], $styles, count($styles)),
            'show_side' => $bool($s, $def['styles'], 'show_side'), 'promo' => $promo($s, $def['styles']),
        ];

        $a = (array) ($in['about'] ?? []);
        $links = collect(array_slice((array) ($a['links'] ?? $def['about']['links']), 0, 8))
            ->map(fn ($l) => ['label' => self::text($l['label'] ?? '', 50), 'text' => self::text($l['text'] ?? '', 80), 'url' => Blocks::cleanLink((string) ($l['url'] ?? ''))])
            ->filter(fn ($l) => $l['label'] !== '' && $l['url'] !== '')->values()->all();
        $out['about'] = [
            'heading' => $txt($a, $def['about'], 'heading', 40), 'links' => $links,
            'show_legal' => $bool($a, $def['about'], 'show_legal'), 'show_post' => $bool($a, $def['about'], 'show_post'),
            'post_heading' => $txt($a, $def['about'], 'post_heading', 40),
            'show_side' => $bool($a, $def['about'], 'show_side'), 'promo' => $promo($a, $def['about']),
        ];

        return $out;
    }

    /** Choices for the editor: places (with photo flag), travel styles, published journeys. */
    public static function choices(): array
    {
        return [
            'places' => collect(Places::ALL)->map(fn ($p, $k) => ['key' => $k, 'name' => $p['name'], 'photo' => Places::photo($k, 'sm') !== null])->values()->all(),
            'styles' => collect(config('goaustria.travel_styles', []))->map(fn ($s, $k) => ['key' => $k, 'name' => $s['name']])->values()->all(),
            'packages' => Package::published()->orderBy('title')->get(['id', 'title'])->map(fn ($p) => ['id' => $p->id, 'title' => $p->title])->all(),
            'sides' => self::DEST_SIDE,
        ];
    }

    /** The 4 photo cards of the Destinations menu: the chosen places (that journeys visit and we hold a photo of), else the most-visited ones. */
    public static function topPlaces(array $navPlaces, array $mm): \Illuminate\Support\Collection
    {
        $chosen = collect($mm['top'])->filter(fn ($k) => isset($navPlaces[$k]) && $navPlaces[$k]['imageUrl'])->mapWithKeys(fn ($k) => [$k => $navPlaces[$k]]);

        return $chosen->isNotEmpty() ? $chosen : collect($navPlaces)->filter(fn ($pl) => $pl['imageUrl'])->sortByDesc('count')->take(4);
    }

    /** Every place for the "All destinations" list, most journeys first, without the ones hidden in Admin. */
    public static function listPlaces(array $navPlaces, array $mm): \Illuminate\Support\Collection
    {
        return collect($navPlaces)->sortByDesc('count')->reject(fn ($pl, $k) => in_array($k, $mm['hidden'], true));
    }

    /** Side panel button: href + whether it opens the quote form. */
    public static function button(array $promo): array
    {
        return $promo['url'] === '' ? ['href' => route('contact'), 'quote' => true] : ['href' => Menus::href($promo['url']), 'quote' => false];
    }
}
