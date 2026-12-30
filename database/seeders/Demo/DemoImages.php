<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use GdImage;
use Illuminate\Http\UploadedFile;
use InvalidArgumentException;
use RuntimeException;

/**
 * Original pictures for the demo accounts, drawn with GD so the demo needs no downloads and
 * no third-party photos: stylized portraits, landscapes, website and app designs, brand
 * boards, clinic and office interiors, and client logos. Each picture is drawn from its seed,
 * so the same token always gives the same picture, at twice its size and scaled down for
 * smooth edges.
 *
 * A token reads "kind:seed", optionally "kind:seed:palette" with one of PALETTES.
 */
final class DemoImages
{
    /** @var array<string, list<string>> colour sets the drawings take their colours from */
    public const array PALETTES = [
        'ocean' => ['#0f4c75', '#3282b8', '#bbe1fa', '#1b262c', '#f6c453'],
        'sunset' => ['#ff7e5f', '#feb47b', '#6a0572', '#ffd6a5', '#2b2d42'],
        'forest' => ['#2d6a4f', '#52b788', '#d8f3dc', '#1b4332', '#f4a261'],
        'plum' => ['#5a189a', '#9d4edd', '#e0aaff', '#240046', '#ffb703'],
        'sand' => ['#c97b3d', '#e9c46a', '#f4e3c1', '#6b4226', '#2a9d8f'],
        'navy' => ['#0b1d3a', '#1f6feb', '#58a6ff', '#e6edf3', '#22d3ee'],
        'burgundy' => ['#6d1a36', '#a4243b', '#f2e8cf', '#2b2024', '#c9a227'],
        'teal' => ['#006d77', '#83c5be', '#edf6f9', '#003d42', '#e29578'],
        'rose' => ['#9d174d', '#f472b6', '#fde2e4', '#4a0e2b', '#fbbf24'],
        'slate' => ['#1e293b', '#64748b', '#e2e8f0', '#0f172a', '#38bdf8'],
    ];

    /** @var list<string> */
    public const array KINDS = ['portrait', 'landscape', 'screen', 'brand', 'interior', 'logo', 'abstract'];

    private const int SCALE = 2;

    /** @var array<string, string> token => file path, so a token is drawn once per run */
    private array $drawn = [];

    /**
     * @param  float  $size  1 for the real sizes; less draws smaller pictures, for tests
     */
    public function __construct(private readonly string $directory, private readonly float $size = 1.0)
    {
        if (! is_dir($this->directory) && ! mkdir($this->directory, 0775, true) && ! is_dir($this->directory)) {
            throw new RuntimeException("Cannot create [{$this->directory}].");
        }
    }

    /**
     * The picture for a token, as an upload the website and profile actions accept.
     */
    public function upload(string $token): UploadedFile
    {
        [$kind, $seed, $palette] = $this->parse($token);
        $png = $kind === 'logo';
        $path = $this->drawn[$token] ??= $this->draw($kind, $seed, $palette, $png);
        $copy = $path.'.'.bin2hex(random_bytes(4)).($png ? '.png' : '.jpg');
        copy($path, $copy);

        return new UploadedFile($copy, "{$kind}-{$seed}".($png ? '.png' : '.jpg'), $png ? 'image/png' : 'image/jpeg', null, true);
    }

    /**
     * @return array{string, int, list<string>}
     */
    private function parse(string $token): array
    {
        $parts = explode(':', $token);
        $kind = $parts[0];

        if (! in_array($kind, self::KINDS, true) || ! isset($parts[1]) || ! ctype_digit($parts[1])) {
            throw new InvalidArgumentException("Unknown demo image [{$token}].");
        }

        $seed = (int) $parts[1];
        $names = array_keys(self::PALETTES);
        $palette = self::PALETTES[$parts[2] ?? $names[$seed % count($names)]] ?? throw new InvalidArgumentException("Unknown palette in [{$token}].");

        return [$kind, $seed, $palette];
    }

