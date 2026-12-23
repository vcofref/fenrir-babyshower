<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PrivateImageService
{
    public function store(UploadedFile $file): string
    {
        $bytes = $this->sanitize(file_get_contents($file->getRealPath()));
        $key = 'images/'.Str::uuid().'.jpg';
        Storage::disk('local')->put($key, $bytes);

        return $key;
    }

    public function sanitize(string $source): string
    {
        abort_unless(strlen($source) <= 5 * 1024 * 1024, 422);
        $info = @getimagesizefromstring($source);
        abort_unless($info && $info[0] * $info[1] <= 24000000, 422);
        abort_unless(in_array($info['mime'], ['image/jpeg', 'image/png', 'image/webp'], true), 422);
        $image = @imagecreatefromstring($source);
        abort_unless($image, 422);
        $width = min(1200, imagesx($image));
        $height = max(1, (int) round(imagesy($image) * $width / imagesx($image)));
        $target = imagecreatetruecolor($width, $height);
        imagefill($target, 0, 0, imagecolorallocate($target, 255, 255, 255));
        imagecopyresampled($target, $image, 0, 0, 0, 0, $width, $height, imagesx($image), imagesy($image));
        ob_start();
        imagejpeg($target, null, 82);
        $bytes = ob_get_clean();
        imagedestroy($image);
        imagedestroy($target);

        return $bytes;
    }
}
