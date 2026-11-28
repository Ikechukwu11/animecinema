<?php

/**
 * m CLI - Asset Generation Utilities
 */

function generate_assets($appName)
{
    if (!extension_loaded('gd')) {
        echo "Warning: GD extension not loaded. Skipping asset generation.\n";
        return;
    }

    $rootPath = realpath(__DIR__ . '/../../../');
    $androidPath = $rootPath . '/native/android';
    if (!is_dir($androidPath)) {
        echo "Error: native/android not found. Install first.\n";
        return;
    }

    echo "Generating mobile assets for '$appName'...\n";

    $iconSource = $rootPath . '/public/icon.png';
    $useSource = file_exists($iconSource);

    $sizes = [
        'mipmap-mdpi' => 48,
        'mipmap-hdpi' => 72,
        'mipmap-xhdpi' => 96,
        'mipmap-xxhdpi' => 144,
        'mipmap-xxxhdpi' => 192,
    ];

    foreach ($sizes as $folder => $size) {
        $targetDir = $androidPath . "/app/src/main/res/$folder";
        if (!is_dir($targetDir)) mkdir($targetDir, 0755, true);

        $targetFile = "$targetDir/ic_launcher.webp";
        $targetRound = "$targetDir/ic_launcher_round.webp";
        $targetForeground = "$targetDir/ic_launcher_foreground.webp";

        if ($useSource) {
            resize_image($iconSource, $targetFile, $size, $size);
            resize_image($iconSource, $targetRound, $size, $size);
            resize_image($iconSource, $targetForeground, $size, $size);
        } else {
            create_placeholder_icon($appName, $targetFile, $size, false);
            create_placeholder_icon($appName, $targetRound, $size, true);
            create_placeholder_icon($appName, $targetForeground, $size, false);
        }
    }

    // Splash
    $splashSource = $rootPath . '/public/splash.png';
    $targetDir = $androidPath . '/app/src/main/res/drawable';
    if (!is_dir($targetDir)) mkdir($targetDir, 0755, true);
    $targetFile = "$targetDir/splash.webp";

    if (file_exists($splashSource)) {
        resize_image($splashSource, $targetFile, 1080, 1920, true);
    } else {
        create_placeholder_splash($appName, $targetFile);
    }

    echo "Assets generated successfully.\n";
}

function resize_image($source, $dest, $w, $h, $keepAspect = false)
{
    if (!file_exists($source)) return;
    $info = getimagesize($source);
    if (!$info) return;

    $width = $info[0];
    $height = $info[1];
    $type = $info[2];

    if ($keepAspect) {
        $ratio = $width / $height;
        if ($w / $h > $ratio) {
            $w = (int)($h * $ratio);
        } else {
            $h = (int)($w / $ratio);
        }
    }

    $new = imagecreatetruecolor($w, $h);
    switch ($type) {
        case IMAGETYPE_PNG:
            $src = imagecreatefrompng($source);
            break;
        case IMAGETYPE_JPEG:
            $src = imagecreatefromjpeg($source);
            break;
        case IMAGETYPE_WEBP:
            $src = imagecreatefromwebp($source);
            break;
        case IMAGETYPE_GIF:
            $src = imagecreatefromgif($source);
            break;
        default:
            imagedestroy($new);
            return;
    }

    imagealphablending($new, false);
    imagesavealpha($new, true);
    imagecopyresampled($new, $src, 0, 0, 0, 0, $w, $h, $width, $height);
    imagewebp($new, $dest, 100);
    imagedestroy($new);
    imagedestroy($src);
}

function create_placeholder_icon($appName, $path, $size, $round = false)
{
    $im = imagecreatetruecolor($size, $size);
    $hash = md5($appName);
    $bg = imagecolorallocate($im, hexdec(substr($hash, 0, 2)), hexdec(substr($hash, 2, 2)), hexdec(substr($hash, 4, 2)));
    $fg = imagecolorallocate($im, 255, 255, 255);

    if ($round) {
        $trans = imagecolorallocatealpha($im, 0, 0, 0, 127);
        imagefill($im, 0, 0, $trans);
        imagesavealpha($im, true);
        imagefilledellipse($im, $size / 2, $size / 2, $size, $size, $bg);
    } else {
        imagefill($im, 0, 0, $bg);
    }

    $initials = strtoupper(substr($appName, 0, 2));
    $fontSize = 5;
    $x = ($size - (strlen($initials) * imagefontwidth($fontSize))) / 2;
    $y = ($size - imagefontheight($fontSize)) / 2;
    imagestring($im, $fontSize, (int)$x, (int)$y, $initials, $fg);
    imagewebp($im, $path, 100);
    imagedestroy($im);
}

function create_placeholder_splash($appName, $path)
{
    $width = 1080;
    $height = 1920;
    $im = imagecreatetruecolor($width, $height);
    $hash = md5($appName);
    $bg = imagecolorallocate($im, hexdec(substr($hash, 0, 2)), hexdec(substr($hash, 2, 2)), hexdec(substr($hash, 4, 2)));
    $fg = imagecolorallocate($im, 255, 255, 255);
    imagefill($im, 0, 0, $bg);

    $fontSize = 5;
    $tempW = (strlen($appName) * imagefontwidth($fontSize)) + 4;
    $tempH = imagefontheight($fontSize) + 4;
    $tempIm = imagecreatetruecolor($tempW, $tempH);
    $tempBg = imagecolorallocate($tempIm, hexdec(substr($hash, 0, 2)), hexdec(substr($hash, 2, 2)), hexdec(substr($hash, 4, 2)));
    $tempFg = imagecolorallocate($tempIm, 255, 255, 255);
    imagefill($tempIm, 0, 0, $tempBg);

    imagestring($tempIm, $fontSize, ($tempW - (strlen($appName) * imagefontwidth($fontSize))) / 2, ($tempH - imagefontheight($fontSize)) / 2, $appName, $tempFg);

    $targetW = (int)($width * 0.8);
    $scale = $targetW / $tempW;
    $targetH = (int)($tempH * $scale);

    if ($targetH > $height * 0.5) {
        $targetH = (int)($height * 0.5);
        $targetW = (int)($tempW * ($targetH / $tempH));
    }

    imagecopyresampled($im, $tempIm, (int)(($width - $targetW) / 2), (int)(($height - $targetH) / 2), 0, 0, $targetW, $targetH, $tempW, $tempH);
    imagedestroy($tempIm);
    imagewebp($im, $path, 100);
    imagedestroy($im);
}