    /**
     * @param  list<string>  $palette
     */
    private function draw(string $kind, int $seed, array $palette, bool $png): string
    {
        DemoRandom::seed($seed * 7919 + crc32($kind));

        [$width, $height] = array_map(fn (int $pixels): int => max(16, (int) round($pixels * $this->size)), match ($kind) {
            'portrait' => [720, 720],
            'logo' => [480, 240],
            default => [1200, 800],
        });

        $image = imagecreatetruecolor($width * self::SCALE, $height * self::SCALE);

        if (! $image instanceof GdImage) {
            throw new RuntimeException('GD could not create an image.');
        }

        match ($kind) {
            'portrait' => $this->portrait($image, $palette),
            'landscape' => $this->landscape($image, $palette),
            'screen' => $this->screen($image, $palette),
            'brand' => $this->brand($image, $palette),
            'interior' => $this->interior($image, $palette),
            'logo' => $this->logo($image, $palette),
            default => $this->abstract($image, $palette),
        };

        $final = imagecreatetruecolor($width, $height);

        if (! $final instanceof GdImage) {
            throw new RuntimeException('GD could not create an image.');
        }

        imagecopyresampled($final, $image, 0, 0, 0, 0, $width, $height, $width * self::SCALE, $height * self::SCALE);
        $path = $this->directory.DIRECTORY_SEPARATOR."{$kind}-{$seed}-".substr(hash('sha256', implode('', $palette)), 0, 6);
        $png ? imagepng($final, $path, 6) : imagejpeg($final, $path, 86);

        return $path;
    }

    /**
     * A head and shoulders on a soft two-colour background.
     *
     * @param  list<string>  $palette
     */
    private function portrait(GdImage $image, array $palette): void
    {
        $w = imagesx($image);
        $h = imagesy($image);
        $this->gradient($image, $palette[2], $palette[1], vertical: true);
        $this->ellipse($image, (int) ($w * 0.78), (int) ($h * 0.2), (int) ($w * 0.7), (int) ($w * 0.7), $palette[0], 90);

        $skins = ['#f1c27d', '#e0ac69', '#c68642', '#8d5524', '#ffdbac'];
        $hair = ['#2b1d0e', '#3b2a1a', '#121212', '#5a3825', '#6b4226'];
        $skin = $skins[DemoRandom::between(0, count($skins) - 1)];

        // Shoulders, neck, head and hair.
        $this->ellipse($image, (int) ($w / 2), (int) ($h * 1.02), (int) ($w * 0.86), (int) ($h * 0.62), $palette[3]);
        $this->ellipse($image, (int) ($w / 2), (int) ($h * 0.8), (int) ($w * 0.28), (int) ($h * 0.18), $this->mix($palette[3], '#ffffff', 0.15));
        $this->rect($image, (int) ($w * 0.44), (int) ($h * 0.52), (int) ($w * 0.56), (int) ($h * 0.74), $this->mix($skin, '#000000', 0.12));
        $this->ellipse($image, (int) ($w / 2), (int) ($h * 0.42), (int) ($w * 0.34), (int) ($h * 0.4), $skin);

        if (DemoRandom::between(0, 1) === 1) {
            $this->ellipse($image, (int) ($w / 2), (int) ($h * 0.31), (int) ($w * 0.37), (int) ($h * 0.24), $hair[DemoRandom::between(0, count($hair) - 1)]);
        } else {
            $this->ellipse($image, (int) ($w / 2), (int) ($h * 0.4), (int) ($w * 0.42), (int) ($h * 0.46), $hair[DemoRandom::between(0, count($hair) - 1)]);
            $this->ellipse($image, (int) ($w / 2), (int) ($h * 0.45), (int) ($w * 0.32), (int) ($h * 0.36), $skin);
        }
    }

