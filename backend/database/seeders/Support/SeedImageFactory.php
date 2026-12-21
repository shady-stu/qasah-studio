<?php

namespace Database\Seeders\Support;

/**
 * Generates original, deterministic abstract artwork for the demo dataset using GD.
 * No external images or fonts are required. Output is owned by the project.
 */
class SeedImageFactory
{
    /** @var array<string, array{0:int,1:int,2:int}> */
    private const PALETTE = [
        'green' => [18, 51, 38],
        'green_soft' => [34, 82, 61],
        'cream' => [243, 237, 225],
        'sand' => [216, 195, 165],
        'vermilion' => [200, 56, 36],
        'gold' => [201, 162, 39],
        'charcoal' => [30, 30, 28],
        'sage' => [111, 143, 114],
        'ink' => [12, 26, 20],
    ];

    /**
     * @param  list<array{0:int,1:int,2:int}>  $from
     * @param  list<array{0:int,1:int,2:int}>  $to
     */
    public static function render(string $key, int $width, int $height, string $motif, array $from, array $to, string $accent = 'gold'): string
    {
        $img = imagecreatetruecolor($width, $height);
        imagesavealpha($img, false);
        imagealphablending($img, true);

        self::gradient($img, $width, $height, $from, $to);

        $accentRgb = self::PALETTE[$accent] ?? self::PALETTE['gold'];
        $seed = crc32($key);

        // Large soft geometric shapes for depth.
        self::blob($img, (int) ($width * 0.16), (int) ($height * 0.22), (int) ($width * 0.42), self::mix($accentRgb, $from, 0.55), 42);
        self::blob($img, (int) ($width * 0.86), (int) ($height * 0.82), (int) ($width * 0.36), self::mix($accentRgb, $to, 0.35), 48);

        match ($motif) {
            'portrait' => self::portrait($img, $width, $height, $accentRgb, $seed),
            'product' => self::product($img, $width, $height, $accentRgb, $seed),
            'logo' => self::logo($img, $width, $height, $accentRgb),
            'arcs' => self::arcs($img, $width, $height, $accentRgb, $seed),
            'bands' => self::bands($img, $width, $height, $accentRgb, $seed),
            'stripes' => self::stripes($img, $width, $height, $accentRgb, $seed),
            default => self::ring($img, $width, $height, $accentRgb, $seed),
        };

        // Fine inset frame.
        $inset = max(14, (int) round(min($width, $height) * 0.035));
        imagesetthickness($img, 2);
        $frame = imagecolorallocatealpha($img, 243, 237, 225, 95);
        imagerectangle($img, $inset, $inset, $width - $inset - 1, $height - $inset - 1, $frame);

        ob_start();
        imagejpeg($img, null, 84);
        $bytes = (string) ob_get_clean();
        imagedestroy($img);

        return $bytes;
    }

    /** @param array{0:int,1:int,2:int} $a
     *  @param array{0:int,1:int,2:int} $b */
    private static function gradient(\GdImage $img, int $w, int $h, array $a, array $b): void
    {
        // Vertical base gradient.
        for ($y = 0; $y < $h; $y++) {
            $t = $h > 1 ? $y / ($h - 1) : 0;
            $color = imagecolorallocate($img, (int) round($a[0] + ($b[0] - $a[0]) * $t), (int) round($a[1] + ($b[1] - $a[1]) * $t), (int) round($a[2] + ($b[2] - $a[2]) * $t));
            imageline($img, 0, $y, $w - 1, $y, $color);
        }
        // Horizontal luminance wash.
        for ($x = 0; $x < $w; $x++) {
            $t = $w > 1 ? $x / ($w - 1) : 0;
            $alpha = (int) round(108 - 58 * $t);
            $wash = imagecolorallocatealpha($img, 8, 20, 16, $alpha);
            imageline($img, $x, 0, $x, $h - 1, $wash);
        }
    }

