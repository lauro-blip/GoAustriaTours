<?php

namespace App\Support;

/**
 * Responsive sources for the bundled photos in public/images: every photo family ships as name.webp plus some of
 * -480 / -768 / -thumb / -1280 / -1600. srcset() lists the sizes that exist (never wider than the given file), so the
 * browser downloads only what the slot needs. Uploads and unknown files get '' (keep the plain src).
 */
final class Img
{
    private const SUFFIXES = ['-480', '-768', '-thumb', '-1280', '-1600', ''];

    /** @var array<string, int|null> */
    private static array $widths = [];

    public static function srcset(?string $url): string
    {
        $prefix = asset('images').'/';
        if (! $url || ! str_starts_with($url, $prefix)) {
            return '';
        }
        $rel = substr($url, strlen($prefix));
        if (! preg_match('#^([a-z0-9_/-]+?)(-480|-768|-thumb|-1280|-1600)?\.webp$#i', $rel, $m)) {
            return '';
        }
        $max = self::width($rel);
        if (! $max) {
            return '';
        }
        $set = [];
        foreach (self::SUFFIXES as $suf) {
            $file = $m[1].$suf.'.webp';
            $w = self::width($file);
            if ($w && $w <= $max && ! isset($set[$w])) {
                $set[$w] = $prefix.$file.' '.$w.'w';
            }
        }
        ksort($set);

        return count($set) > 1 ? implode(', ', $set) : '';
    }

    private static function width(string $rel): ?int
    {
        if (! array_key_exists($rel, self::$widths)) {
            $path = public_path('images/'.$rel);
            self::$widths[$rel] = is_file($path) ? ((@getimagesize($path))[0] ?? null) : null;
        }

        return self::$widths[$rel];
    }
}