    /**
     * A sky, a sun and three ranges of hills or dunes, sometimes with pyramids.
     *
     * @param  list<string>  $palette
     */
    private function landscape(GdImage $image, array $palette): void
    {
        $w = imagesx($image);
        $h = imagesy($image);
        $this->gradient($image, $palette[1], $palette[2], vertical: true);
        $sun = $this->isDark($palette[4]) ? '#fff1c1' : $palette[4];
        $this->ellipse($image, (int) ($w * DemoRandom::between(20, 80) / 100), (int) ($h * 0.3), (int) ($h * 0.28), (int) ($h * 0.28), $sun);

        if (DemoRandom::between(0, 2) === 0) {
            foreach ([[0.62, 0.22], [0.78, 0.15]] as [$x, $size]) {
                $base = (int) ($h * 0.72);
                $half = (int) ($w * $size / 2);
                $this->polygon($image, [(int) ($w * $x) - $half, $base, (int) ($w * $x), $base - (int) ($half * 1.1), (int) ($w * $x) + $half, $base], $this->mix($palette[0], $palette[4], 0.45));
            }
        }

        foreach ([0.55, 0.68, 0.8] as $layer => $level) {
            $points = [0, $h];
            $steps = 6;

            for ($i = 0; $i <= $steps; $i++) {
                $points[] = (int) ($w * $i / $steps);
                $points[] = (int) ($h * ($level + DemoRandom::between(-6, 6) / 100));
            }

            $points[] = $w;
            $points[] = $h;
            $this->polygon($image, $points, $this->mix($palette[0], $palette[3], $layer / 2.5));
        }
    }

    /**
     * A website or app design in a browser window or a phone.
     *
     * @param  list<string>  $palette
     */
    private function screen(GdImage $image, array $palette): void
    {
        $w = imagesx($image);
        $h = imagesy($image);
        $this->gradient($image, $palette[0], $palette[1], vertical: false);

        if (DemoRandom::between(0, 2) === 0) {
            // A phone, with the design stacked.
            $pw = (int) ($w * 0.26);
            $x = (int) (($w - $pw) / 2);
            $this->roundRect($image, $x, (int) ($h * 0.08), $x + $pw, (int) ($h * 0.98), 60, '#111111');
            $this->roundRect($image, $x + 16, (int) ($h * 0.08) + 16, $x + $pw - 16, (int) ($h * 0.98) - 16, 44, '#ffffff');
            $this->roundRect($image, $x + 40, (int) ($h * 0.16), $x + $pw - 40, (int) ($h * 0.36), 24, $palette[1]);

            for ($row = 0; $row < 4; $row++) {
                $top = (int) ($h * (0.42 + $row * 0.13));
                $this->roundRect($image, $x + 40, $top, $x + $pw - 40, $top + (int) ($h * 0.1), 20, $this->mix($palette[2], '#ffffff', 0.4));
                $this->ellipse($image, $x + 90, $top + (int) ($h * 0.05), 60, 60, $palette[$row % 2 === 0 ? 4 : 0]);
            }

            return;
        }

        $left = (int) ($w * 0.1);
        $right = (int) ($w * 0.9);
        $top = (int) ($h * 0.1);
        $bottom = (int) ($h * 0.95);
        $this->roundRect($image, $left, $top, $right, $bottom, 28, '#ffffff');
        $this->roundRect($image, $left, $top, $right, $top + 70, 28, '#eef1f5');
        $this->rect($image, $left, $top + 40, $right, $top + 70, '#eef1f5');

        foreach (['#ff5f57', '#febc2e', '#28c840'] as $i => $dot) {
            $this->ellipse($image, $left + 44 + $i * 36, $top + 36, 22, 22, $dot);
        }

        // Hero band, a title bar, a button and three cards.
        $this->rect($image, $left, $top + 70, $right, (int) ($h * 0.52), $this->mix($palette[2], '#ffffff', 0.3));
        $this->roundRect($image, $left + 80, (int) ($h * 0.24), $left + (int) ($w * 0.42), (int) ($h * 0.29), 14, $palette[3]);
        $this->roundRect($image, $left + 80, (int) ($h * 0.32), $left + (int) ($w * 0.32), (int) ($h * 0.35), 10, $this->mix($palette[3], '#ffffff', 0.5));
        $this->roundRect($image, $left + 80, (int) ($h * 0.4), $left + (int) ($w * 0.2), (int) ($h * 0.46), 30, $palette[4]);
        $this->roundRect($image, (int) ($w * 0.58), (int) ($h * 0.2), $right - 80, (int) ($h * 0.48), 24, $palette[1]);

        for ($i = 0; $i < 3; $i++) {
            $cardWidth = (int) (($right - $left - 160 - 80) / 3);
            $x = $left + 80 + $i * ($cardWidth + 40);
            $this->roundRect($image, $x, (int) ($h * 0.58), $x + $cardWidth, (int) ($h * 0.88), 20, $this->mix($palette[2], '#ffffff', 0.55));
            $this->ellipse($image, $x + 70, (int) ($h * 0.65), 64, 64, $palette[$i === 1 ? 4 : 0]);
            $this->roundRect($image, $x + 40, (int) ($h * 0.72), $x + $cardWidth - 40, (int) ($h * 0.75), 8, $this->mix($palette[3], '#ffffff', 0.4));
            $this->roundRect($image, $x + 40, (int) ($h * 0.78), $x + $cardWidth - 100, (int) ($h * 0.8), 8, $this->mix($palette[3], '#ffffff', 0.65));
        }
    }

