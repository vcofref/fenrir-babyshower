<?php

// Create web-sized copies; the supplied artwork stays intact in docs/imagenes.
$root = dirname(__DIR__);
$sources = [
    'welcome' => '18a7294f-53d5-4504-bf6f-988287b97d44.png',
    'cuddle' => '8df38636-de2b-4132-86fa-1452986a75aa.png',
    'play' => '56b81336-cc4e-44fa-830d-0f7e58c4ecf5.png',
];
$destination = $root.'/public/images/ulfito';
if (! is_dir($destination)) {
    mkdir($destination, 0755, true);
}
foreach ($sources as $pose => $filename) {
    $source = imagecreatefrompng($root.'/docs/imagenes/'.$filename);
    foreach ([240, 480, 768] as $width) {
        $image = imagescale($source, $width);
        imagejpeg($image, $destination.'/'.$pose.'-'.$width.'.jpg', 85);
        imagedestroy($image);
    }
    imagedestroy($source);
}
echo "Ulfito web assets ready.\n";
