<?php

namespace App;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Draws an uploaded picture again. That proves it is one, and leaves out the place and phone stored in photos. */
final class Picture
{
    private const MOST_PIXELS = 40_000_000;

    public static function store(UploadedFile $file, int $longest): string
    {
        $path = $file->getRealPath();
        [$width, $height, $type] = @getimagesize($path) ?: [0, 0, 0];
        if (! in_array($type, [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true) || $width * $height > self::MOST_PIXELS) {
            throw new Oops('bad_photo');
        }
        ini_set('memory_limit', '512M');
        $image = @imagecreatefromstring((string) file_get_contents($path)) ?: throw new Oops('bad_photo');
        $turn = $type === IMAGETYPE_JPEG ? match ((@exif_read_data($path) ?: [])['Orientation'] ?? 1) {
            3 => 180, 6 => 270, 8 => 90, default => 0,
        } : 0;
        if ($turn) {
            $image = imagerotate($image, $turn, 0);
        }
        [$width, $height] = [imagesx($image), imagesy($image)];
        $scale = min(1, $longest / max($width, $height));
        [$w, $h] = [max(1, (int) ($width * $scale)), max(1, (int) ($height * $scale))];
        $clean = imagecreatetruecolor($w, $h);
        imagefill($clean, 0, 0, imagecolorallocate($clean, 255, 255, 255));
        imagecopyresampled($clean, $image, 0, 0, 0, 0, $w, $h, $width, $height);
        ob_start();
        imagejpeg($clean, null, 88);
        $name = 'pictures/'.Str::random(32).'.jpg';
        Storage::put($name, ob_get_clean());

        return $name;
    }
}