    /**
     * A brand board: a mark, its colour swatches and a pattern.
     *
     * @param  list<string>  $palette
     */
    private function brand(GdImage $image, array $palette): void
    {
        $w = imagesx($image);
        $h = imagesy($image);
        $this->rect($image, 0, 0, $w, $h, $palette[2]);
        $this->rect($image, 0, 0, (int) ($w * 0.55), $h, $palette[0]);

        for ($i = 0; $i < 9; $i++) {
            $this->ellipse($image, (int) ($w * 0.08) + ($i % 3) * 90, (int) ($h * 0.12) + intdiv($i, 3) * 90, 26, 26, $this->mix($palette[0], '#ffffff', 0.25));
        }

        $cx = (int) ($w * 0.275);
        $cy = (int) ($h * 0.5);
        $this->ellipse($image, $cx, $cy, (int) ($h * 0.46), (int) ($h * 0.46), $palette[4]);
        $this->polygon($image, [$cx - (int) ($h * 0.16), $cy + (int) ($h * 0.12), $cx, $cy - (int) ($h * 0.18), $cx + (int) ($h * 0.16), $cy + (int) ($h * 0.12)], $palette[0]);

        foreach ([0, 1, 3, 4] as $i => $index) {
            $x = (int) ($w * 0.62) + $i * (int) ($w * 0.085);
            $this->roundRect($image, $x, (int) ($h * 0.2), $x + (int) ($w * 0.07), (int) ($h * 0.5), 18, $palette[$index]);
        }

        $this->roundRect($image, (int) ($w * 0.62), (int) ($h * 0.6), (int) ($w * 0.93), (int) ($h * 0.66), 12, $palette[3]);
        $this->roundRect($image, (int) ($w * 0.62), (int) ($h * 0.7), (int) ($w * 0.84), (int) ($h * 0.74), 12, $this->mix($palette[3], $palette[2], 0.5));
        $this->roundRect($image, (int) ($w * 0.62), (int) ($h * 0.78), (int) ($w * 0.88), (int) ($h * 0.82), 12, $this->mix($palette[3], $palette[2], 0.5));
    }

