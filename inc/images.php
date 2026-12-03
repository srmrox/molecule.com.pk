<?php
// Image upload handling: checks the file, then re-encodes it with GD.
// Re-encoding drops anything hidden in the file and makes web-sized copies.
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

const MAX_UPLOAD_BYTES = 15 * 1024 * 1024;
const GALLERY_WIDTHS = [480, 960, 1600];

function upload_error_text(int $code): string
{
    return match ($code) {
        UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'The file is too large.',
        UPLOAD_ERR_PARTIAL => 'The upload did not finish. Try again.',
        UPLOAD_ERR_NO_FILE => 'No file was chosen.',
        default => 'The upload failed (code ' . $code . ').',
    };
}

/** Normalise $_FILES['x'] with multiple files into a simple list. */
function uploaded_files(string $field): array
{
    if (empty($_FILES[$field])) {
        return [];
    }
    $f = $_FILES[$field];
    if (!is_array($f['name'])) {
        return [$f];
    }
    $out = [];
    foreach ($f['name'] as $i => $name) {
        $out[] = [
            'name' => $name, 'type' => $f['type'][$i], 'tmp_name' => $f['tmp_name'][$i],
            'error' => $f['error'][$i], 'size' => $f['size'][$i],
        ];
    }
    return $out;
}

/** Open an uploaded image as a GD image. Throws with a readable message. */
function open_upload(array $file): GdImage
{
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException(upload_error_text((int) $file['error']));
    }
    if ($file['size'] > MAX_UPLOAD_BYTES) {
        throw new RuntimeException('The file is larger than 15 MB.');
    }
    if (!is_uploaded_file($file['tmp_name'])) {
        throw new RuntimeException('Invalid upload.');
    }
    $info = @getimagesize($file['tmp_name']);
    $mime = $info['mime'] ?? '';
    $img = match ($mime) {
        'image/jpeg' => @imagecreatefromjpeg($file['tmp_name']),
        'image/png'  => @imagecreatefrompng($file['tmp_name']),
        'image/webp' => @imagecreatefromwebp($file['tmp_name']),
        'image/gif'  => @imagecreatefromgif($file['tmp_name']),
        default => false,
    };
    if (!$img) {
        throw new RuntimeException('"' . $file['name'] . '" is not a JPG, PNG, WebP or GIF image.');
    }
    if ($mime === 'image/jpeg') {
        $img = fix_orientation($img, $file['tmp_name']);
    }
    if (!imageistruecolor($img)) {
        imagepalettetotruecolor($img);
    }
    imagealphablending($img, false);
    imagesavealpha($img, true);
    return $img;
}

/** Phone photos store rotation in EXIF; apply it so the photo is upright. */
function fix_orientation(GdImage $img, string $path): GdImage
{
    if (!function_exists('exif_read_data')) {
        return $img;
    }
    $exif = @exif_read_data($path);
    $o = (int) ($exif['Orientation'] ?? 1);
    $rotated = match ($o) {
        3 => imagerotate($img, 180, 0),
        6 => imagerotate($img, -90, 0),
        8 => imagerotate($img, 90, 0),
        default => null,
    };
    return $rotated ?: $img;
}

function resize_to_width(GdImage $src, int $width): GdImage
{
    $w = imagesx($src);
    $h = imagesy($src);
    if ($width >= $w) {
        return $src;
    }
    $nh = (int) round($h * $width / $w);
    $dst = imagecreatetruecolor($width, $nh);
    imagealphablending($dst, false);
    imagesavealpha($dst, true);
    imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 0, 0, 0, 127));
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $width, $nh, $w, $h);
    return $dst;
}

function upload_dir(string $sub): string
{
    $dir = UPLOAD_DIR . '/' . $sub;
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        throw new RuntimeException('Could not create the uploads folder. Check folder permissions.');
    }
    return $dir;
}

/** Save a logo (keeps transparency) at most 600px wide. Returns its URL path. */
function save_logo_upload(array $file, string $prefix): string
{
    $img = open_upload($file);
    $img = resize_to_width($img, 600);
    $name = slugify($prefix) . '-' . bin2hex(random_bytes(4)) . '.webp';
    $dir = upload_dir('logos');
    if (!imagewebp($img, $dir . '/' . $name, 90)) {
        throw new RuntimeException('Could not save the logo.');
    }
    return UPLOAD_URL . '/logos/' . $name;
}

/** Save a gallery photo in several widths. Returns a gallery item. */
function save_gallery_upload(array $file): array
{
    $img = open_upload($file);
    $w = imagesx($img);
    $h = imagesy($img);
    $id = 'photo-' . date('Ymd') . '-' . bin2hex(random_bytes(4));
    $dir = upload_dir('gallery');

    $widths = array_values(array_filter(GALLERY_WIDTHS, fn($x) => $x < $w));
    $widths[] = min($w, max(GALLERY_WIDTHS));
    $widths = array_values(array_unique($widths));

    $variants = [];
    foreach ($widths as $vw) {
        $copy = resize_to_width($img, $vw);
        $file_name = $id . '-' . $vw . '.webp';
        if (!imagewebp($copy, $dir . '/' . $file_name, 80)) {
            throw new RuntimeException('Could not save the photo.');
        }
        $variants[] = ['src' => UPLOAD_URL . '/gallery/' . $file_name, 'w' => $vw];
    }
    $last = end($variants);
    return [
        'id'       => $id,
        'variants' => $variants,
        'width'    => $last['w'],
        'height'   => (int) round($h * $last['w'] / $w),
        'alt'      => '',
        'caption'  => '',
        'featured' => false,
        'visible'  => true,
    ];
}

/** Delete files under uploads/ only (never the bundled assets). */
function delete_upload(string $url): void
{
    if (!str_starts_with($url, UPLOAD_URL . '/') || str_contains($url, '..')) {
        return;
    }
    $path = APP_ROOT . '/' . $url;
    if (is_file($path)) {
        @unlink($path);
    }
}
