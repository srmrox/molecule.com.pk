<?php
// All admin changes go through this file (POST only, login + CSRF checked).
declare(strict_types=1);
require __DIR__ . '/../inc/admin_layout.php';
require __DIR__ . '/../inc/images.php';

require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}
// A too-large upload empties $_POST, so the CSRF check would fail with an unclear message.
if (empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    flash('The upload was too large for the server. Try fewer or smaller photos.', 'error');
    redirect('index.php?view=gallery');
}
check_csrf();

const LISTS = ['providers', 'partners', 'gallery'];

$do = (string) ($_POST['do'] ?? '');
$content = load_content();

function post(string $key, int $max = 2000): string
{
    $v = trim(str_replace("\r\n", "\n", (string) ($_POST[$key] ?? '')));
    return mb_substr($v, 0, $max);
}

function index_of(array $list, string $id): int
{
    foreach ($list as $i => $item) {
        if (($item['id'] ?? '') === $id) {
            return $i;
        }
    }
    return -1;
}

function list_name(): string
{
    $l = (string) ($_POST['list'] ?? '');
    if (!in_array($l, LISTS, true)) {
        http_response_code(400);
        exit('Unknown list.');
    }
    return $l;
}

try {
    switch ($do) {

    case 'move':
        $l = list_name();
        $i = index_of($content[$l], (string) $_POST['id']);
        $j = ($_POST['dir'] ?? '') === 'up' ? $i - 1 : $i + 1;
        if ($i >= 0 && $j >= 0 && $j < count($content[$l])) {
            [$content[$l][$i], $content[$l][$j]] = [$content[$l][$j], $content[$l][$i]];
            save_content($content);
        }
        redirect('index.php?view=' . $l);

    case 'toggle':
        $l = list_name();
        $i = index_of($content[$l], (string) $_POST['id']);
        if ($i >= 0) {
            $content[$l][$i]['visible'] = !($content[$l][$i]['visible'] ?? true);
            save_content($content);
            flash(($content[$l][$i]['name'] ?? 'Item') . ($content[$l][$i]['visible'] ? ' is shown on the site.' : ' is hidden from the site.'));
        }
        redirect('index.php?view=' . $l);

    case 'delete':
        $l = list_name();
        $i = index_of($content[$l], (string) $_POST['id']);
        if ($i >= 0) {
            $item = $content[$l][$i];
            array_splice($content[$l], $i, 1);
            save_content($content);
            if ($l === 'gallery') {
                foreach ($item['variants'] ?? [] as $v) {
                    delete_upload($v['src']);
                }
            } elseif (!empty($item['logo'])) {
                delete_upload($item['logo']);
            }
            flash(($item['name'] ?? 'The photo') . ' was deleted.');
        }
        redirect('index.php?view=' . $l);

    case 'save_provider':
        $id = (string) ($_POST['id'] ?? '');
        $i = $id === '' ? -1 : index_of($content['providers'], $id);
        if ($id !== '' && $i < 0) {
            throw new RuntimeException('That provider no longer exists.');
        }
        $old = $i >= 0 ? $content['providers'][$i] : [];
        $name = post('name', 120);
        if ($name === '') {
            throw new RuntimeException('Enter a name.');
        }

        $items = [];
        $titles = (array) ($_POST['item_title'] ?? []);
        foreach ($titles as $k => $t) {
            $t = mb_substr(trim((string) $t), 0, 120);
            $price = mb_substr(trim((string) ($_POST['item_price'][$k] ?? '')), 0, 60);
            $desc = mb_substr(trim(str_replace("\r\n", "\n", (string) ($_POST['item_desc'][$k] ?? ''))), 0, 1000);
            if ($t === '' && $price === '' && $desc === '') {
                continue;
            }
            $items[] = ['title' => $t, 'price' => $price, 'description' => $desc];
        }

        $logo = $old['logo'] ?? '';
        if (!empty($_POST['remove_logo'])) {
            delete_upload($logo);
            $logo = '';
        }
        $upload = uploaded_files('logo')[0] ?? null;
        if ($upload && $upload['error'] !== UPLOAD_ERR_NO_FILE) {
            $new = save_logo_upload($upload, $name);
            delete_upload($logo);
            $logo = $new;
        }

        $p = [
            'id'          => $old['id'] ?? unique_id($name, $content['providers']),
            'name'        => $name,
            'tag'         => post('tag', 120),
            'subtitle'    => post('subtitle', 160),
            'description' => post('description', 2000),
            'logo'        => $logo,
            'wide'        => !empty($_POST['wide']),
            'visible'     => !empty($_POST['visible']),
            'colors'      => [
                'bg'        => valid_hex(post('bg', 7), '#ECECEC'),
                'bg_hover'  => valid_hex(post('bg_hover', 7), '#DADADA'),
                'ink'       => valid_hex(post('ink', 7), '#000000'),
                'ink_alpha' => max(0.5, min(1.0, round((float) ($_POST['ink_alpha'] ?? 0.85), 2))),
            ],
            'subtitle_size' => max(12, min(30, (int) ($_POST['subtitle_size'] ?? 22))),
            'logo_height'   => max(40, min(200, (int) ($_POST['logo_height'] ?? 100))),
            'items'         => $items,
        ];
        if ($i >= 0) {
            $content['providers'][$i] = $p;
        } else {
            $content['providers'][] = $p;
        }
        save_content($content);
        flash($name . ($i >= 0 ? ' was saved.' : ' was added at the end of the list.'));
        redirect('index.php?view=providers');

    case 'save_partner':
        $id = (string) ($_POST['id'] ?? '');
        $i = $id === '' ? -1 : index_of($content['partners'], $id);
        $old = $i >= 0 ? $content['partners'][$i] : [];
        $name = post('name', 120);
        $role = post('role', 60);
        $url = post('url', 300);
        if ($name === '' || $role === '') {
            throw new RuntimeException('Enter a name and a label.');
        }
        if ($url !== '' && !preg_match('#^https?://#i', $url)) {
            throw new RuntimeException('The website must start with http:// or https://');
        }
        $logo = $old['logo'] ?? '';
        $upload = uploaded_files('logo')[0] ?? null;
        if ($upload && $upload['error'] !== UPLOAD_ERR_NO_FILE) {
            $new = save_logo_upload($upload, $name);
            delete_upload($logo);
            $logo = $new;
        }
        if ($logo === '') {
            throw new RuntimeException('Choose a logo for the partner.');
        }
        $p = [
            'id'      => $old['id'] ?? unique_id($name, $content['partners']),
            'name'    => $name,
            'role'    => $role,
            'logo'    => $logo,
            'url'     => $url,
            'visible' => $old['visible'] ?? true,
        ];
        if ($i >= 0) {
            $content['partners'][$i] = $p;
        } else {
            $content['partners'][] = $p;
        }
        save_content($content);
        flash($name . ' was saved.');
        redirect('index.php?view=partners');

    case 'upload_gallery':
        $added = 0;
        $errors = [];
        foreach (uploaded_files('photos') as $f) {
            if ($f['error'] === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            try {
                $content['gallery'][] = save_gallery_upload($f);
                $added++;
            } catch (Throwable $t) {
                $errors[] = $t->getMessage();
            }
        }
        if ($added) {
            save_content($content);
            flash($added . ' photo' . ($added === 1 ? ' was' : 's were') . ' added. Add a description to each one for screen readers.');
        }
        foreach ($errors as $err) {
            flash($err, 'error');
        }
        redirect('index.php?view=gallery');

    case 'save_photo':
        $i = index_of($content['gallery'], (string) ($_POST['id'] ?? ''));
        if ($i >= 0) {
            $content['gallery'][$i]['alt'] = post('alt', 200);
            $content['gallery'][$i]['caption'] = post('caption', 200);
            $content['gallery'][$i]['featured'] = !empty($_POST['featured']);
            $content['gallery'][$i]['visible'] = !empty($_POST['visible']);
            save_content($content);
            flash('Photo saved.');
        }
        redirect('index.php?view=gallery');

    case 'change_password':
        $acct = admin_account();
        if (!$acct || !password_verify((string) ($_POST['current'] ?? ''), $acct['password_hash'])) {
            throw new RuntimeException('The current password is wrong.');
        }
        $problem = password_problem((string) ($_POST['password'] ?? ''), (string) ($_POST['confirm'] ?? ''));
        if ($problem) {
            throw new RuntimeException($problem);
        }
        set_admin_password($acct['username'], (string) $_POST['password']);
        session_regenerate_id(true);
        flash('Your password was changed.');
        redirect('index.php?view=account');

    default:
        redirect('index.php');
    }
} catch (Throwable $t) {
    flash($t->getMessage(), 'error');
    $back = $_SERVER['HTTP_REFERER'] ?? 'index.php';
    // Only go back to our own admin pages.
    $host = parse_url($back, PHP_URL_HOST);
    $same = $host === null || $host === ($_SERVER['HTTP_HOST'] ?? '');
    redirect($same && str_contains($back, '/admin/') ? $back : 'index.php');
}
