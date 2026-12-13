<?php
/**
 * Image uploads: validate, resize, re-encode to WebP.
 * Re-encoding through GD drops anything that isn't pixels (EXIF,
 * embedded payloads), so only real images ever reach /uploads.
 */

declare(strict_types=1);

const UPLOAD_MAX_BYTES = 15 * 1024 * 1024;
const UPLOAD_MAX_WIDTH = 1600;
const UPLOAD_QUALITY = 80;

/**
 * @return string Path from site root, e.g. "uploads/2026/12/ab12cd34.webp"
 * @throws RuntimeException with a user-facing message
 */
function store_uploaded_image(array $file): string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException(match ($file['error'] ?? null) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'File is too large.',
            UPLOAD_ERR_NO_FILE => 'No file was uploaded.',
            default => 'Upload failed. Please try again.',
        });
    }
    if ($file['size'] > UPLOAD_MAX_BYTES) {
        throw new RuntimeException('File is too large (max 15 MB).');
    }
    if (!is_uploaded_file($file['tmp_name'])) {
        throw new RuntimeException('Invalid upload.');
    }

    $info = @getimagesize($file['tmp_name']);
    $mime = $info['mime'] ?? '';
    $loaders = [
        'image/jpeg' => 'imagecreatefromjpeg',
        'image/png' => 'imagecreatefrompng',
        'image/webp' => 'imagecreatefromwebp',
        'image/gif' => 'imagecreatefromgif',
    ];
    if (!isset($loaders[$mime])) {
        throw new RuntimeException('Only JPG, PNG, WebP or GIF images are allowed.');
    }

    $source = @$loaders[$mime]($file['tmp_name']);
    if (!$source) {
        throw new RuntimeException('Could not read this image.');
    }

    if ($mime === 'image/jpeg') {
        $source = apply_exif_orientation($source, $file['tmp_name']);
    }

    $width = imagesx($source);
    $height = imagesy($source);
    if ($width > UPLOAD_MAX_WIDTH) {
        $newHeight = (int) round($height * UPLOAD_MAX_WIDTH / $width);
        $resized = imagecreatetruecolor(UPLOAD_MAX_WIDTH, $newHeight);
        imagealphablending($resized, false);
        imagesavealpha($resized, true);
        imagecopyresampled($resized, $source, 0, 0, 0, 0, UPLOAD_MAX_WIDTH, $newHeight, $width, $height);
        imagedestroy($source);
        $source = $resized;
    } else {
        imagepalettetotruecolor($source);
        imagesavealpha($source, true);
    }

    $relativeDir = 'uploads/' . date('Y/m');
    $absoluteDir = SITE_ROOT . '/' . $relativeDir;
    if (!is_dir($absoluteDir) && !mkdir($absoluteDir, 0755, true) && !is_dir($absoluteDir)) {
        throw new RuntimeException('Upload folder is not writable.');
    }

    $name = bin2hex(random_bytes(8)) . '.webp';
    if (!imagewebp($source, $absoluteDir . '/' . $name, UPLOAD_QUALITY)) {
        throw new RuntimeException('Could not save the image.');
    }
    imagedestroy($source);

    return $relativeDir . '/' . $name;
}

function apply_exif_orientation(GdImage $image, string $path): GdImage
{
    if (!function_exists('exif_read_data')) {
        return $image;
    }
    $exif = @exif_read_data($path);
    $angle = match ((int) ($exif['Orientation'] ?? 1)) {
        3 => 180,
        6 => -90,
        8 => 90,
        default => 0,
    };
    if ($angle === 0) {
        return $image;
    }
    $rotated = imagerotate($image, $angle, 0);
    return $rotated ?: $image;
}