    /**
     * A calm room: a window with light, a desk or a reception counter, a chair and a plant.
     *
     * @param  list<string>  $palette
     */
    private function interior(GdImage $image, array $palette): void
    {
        $w = imagesx($image);
        $h = imagesy($image);
        $wall = $this->mix($palette[2], '#ffffff', 0.35);
        $this->rect($image, 0, 0, $w, $h, $wall);
        $this->rect($image, 0, (int) ($h * 0.72), $w, $h, $this->mix($palette[3], $palette[2], 0.55));

        $wx = (int) ($w * DemoRandom::between(8, 14) / 100);
        $this->rect($image, $wx, (int) ($h * 0.12), $wx + (int) ($w * 0.3), (int) ($h * 0.56), '#ffffff');
        $this->gradient($image, $this->mix($palette[1], '#ffffff', 0.5), $this->mix($palette[1], '#ffffff', 0.8), vertical: true, box: [$wx + 14, (int) ($h * 0.12) + 14, $wx + (int) ($w * 0.3) - 14, (int) ($h * 0.56) - 14]);
        $this->rect($image, $wx + (int) ($w * 0.15) - 6, (int) ($h * 0.12), $wx + (int) ($w * 0.15) + 6, (int) ($h * 0.56), '#ffffff');

        // Frames on the wall.
        $this->roundRect($image, (int) ($w * 0.55), (int) ($h * 0.16), (int) ($w * 0.68), (int) ($h * 0.36), 8, $palette[0]);
        $this->roundRect($image, (int) ($w * 0.71), (int) ($h * 0.2), (int) ($w * 0.8), (int) ($h * 0.36), 8, $palette[4]);

        // Desk, chair and plant.
        $this->roundRect($image, (int) ($w * 0.45), (int) ($h * 0.55), (int) ($w * 0.9), (int) ($h * 0.61), 10, $palette[3]);
        $this->rect($image, (int) ($w * 0.48), (int) ($h * 0.61), (int) ($w * 0.5), (int) ($h * 0.82), $palette[3]);
        $this->rect($image, (int) ($w * 0.85), (int) ($h * 0.61), (int) ($w * 0.87), (int) ($h * 0.82), $palette[3]);
        $this->roundRect($image, (int) ($w * 0.6), (int) ($h * 0.46), (int) ($w * 0.72), (int) ($h * 0.55), 10, '#1f2937');
        $this->roundRect($image, (int) ($w * 0.62), (int) ($h * 0.62), (int) ($w * 0.74), (int) ($h * 0.74), 24, $palette[1]);
        $this->roundRect($image, (int) ($w * 0.63), (int) ($h * 0.5), (int) ($w * 0.73), (int) ($h * 0.64), 24, $this->mix($palette[1], '#000000', 0.15));
        $this->roundRect($image, (int) ($w * 0.08), (int) ($h * 0.62), (int) ($w * 0.16), (int) ($h * 0.8), 12, $palette[4]);

        foreach ([[-0.04, -0.06], [0.03, -0.09], [0.0, -0.13], [-0.03, -0.15], [0.04, -0.16]] as [$dx, $dy]) {
            $this->ellipse($image, (int) ($w * (0.12 + $dx)), (int) ($h * (0.62 + $dy)), (int) ($w * 0.07), (int) ($h * 0.1), $this->mix('#2d6a4f', '#52b788', DemoRandom::between(0, 10) / 10));
        }
    }

    /**
     * A client logo: a mark and a word drawn as bars, on white.
     *
     * @param  list<string>  $palette
     */
    private function logo(GdImage $image, array $palette): void
    {
        $w = imagesx($image);
        $h = imagesy($image);
        $this->rect($image, 0, 0, $w, $h, '#ffffff');
        $colour = $palette[DemoRandom::between(0, 1) === 0 ? 0 : 3];
        $cx = (int) ($w * 0.2);
        $cy = (int) ($h / 2);
        $size = (int) ($h * 0.42);

        match (DemoRandom::between(0, 3)) {
            0 => $this->ellipse($image, $cx, $cy, $size, $size, $colour),
            1 => $this->roundRect($image, $cx - (int) ($size / 2), $cy - (int) ($size / 2), $cx + (int) ($size / 2), $cy + (int) ($size / 2), (int) ($size / 5), $colour),
            2 => $this->polygon($image, [$cx - (int) ($size / 2), $cy + (int) ($size / 2), $cx, $cy - (int) ($size / 2), $cx + (int) ($size / 2), $cy + (int) ($size / 2)], $colour),
            default => $this->polygon($image, [$cx, $cy - (int) ($size / 2), $cx + (int) ($size / 2), $cy, $cx, $cy + (int) ($size / 2), $cx - (int) ($size / 2), $cy], $colour),
        };

        $this->ellipse($image, $cx, $cy, (int) ($size * 0.35), (int) ($size * 0.35), '#ffffff');
        $this->roundRect($image, (int) ($w * 0.36), (int) ($h * 0.36), (int) ($w * DemoRandom::between(70, 88) / 100), (int) ($h * 0.52), 14, $colour);
        $this->roundRect($image, (int) ($w * 0.36), (int) ($h * 0.6), (int) ($w * DemoRandom::between(55, 70) / 100), (int) ($h * 0.66), 8, $this->mix($colour, '#ffffff', 0.5));
    }

