<?php

namespace App\Support;

use RuntimeException;

class InstagramImage
{
    /**
     * Instagram feed photos must be JPEG and between 4:5 and 1.91:1.
     * A taller or wider flyer is centered on a black frame so the whole image remains visible.
     */
    public static function jpeg(string $publicPath, int $gigId): string
    {
        $source = PublicUploads::root().'/'.ltrim($publicPath, '/');

        if (! is_file($source)) {
            throw new RuntimeException('The flyer file is missing.');
        }

        $image = imagecreatefromstring((string) file_get_contents($source));

        if ($image === false) {
            throw new RuntimeException('The flyer could not be prepared for Instagram.');
        }

        $width = imagesx($image);
        $height = imagesy($image);
        $ratio = $height === 0 ? 1 : $width / $height;
        $targetWidth = $width;
        $targetHeight = $height;

        if ($ratio < 0.8) {
            $targetWidth = (int) round($height * 0.8);
        } elseif ($ratio > 1.91) {
            $targetHeight = (int) round($width / 1.91);
        }

        $canvas = imagecreatetruecolor($targetWidth, $targetHeight);
        $black = imagecolorallocate($canvas, 0, 0, 0);
        imagefill($canvas, 0, 0, $black);
        imagecopy(
            $canvas,
            $image,
            (int) (($targetWidth - $width) / 2),
            (int) (($targetHeight - $height) / 2),
            0,
            0,
            $width,
            $height,
        );

        $directory = PublicUploads::root().'/flyers/instagram';

        if (! is_dir($directory)) {
            mkdir($directory, 0775, true);
        }

        $relative = '/flyers/instagram/'.$gigId.'.jpg';
        imagejpeg($canvas, PublicUploads::root().$relative, 90);
        imagedestroy($image);
        imagedestroy($canvas);

        return $relative;
    }
}
