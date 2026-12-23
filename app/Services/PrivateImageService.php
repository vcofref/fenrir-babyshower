<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PrivateImageService
{
    public function store(UploadedFile $file): string
    {
        $info = getimagesize($file->getRealPath());
        abort_unless($info && $info[0] * $info[1] <= 24000000, 422);
        $image = imagecreatefromstring(file_get_contents($file->getRealPath()));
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
        $key = 'images/'.Str::uuid().'.jpg';
        Storage::disk('local')->put($key, $bytes);

        return $key;
    }
}
