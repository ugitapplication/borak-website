<?php

namespace App\Support\Media;

/**
 * Whether an image file actually uses its alpha channel.
 *
 * A logo or graphic with real transparency renders differently from a
 * photograph: the blurred placeholder may never sit behind it (the
 * placeholder shows through the transparent pixels as a smeared box),
 * and it must never be cover-cropped. JPEGs cannot carry alpha; for
 * the other formats a sampled grid settles it — one meaningfully
 * transparent pixel is enough, so the sampling stays coarse.
 */
final class ImageAlphaDetector
{
    public static function detect(string $path, string $mimeType): bool
    {
        if ($mimeType === 'image/jpeg') {
            return false;
        }

        $image = match ($mimeType) {
            'image/png' => @imagecreatefrompng($path),
            'image/webp' => @imagecreatefromwebp($path),
            'image/gif' => @imagecreatefromgif($path),
            default => false,
        };

        if ($image === false) {
            return false;
        }

        $width = imagesx($image);
        $height = imagesy($image);
        $stepX = max(1, intdiv($width, 48));
        $stepY = max(1, intdiv($height, 48));

        for ($x = 0; $x < $width; $x += $stepX) {
            for ($y = 0; $y < $height; $y += $stepY) {
                // imagecolorsforindex resolves palette images (GIF,
                // palette PNG) as well as truecolor ones. GD alpha:
                // 0 is opaque, 127 is fully transparent.
                $rgba = imagecolorsforindex($image, imagecolorat($image, $x, $y));

                if (($rgba['alpha'] ?? 0) > 8) {
                    imagedestroy($image);

                    return true;
                }
            }
        }

        imagedestroy($image);

        return false;
    }
}
