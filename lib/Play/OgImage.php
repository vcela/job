<?php
declare(strict_types=1);

namespace App\Play;

/** 1200 × 630 share images drawn with GD: a dark card with the headline, the origami koi and the brand. */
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
     * @param int $level koi gilding 0–4, drawn as golden scales
     */
    public static function render(string $eyebrow, string $title, string $footer, array $bars = [], int $level = 0): string
    {
        $bold = __DIR__ . '/fonts/montserrat-alternates-800.ttf';
        $semi = __DIR__ . '/fonts/montserrat-alternates-600.ttf';
        $im = imagecreatetruecolor(self::W, self::H);
        imagesavealpha($im, true);
        $c = static fn(string $hex) => imagecolorallocate($im, hexdec(substr($hex, 1, 2)), hexdec(substr($hex, 3, 2)), hexdec(substr($hex, 5, 2)));
        imagefill($im, 0, 0, $c('#e7eaef'));
        self::rounded($im, 48, 48, 760, 582, 36, $c('#23262c'));

        imagettftext($im, 20, 0, 96, 130, $c('#ffb800'), $semi, mb_strtoupper($eyebrow));
        $size = mb_strlen($title) > 46 ? 44 : 54;
        $y = 130 + $size + 34;
        foreach (array_slice(self::wrap($title, $bold, $size, 600), 0, 3) as $line) {
            imagettftext($im, $size, 0, 94, $y, $c('#eff2f6'), $bold, $line);
            $y += (int) ($size * 1.28);
        }
        if ($bars) {
            $y += 4;
            foreach (array_slice($bars, 0, 4) as [$label, $value]) {
                imagettftext($im, 18, 0, 96, $y + 18, $c('#b7bcc6'), $semi, $label);
                self::rounded($im, 330, $y, 700, $y + 22, 11, $c('#3a3e46'));
                if ($value > 0) {
                    self::rounded($im, 330, $y, 330 + (int) (370 * min(100, $value) / 100), $y + 22, 11, $c('#ffb800'));
                }
                $y += 40;
            }
        }
        imagettftext($im, 20, 0, 96, 548, $c('#b7bcc6'), $semi, $footer);

        $koi = imagecreatefrompng(__DIR__ . '/koi.png');
        imagecopyresampled($im, $koi, 770, 150, 0, 0, 400, 333, imagesx($koi), imagesy($koi));
        for ($i = 0; $i < 4; $i++) {
            $col = $i < $level ? $c('#ffb800') : $c('#c6cbd4');
            $cx = 900 + $i * 44;
            imagefilledpolygon($im, [$cx, 488, $cx + 14, 502, $cx, 516, $cx - 14, 502], $col);
        }
        imagettftext($im, 30, 0, 820, 574, $c('#23262c'), $bold, 'Job Ikigai');
        imagettftext($im, 16, 0, 822, 604, $c('#595e67'), $semi, 'czech-this.com/job');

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
