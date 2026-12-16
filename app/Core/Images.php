<?php
declare(strict_types=1);

namespace App\Core;

final class Images
{
    private const MAX_BYTES = 8 * 1024 * 1024;
    private const MAX_WIDTH = 1600;

    // Validates an uploaded image, re-encodes it to WebP (strips metadata) and returns its public URL.
    public static function storeUpload(array $file, string $folder): string
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            throw new \RuntimeException('Soubor se nepodařilo nahrát.');
        }
        if ($file['size'] > self::MAX_BYTES) {
            throw new \RuntimeException('Obrázek je větší než 8 MB.');
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $src = match ($mime) {
            'image/jpeg' => imagecreatefromjpeg($file['tmp_name']),
            'image/png' => imagecreatefrompng($file['tmp_name']),
            'image/webp' => imagecreatefromwebp($file['tmp_name']),
            default => throw new \RuntimeException('Povolené jsou jen JPG, PNG a WebP.'),
        };
        if (!$src) {
            throw new \RuntimeException('Obrázek nejde přečíst.');
        }
        $w = imagesx($src);
        $h = imagesy($src);
        if ($w > self::MAX_WIDTH) {
            $nh = (int) round($h * self::MAX_WIDTH / $w);
            $dst = imagecreatetruecolor(self::MAX_WIDTH, $nh);
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            imagecopyresampled($dst, $src, 0, 0, 0, 0, self::MAX_WIDTH, $nh, $w, $h);
            imagedestroy($src);
            $src = $dst;
        }
        $rel = $folder . '/' . gmdate('Y/m');
        $dir = ROOT . '/uploads/' . $rel;
        if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
            throw new \RuntimeException('Nelze vytvořit složku pro obrázky.');
        }
        $name = bin2hex(random_bytes(8)) . '.webp';
        if (!imagewebp($src, "$dir/$name", 82)) {
            throw new \RuntimeException('Převod do WebP selhal.');
        }
        imagedestroy($src);
        return base_path() . '/uploads/' . $rel . '/' . $name;
    }
}
