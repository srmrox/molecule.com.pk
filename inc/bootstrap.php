<?php
// Shared helpers for the public page and the admin panel.
declare(strict_types=1);

const APP_ROOT    = __DIR__ . '/..';
const SEED_FILE   = APP_ROOT . '/data/seed.json';
const STORAGE_DIR = APP_ROOT . '/storage';
const CONTENT_FILE = STORAGE_DIR . '/content.json';
const ADMIN_FILE   = STORAGE_DIR . '/admin.json';
const THROTTLE_FILE = STORAGE_DIR . '/login-attempts.json';
const UPLOAD_DIR  = APP_ROOT . '/uploads';
const UPLOAD_URL  = 'uploads';

/** HTML-escape. */
function e(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Escape text and keep line breaks. */
function e_br(?string $s): string
{
    return nl2br(e($s), false);
}

function ensure_storage(): void
{
    if (!is_dir(STORAGE_DIR)) {
        mkdir(STORAGE_DIR, 0750, true);
    }
    $ht = STORAGE_DIR . '/.htaccess';
    if (!is_file($ht)) {
        file_put_contents($ht, "Require all denied\n");
    }
}

function read_json(string $file): ?array
{
    if (!is_file($file)) {
        return null;
    }
    $fh = fopen($file, 'rb');
    if (!$fh) {
        return null;
    }
    flock($fh, LOCK_SH);
    $raw = stream_get_contents($fh);
    flock($fh, LOCK_UN);
    fclose($fh);
    $data = json_decode((string) $raw, true);
    return is_array($data) ? $data : null;
}

/** Atomic write: temp file + rename, so a crash never leaves half a file. */
function write_json(string $file, array $data): void
{
    ensure_storage();
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    if ($json === false) {
        throw new RuntimeException('Could not encode data.');
    }
    $tmp = $file . '.' . bin2hex(random_bytes(4)) . '.tmp';
    if (file_put_contents($tmp, $json, LOCK_EX) === false) {
        throw new RuntimeException('Could not write ' . basename($file) . '. Check folder permissions.');
    }
    rename($tmp, $file);
}

/** Site content: the saved copy if it exists, otherwise the seed from the repo. */
function load_content(): array
{
    $data = read_json(CONTENT_FILE) ?? read_json(SEED_FILE);
    if (!$data) {
        $data = [];
    }
    $data += ['providers' => [], 'partners' => [], 'gallery' => []];
    return $data;
}

function save_content(array $data): void
{
    // Keep a single backup of the previous version.
    if (is_file(CONTENT_FILE)) {
        @copy(CONTENT_FILE, STORAGE_DIR . '/content.backup.json');
    }
    write_json(CONTENT_FILE, $data);
}

/** "#AABBCC" -> "170,187,204" */
function hex_to_rgb(string $hex): string
{
    $hex = ltrim($hex, '#');
    if (strlen($hex) === 3) {
        $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
    }
    if (!preg_match('/^[0-9a-fA-F]{6}$/', $hex)) {
        return '0,0,0';
    }
    return hexdec(substr($hex, 0, 2)) . ',' . hexdec(substr($hex, 2, 2)) . ',' . hexdec(substr($hex, 4, 2));
}

function valid_hex(string $c, string $fallback): string
{
    return preg_match('/^#[0-9a-fA-F]{6}$/', $c) ? strtoupper($c) : $fallback;
}

function slugify(string $s): string
{
    $s = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $s), '-'));
    return $s !== '' ? $s : 'item';
}

function unique_id(string $base, array $list): string
{
    $ids = array_column($list, 'id');
    $id = slugify($base);
    $n = 2;
    $try = $id;
    while (in_array($try, $ids, true)) {
        $try = $id . '-' . $n++;
    }
    return $try;
}

/** Group partners that share the same role, keeping their order. */
function partner_groups(array $partners): array
{
    $groups = [];
    foreach ($partners as $p) {
        if (isset($p['visible']) && !$p['visible']) {
            continue;
        }
        $role = $p['role'] ?? '';
        $last = count($groups) - 1;
        if ($last >= 0 && $groups[$last]['role'] === $role) {
            $groups[$last]['items'][] = $p;
        } else {
            $groups[] = ['role' => $role, 'items' => [$p]];
        }
    }
    return $groups;
}

/** Layout class for a gallery tile, based on the photo's shape. */
function gallery_shape(array $g): string
{
    if (!empty($g['featured'])) {
        return 'is-featured';
    }
    $w = (int) ($g['width'] ?? 1);
    $h = max(1, (int) ($g['height'] ?? 1));
    $r = $w / $h;
    if ($r < 0.85) {
        return 'is-tall';
    }
    if ($r > 1.4) {
        return 'is-wide';
    }
    return 'is-normal';
}

function gallery_srcset(array $g): string
{
    $parts = [];
    foreach ($g['variants'] ?? [] as $v) {
        $parts[] = $v['src'] . ' ' . (int) $v['w'] . 'w';
    }
    return implode(', ', $parts);
}

function gallery_largest(array $g): string
{
    $v = $g['variants'] ?? [];
    return $v ? $v[count($v) - 1]['src'] : '';
}

function gallery_smallest(array $g): string
{
    $v = $g['variants'] ?? [];
    return $v ? $v[0]['src'] : '';
}