    /** @param array{0:int,1:int,2:int} $c */
    private static function blob(\GdImage $img, int $cx, int $cy, int $r, array $c, int $alpha): void
    {
        $col = imagecolorallocatealpha($img, $c[0], $c[1], $c[2], $alpha);
        imagefilledellipse($img, $cx, $cy, $r * 2, (int) ($r * 1.55), $col);
    }

    /** @param array{0:int,1:int,2:int} $accent */
    private static function portrait(\GdImage $img, int $w, int $h, array $accent, int $seed): void
    {
        $cx = (int) ($w * 0.5);
        $headR = (int) ($w * 0.19);
        $headY = (int) ($h * 0.4);

        $ring = imagecolorallocatealpha($img, $accent[0], $accent[1], $accent[2], 55);
        imagefilledellipse($img, $cx, $headY, $headR * 3, $headR * 3, $ring);

        $skin = self::PALETTE['cream'];
        $dark = self::PALETTE['green'];
        $silhouette = imagecolorallocatealpha($img, $dark[0], $dark[1], $dark[2], 12);
        imagefilledellipse($img, $cx, $headY, $headR * 2, (int) ($headR * 2.15), $silhouette);

        // Shoulders.
        imagefilledarc($img, $cx, (int) ($h * 1.02), (int) ($w * 0.92), (int) ($h * 0.74), 180, 360, $silhouette, IMG_ARC_PIE);

        // Hair shape.
        $hair = imagecolorallocatealpha($img, 20, 22, 20, 15);
        imagefilledarc($img, $cx, $headY - (int) ($headR * 0.22), $headR * 2 + 10, (int) ($headR * 1.8), 180, 360, $hair, IMG_ARC_PIE);
        imagerectangle($img, $cx - $headR - 5, $headY - (int) ($headR * 0.22), $cx + $headR + 5, $headY - (int) ($headR * 0.12), $hair);

        // Beard hint.
        $beard = imagecolorallocatealpha($img, 16, 20, 18, 35);
        imagefilledellipse($img, $cx, $headY + (int) ($headR * 0.62), (int) ($headR * 1.5), (int) ($headR * 1.0), $beard);

        // Accent sash.
        $sash = imagecolorallocatealpha($img, $accent[0], $accent[1], $accent[2], 22);
        $points = [
            $cx - (int) ($w * 0.46), $h,
            $cx - (int) ($w * 0.2), (int) ($h * 0.7),
            $cx + (int) ($w * 0.04), (int) ($h * 0.7),
            $cx - (int) ($w * 0.22), $h,
        ];
        imagefilledpolygon($img, $points, $sash);

        // Light side wash on face (keeps abstract, no facial features).
        $light = imagecolorallocatealpha($img, $skin[0], $skin[1], $skin[2], 112);
        imagefilledellipse($img, $cx - (int) ($headR * 0.3), $headY - (int) ($headR * 0.15), (int) ($headR * 0.7), (int) ($headR * 1.05), $light);

        // Small seed-driven accent dot.
        $dotX = (int) ($w * ((($seed % 37) + 58) / 100));
        $dotY = (int) ($h * 0.16);
        $dot = imagecolorallocatealpha($img, $accent[0], $accent[1], $accent[2], 18);
        imagefilledellipse($img, $dotX, $dotY, 56, 56, $dot);
    }

