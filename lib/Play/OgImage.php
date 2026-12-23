<?php
declare(strict_types=1);

namespace App\Play;

/** 1200 × 630 share images drawn with GD: a light card with the headline, the origami koi and the brand. */
final class OgImage
{
    private const W = 1200;
    private const H = 630;

    public static function path(string $token): string
    {
        return ROOT . '/storage/share/' . $token . '.png';
    }

    /**
     * @param string $eyebrow small caps line above the title
     * @param string $title big headline (wrapped to 3 lines)
     * @param list<array{0:string,1:int}> $bars optional label + 0–100 value rows
     * @param int $level koi gilding 0–4, drawn as golden scales; -1 hides them
     */
    public static function render(string $eyebrow, string $title, string $footer, array $bars = [], int $level = 0): string
    {
        $bold = __DIR__ . '/fonts/bricolage-750.ttf';
        $semi = __DIR__ . '/fonts/outfit-500.ttf';
        $im = imagecreatetruecolor(self::W, self::H);
        imagesavealpha($im, true);
        $c = static fn(string $hex, int $a = 0) => imagecolorallocatealpha($im, hexdec(substr($hex, 1, 2)), hexdec(substr($hex, 3, 2)), hexdec(substr($hex, 5, 2)), $a);
        imagefill($im, 0, 0, $c('#f6f2ea'));
        imagealphablending($im, true);
        foreach ([['#ff6b4a', 1000, 100], ['#f7c948', 1120, 200], ['#13796d', 960, 300], ['#6a4fd6', 1090, 370]] as [$hex, $x, $y]) {
            imagefilledellipse($im, $x, $y, 250, 250, $c($hex, 70));
        }
        self::rounded($im, 48, 48, 790, 582, 40, $c('#fffdf9'));

        $label = mb_strtoupper($eyebrow);
        $box = imagettfbbox(17, 0, $semi, $label);
        self::rounded($im, 88, 92, 88 + 52 + $box[2] - $box[0], 136, 22, $c('#f6f2ea'));
        imagefilledellipse($im, 113, 114, 12, 12, $c('#ff6b4a'));
        imagettftext($im, 17, 0, 128, 121, $c('#15161a'), $semi, $label);
        foreach ($bars ? [46, 40, 36, 32] : [56, 48, 42, 36] as $size) {
            $lines = self::wrap($title, $bold, $size, 640);
            if (count($lines) <= ($bars ? 2 : 3)) {
                break;
            }
        }
        $y = 150 + $size + 30;
        foreach (array_slice($lines, 0, 3) as $line) {
            imagettftext($im, $size, 0, 90, $y, $c('#15161a'), $bold, $line);
            $y += (int) ($size * 1.2);
        }
        if ($bars) {
            $y += 6;
            foreach (array_slice($bars, 0, 3) as [$label, $value]) {
                imagettftext($im, 18, 0, 92, $y + 18, $c('#3b3d45'), $semi, $label);
                self::rounded($im, 330, $y, 730, $y + 22, 11, $c('#eee7da'));
                if ($value > 0) {
                    self::rounded($im, 330, $y, 330 + (int) (400 * min(100, $value) / 100), $y + 22, 11, $c('#f7c948'));
                }
                $y += 40;
            }
        }
        imagettftext($im, 19, 0, 92, 546, $c('#595b63'), $semi, $footer);

        $koi = imagecreatefrompng(__DIR__ . '/koi.png');
        imagecopyresampled($im, $koi, 820, 110, 0, 0, 340, 283, imagesx($koi), imagesy($koi));
        for ($i = 0; $level >= 0 && $i < 4; $i++) {
            $col = $i < $level ? $c('#e3a90a') : $c('#d8d0c0');
            $cx = 900 + $i * 44;
            imagefilledpolygon($im, [$cx, 478, $cx + 14, 492, $cx, 506, $cx - 14, 492], $col);
        }
        imagettftext($im, 32, 0, 830, 566, $c('#15161a'), $bold, 'Job Ikigai');
        imagettftext($im, 16, 0, 832, 596, $c('#595b63'), $semi, 'czech-this.com/job');

        ob_start();
        imagepng($im, null, 6);
        return (string) ob_get_clean();
    }

    private static function wrap(string $text, string $font, int $size, int $max): array
    {
        $lines = [];
        $line = '';
        foreach (preg_split('/\s+/u', trim($text)) as $word) {
            $try = $line === '' ? $word : "$line $word";
            $box = imagettfbbox($size, 0, $font, $try);
            if ($box[2] - $box[0] > $max && $line !== '') {
                $lines[] = $line;
                $line = $word;
            } else {
                $line = $try;
            }
        }
        if ($line !== '') {
            $lines[] = $line;
        }
        return $lines;
    }

    private static function rounded(\GdImage $im, int $x1, int $y1, int $x2, int $y2, int $r, int $col): void
    {
        $r = min($r, intdiv($y2 - $y1, 2), intdiv($x2 - $x1, 2));
        imagefilledrectangle($im, $x1 + $r, $y1, $x2 - $r, $y2, $col);
        imagefilledrectangle($im, $x1, $y1 + $r, $x2, $y2 - $r, $col);
        foreach ([[$x1 + $r, $y1 + $r], [$x2 - $r, $y1 + $r], [$x1 + $r, $y2 - $r], [$x2 - $r, $y2 - $r]] as [$cx, $cy]) {
            imagefilledellipse($im, $cx, $cy, $r * 2, $r * 2, $col);
        }
    }
}