    /**
     * Soft overlapping circles on a gradient.
     *
     * @param  list<string>  $palette
     */
    private function abstract(GdImage $image, array $palette): void
    {
        $w = imagesx($image);
        $h = imagesy($image);
        $this->gradient($image, $palette[0], $palette[3], vertical: false);

        for ($i = 0; $i < 7; $i++) {
            $size = (int) ($h * DemoRandom::between(30, 90) / 100);
            $this->ellipse($image, DemoRandom::between(0, $w), DemoRandom::between(0, $h), $size, $size, $palette[DemoRandom::between(1, 4)], DemoRandom::between(40, 80));
        }
    }

    /**
     * @param  array{int, int, int, int}|null  $box
     */
    private function gradient(GdImage $image, string $from, string $to, bool $vertical, ?array $box = null): void
    {
        [$x1, $y1, $x2, $y2] = $box ?? [0, 0, imagesx($image), imagesy($image)];
        $steps = $vertical ? $y2 - $y1 : $x2 - $x1;

        for ($i = 0; $i < $steps; $i++) {
            $colour = $this->colour($image, $this->mix($from, $to, $i / max(1, $steps - 1)));
            $vertical
                ? imageline($image, $x1, $y1 + $i, $x2 - 1, $y1 + $i, $colour)
                : imageline($image, $x1 + $i, $y1, $x1 + $i, $y2 - 1, $colour);
        }
    }

    private function rect(GdImage $image, int $x1, int $y1, int $x2, int $y2, string $hex): void
    {
        imagefilledrectangle($image, $x1, $y1, $x2, $y2, $this->colour($image, $hex));
    }

    private function roundRect(GdImage $image, int $x1, int $y1, int $x2, int $y2, int $radius, string $hex): void
    {
        $radius = min($radius, intdiv($x2 - $x1, 2), intdiv($y2 - $y1, 2));
        $colour = $this->colour($image, $hex);
        imagefilledrectangle($image, $x1 + $radius, $y1, $x2 - $radius, $y2, $colour);
        imagefilledrectangle($image, $x1, $y1 + $radius, $x2, $y2 - $radius, $colour);

        foreach ([[$x1 + $radius, $y1 + $radius], [$x2 - $radius, $y1 + $radius], [$x1 + $radius, $y2 - $radius], [$x2 - $radius, $y2 - $radius]] as [$cx, $cy]) {
            imagefilledellipse($image, $cx, $cy, $radius * 2, $radius * 2, $colour);
        }
    }

    private function ellipse(GdImage $image, int $cx, int $cy, int $width, int $height, string $hex, int $alpha = 0): void
    {
        imagefilledellipse($image, $cx, $cy, $width, $height, $this->colour($image, $hex, $alpha));
    }

    /**
     * @param  list<int>  $points
     */
    private function polygon(GdImage $image, array $points, string $hex): void
    {
        imagefilledpolygon($image, $points, $this->colour($image, $hex));
    }

    private function colour(GdImage $image, string $hex, int $alpha = 0): int
    {
        [$r, $g, $b] = $this->rgb($hex);
        $colour = imagecolorallocatealpha($image, $r, $g, $b, min(127, max(0, $alpha)));

        if ($colour === false) {
            throw new RuntimeException("GD could not allocate [{$hex}].");
        }

        return $colour;
    }

    private function mix(string $from, string $to, float $amount): string
    {
        $a = $this->rgb($from);
        $b = $this->rgb($to);
        $amount = max(0.0, min(1.0, $amount));

        return sprintf('#%02x%02x%02x', ...array_map(
            static fn (int $x, int $y): int => (int) round($x + ($y - $x) * $amount),
            $a,
            $b,
        ));
    }

    private function isDark(string $hex): bool
    {
        [$r, $g, $b] = $this->rgb($hex);

        return 0.299 * $r + 0.587 * $g + 0.114 * $b < 110;
    }

    /**
     * @return array{int, int, int}
     */
    private function rgb(string $hex): array
    {
        $hex = ltrim($hex, '#');

        return [(int) hexdec(substr($hex, 0, 2)), (int) hexdec(substr($hex, 2, 2)), (int) hexdec(substr($hex, 4, 2))];
    }
}