    /** @param array{0:int,1:int,2:int} $accent */
    private static function product(\GdImage $img, int $w, int $h, array $accent, int $seed): void
    {
        $cx = (int) ($w * 0.5);
        $shadow = imagecolorallocatealpha($img, 8, 14, 12, 86);
        imagefilledellipse($img, $cx, (int) ($h * 0.82), (int) ($w * 0.52), (int) ($h * 0.12), $shadow);

        $bodyW = (int) ($w * 0.3);
        $bodyH = (int) ($h * 0.5);
        $left = $cx - (int) ($bodyW / 2);
        $top = (int) ($h * 0.3);

        $cream = self::PALETTE['cream'];
        $body = imagecolorallocatealpha($img, $cream[0], $cream[1], $cream[2], 8);
        imagefilledrectangle($img, $left, $top, $left + $bodyW, $top + $bodyH, $body);
        imagefilledellipse($img, $cx, $top, $bodyW, (int) ($bodyW * 0.3), $body);
        imagefilledellipse($img, $cx, $top + $bodyH, $bodyW, (int) ($bodyW * 0.3), $body);

        // Cap.
        $capH = (int) ($h * 0.12);
        $capW = (int) ($bodyW * 0.52);
        $cap = imagecolorallocatealpha($img, $accent[0], $accent[1], $accent[2], 5);
        imagefilledrectangle($img, $cx - (int) ($capW / 2), $top - $capH, $cx + (int) ($capW / 2), $top + 8, $cap);
        imagefilledellipse($img, $cx, $top - $capH, $capW, (int) ($capW * 0.36), $cap);

        // Label band.
        $bandY = $top + (int) ($bodyH * 0.46);
        $bandH = (int) ($bodyH * 0.26);
        $bandColor = $seed % 2 === 0 ? self::PALETTE['green'] : self::PALETTE['vermilion'];
        $band = imagecolorallocatealpha($img, $bandColor[0], $bandColor[1], $bandColor[2], 6);
        imagefilledrectangle($img, $left, $bandY, $left + $bodyW, $bandY + $bandH, $band);

        // Label emblem.
        $emblem = imagecolorallocatealpha($img, $accent[0], $accent[1], $accent[2], 0);
        imagefilledellipse($img, $cx, $bandY + (int) ($bandH / 2), (int) ($bodyW * 0.3), (int) ($bodyW * 0.3), $emblem);
        $inner = imagecolorallocatealpha($img, $bandColor[0], $bandColor[1], $bandColor[2], 0);
        imagefilledellipse($img, $cx, $bandY + (int) ($bandH / 2), (int) ($bodyW * 0.16), (int) ($bodyW * 0.16), $inner);
    }

    /** @param array{0:int,1:int,2:int} $accent */
    private static function logo(\GdImage $img, int $w, int $h, array $accent): void
    {
        $cx = (int) ($w / 2);
        $cy = (int) ($h / 2);
        $r = (int) ($w * 0.3);

        $cream = imagecolorallocatealpha($img, 243, 237, 225, 0);
        imagesetthickness($img, max(6, (int) ($w * 0.03)));
        imagearc($img, $cx, $cy, $r * 2, $r * 2, 30, 330, $cream);
        imagesetthickness($img, max(4, (int) ($w * 0.016)));
        imagearc($img, $cx, $cy, (int) ($r * 1.4), (int) ($r * 1.4), 0, 360, $cream);

        $accentCol = imagecolorallocatealpha($img, $accent[0], $accent[1], $accent[2], 0);
        imagesetthickness($img, max(5, (int) ($w * 0.022)));
        imagearc($img, $cx, $cy, (int) ($r * 1.7), (int) ($r * 1.7), 200, 340, $accentCol);
        imagefilledpolygon($img, [
            $cx + (int) ($r * 0.45), $cy + (int) ($r * 0.52),
            $cx + (int) ($r * 0.95), $cy + (int) ($r * 0.95),
            $cx + (int) ($r * 0.32), $cy + (int) ($r * 0.82),
        ], $accentCol);

        imagefilledellipse($img, $cx, $cy, (int) ($w * 0.08), (int) ($w * 0.08), $accentCol);
    }

    /** @param array{0:int,1:int,2:int} $accent */
    private static function arcs(\GdImage $img, int $w, int $h, array $accent, int $seed): void
    {
        $cx = (int) ($w * (0.3 + (($seed % 30) / 100)));
        $cy = (int) ($h * 0.85);
        $thick = max(16, (int) ($w * 0.03));

        for ($i = 0; $i < 5; $i++) {
            $r = (int) ($w * (0.34 + $i * 0.17));
            $palette = $i % 2 === 0 ? $accent : self::PALETTE['cream'];
            $col = imagecolorallocatealpha($img, $palette[0], $palette[1], $palette[2], 96 - $i * 10);
            imagesetthickness($img, $thick);
            imagearc($img, $cx, $cy, $r * 2, $r * 2, 200, 340, $col);
        }

        $sun = imagecolorallocatealpha($img, $accent[0], $accent[1], $accent[2], 46);
        imagefilledellipse($img, (int) ($w * 0.78), (int) ($h * 0.26), (int) ($w * 0.2), (int) ($w * 0.2), $sun);
    }

    /** @param array{0:int,1:int,2:int} $accent */
    private static function bands(\GdImage $img, int $w, int $h, array $accent, int $seed): void
    {
        $cream = self::PALETTE['cream'];
        $count = 4;
        for ($i = 0; $i < $count; $i++) {
            $y = (int) ($h * (0.18 + $i * 0.2));
            $offset = (($seed % 9) - 4) * 8;
            $palette = match ($i % 3) {
                0 => $accent,
                1 => $cream,
                default => self::PALETTE['green_soft'],
            };
            $col = imagecolorallocatealpha($img, $palette[0], $palette[1], $palette[2], 118 - $i * 14);
            $points = [
                0, $y + 24,
                $w, $y - 70 + $offset,
                $w, $y - 22 + $offset,
                0, $y + 72,
            ];
            imagefilledpolygon($img, $points, $col);
        }
    }

    /** @param array{0:int,1:int,2:int} $accent */
    private static function stripes(\GdImage $img, int $w, int $h, array $accent, int $seed): void
    {
        $cream = self::PALETTE['cream'];
        for ($i = -2; $i < 9; $i++) {
            $x = (int) ($w * 0.08 * $i + ($seed % 40));
            $palette = $i % 3 === 0 ? $accent : $cream;
            $alpha = $i % 3 === 0 ? 104 : 118;
            $col = imagecolorallocatealpha($img, $palette[0], $palette[1], $palette[2], $alpha);
            $points = [
                $x, $h,
                $x + (int) ($w * 0.07), $h,
                $x + (int) ($w * 0.42), 0,
                $x + (int) ($w * 0.35), 0,
            ];
            imagefilledpolygon($img, $points, $col);
        }
        $circle = imagecolorallocatealpha($img, $accent[0], $accent[1], $accent[2], 32);
        imagefilledellipse($img, (int) ($w * 0.72), (int) ($h * 0.42), (int) ($w * 0.28), (int) ($w * 0.28), $circle);
    }

    /** @param array{0:int,1:int,2:int} $accent */
    private static function ring(\GdImage $img, int $w, int $h, array $accent, int $seed): void
    {
        $accentCol = imagecolorallocatealpha($img, $accent[0], $accent[1], $accent[2], 50);
        $cream = imagecolorallocatealpha($img, 243, 237, 225, 104);
        $thick = max(14, (int) ($w * 0.022));
        imagesetthickness($img, $thick);
        $cx = (int) ($w * (0.62 - (($seed % 20) / 100)));
        $cy = (int) ($h * 0.5);
        imagearc($img, $cx, $cy, (int) ($w * 0.42), (int) ($w * 0.42), 0, 360, $accentCol);
        imagearc($img, $cx, $cy, (int) ($w * 0.62), (int) ($w * 0.62), 120, 300, $cream);
        imagesetthickness($img, max(4, (int) ($w * 0.008)));
        imagearc($img, $cx, $cy, (int) ($w * 0.78), (int) ($w * 0.78), 0, 360, $cream);
    }

    /**
     * @param  array{0:int,1:int,2:int}  $a
     * @param  array{0:int,1:int,2:int}  $b
     * @return array{0:int,1:int,2:int}
     */
    private static function mix(array $a, array $b, float $t): array
    {
        return [
            (int) round($a[0] + ($b[0] - $a[0]) * $t),
            (int) round($a[1] + ($b[1] - $a[1]) * $t),
            (int) round($a[2] + ($b[2] - $a[2]) * $t),
        ];
    }

    /** @return array{0:int,1:int,2:int} */
    public static function color(string $name): array
    {
        return self::PALETTE[$name] ?? self::PALETTE['green'];
    }
}
