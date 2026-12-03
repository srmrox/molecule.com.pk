<?php
// Admin panel pages. Changes are saved by action.php.
declare(strict_types=1);
require __DIR__ . '/../inc/admin_layout.php';

require_login();

$content = load_content();
$view = (string) ($_GET['view'] ?? 'providers');
$id = (string) ($_GET['id'] ?? '');

/** Logo paths are relative to the site root; the admin lives one folder down. */
function asset(string $path): string
{
    return preg_match('#^(https?:)?//#', $path) ? $path : '../' . ltrim($path, '/');
}

function find_by_id(array $list, string $id): ?array
{
    foreach ($list as $item) {
        if (($item['id'] ?? '') === $id) {
            return $item;
        }
    }
    return null;
}

switch ($view) {

// ---------------------------------------------------------------- Providers
case 'providers':
    $list = $content['providers'];
    admin_header('Service providers', 'providers');
    ?>
    <div class="page-head">
      <div>
        <h1>Service providers</h1>
        <p class="muted"><?= count($list) ?> providers. These are the cards on the home page, in this order.</p>
      </div>
      <a class="btn" href="index.php?view=provider">+ Add provider</a>
    </div>
    <ul class="rows">
<?php foreach ($list as $i => $p): ?>
      <li class="row<?= ($p['visible'] ?? true) ? '' : ' is-hidden' ?>">
        <span class="row__swatch" style="background:<?= e($p['colors']['bg'] ?? '#eee') ?>">
<?php if (!empty($p['logo'])): ?><img src="<?= e(asset($p['logo'])) ?>" alt=""><?php endif; ?>
        </span>
        <span class="row__main">
          <a class="row__title" href="index.php?view=provider&amp;id=<?= e($p['id']) ?>"><?= e($p['name']) ?></a>
          <span class="muted"><?= e($p['subtitle'] ?? '') ?> · <?= count($p['items'] ?? []) ?> price item<?= count($p['items'] ?? []) === 1 ? '' : 's' ?><?= ($p['visible'] ?? true) ? '' : ' · <strong>hidden</strong>' ?></span>
        </span>
        <span class="row__actions">
          <?= action_button('move', ['list' => 'providers', 'id' => $p['id'], 'dir' => 'up'], '↑', '', '', 'Move up') ?>
          <?= action_button('move', ['list' => 'providers', 'id' => $p['id'], 'dir' => 'down'], '↓', '', '', 'Move down') ?>
          <?= action_button('toggle', ['list' => 'providers', 'id' => $p['id']], ($p['visible'] ?? true) ? 'Hide' : 'Show') ?>
          <a class="btn-sm" href="index.php?view=provider&amp;id=<?= e($p['id']) ?>">Edit</a>
          <?= action_button('delete', ['list' => 'providers', 'id' => $p['id']], 'Delete', 'danger', 'Delete ' . $p['name'] . '? This cannot be undone.') ?>
        </span>
      </li>
<?php endforeach; ?>
    </ul>
<?php if (!$list): ?><p class="empty">No providers yet.</p><?php endif; ?>
    <?php
    admin_footer();
    break;

// ---------------------------------------------------------------- One provider
case 'provider':
    $isNew = $id === '';
    $p = $isNew ? [
        'id' => '', 'name' => '', 'tag' => '', 'subtitle' => '', 'description' => '', 'logo' => '',
        'wide' => false, 'visible' => true,
        'colors' => ['bg' => '#ECECEC', 'bg_hover' => '#DADADA', 'ink' => '#000000', 'ink_alpha' => 0.85],
        'subtitle_size' => 22, 'logo_height' => 100,
        'items' => [['title' => '', 'price' => '', 'description' => '']],
    ] : find_by_id($content['providers'], $id);
    if (!$p) {
        flash('That provider no longer exists.', 'error');
        redirect('index.php?view=providers');
    }
    $c = $p['colors'];
    admin_header($isNew ? 'Add provider' : 'Edit ' . $p['name'], 'providers', true, true);
    ?>
    <p class="crumbs"><a href="index.php?view=providers">← Service providers</a></p>
    <h1><?= $isNew ? 'Add a service provider' : 'Edit ' . e($p['name']) ?></h1>
    <form method="post" action="action.php" enctype="multipart/form-data" class="editor" id="provider-form">
      <?= csrf_field() ?>
      <input type="hidden" name="do" value="save_provider">
      <input type="hidden" name="id" value="<?= e($p['id']) ?>">

      <div class="editor__fields">
        <fieldset class="card">
          <legend>Details</legend>
          <label>Name <input name="name" value="<?= e($p['name']) ?>" required maxlength="120" data-preview="name"></label>
          <label>Tag line under the name <small>(optional)</small><input name="tag" value="<?= e($p['tag'] ?? '') ?>" maxlength="120" data-preview="tag"></label>
          <label>Subtitle <input name="subtitle" value="<?= e($p['subtitle'] ?? '') ?>" maxlength="160" data-preview="subtitle"></label>
          <label>Description <textarea name="description" rows="5" maxlength="2000" data-preview="description"><?= e($p['description'] ?? '') ?></textarea></label>
          <div class="grid-2">
            <label class="check"><input type="checkbox" name="visible" value="1"<?= ($p['visible'] ?? true) ? ' checked' : '' ?>> Show on the site</label>
            <label class="check"><input type="checkbox" name="wide" value="1"<?= !empty($p['wide']) ? ' checked' : '' ?>> Wide card (two columns)</label>
          </div>
        </fieldset>

        <fieldset class="card">
          <legend>Logo</legend>
          <div class="logo-field">
            <img class="logo-field__img" src="<?= $p['logo'] ? e(asset($p['logo'])) : '' ?>" alt="" <?= $p['logo'] ? '' : 'hidden' ?>>
            <label>Upload a new logo <small>(PNG, JPG, WebP or GIF; transparent PNG looks best)</small>
              <input type="file" name="logo" accept="image/png,image/jpeg,image/webp,image/gif" data-preview="logo">
            </label>
          </div>
<?php if ($p['logo']): ?>
          <label class="check"><input type="checkbox" name="remove_logo" value="1"> Remove the logo</label>
<?php endif; ?>
          <label>Logo height on the card: <output id="logo-h-out"><?= (int) $p['logo_height'] ?></output> px
            <input type="range" name="logo_height" min="40" max="200" step="5" value="<?= (int) $p['logo_height'] ?>" data-preview="logo_height" data-out="logo-h-out">
          </label>
        </fieldset>

        <fieldset class="card">
          <legend>Colours</legend>
          <div class="grid-3">
            <label>Card <input type="color" name="bg" value="<?= e($c['bg']) ?>" data-preview="bg"></label>
            <label>Card on hover <input type="color" name="bg_hover" value="<?= e($c['bg_hover']) ?>" data-preview="bg_hover"></label>
            <label>Text <input type="color" name="ink" value="<?= e($c['ink']) ?>" data-preview="ink"></label>
          </div>
          <label>Text strength: <output id="ink-a-out"><?= e((string) $c['ink_alpha']) ?></output>
            <input type="range" name="ink_alpha" min="0.5" max="1" step="0.01" value="<?= e((string) $c['ink_alpha']) ?>" data-preview="ink_alpha" data-out="ink-a-out">
          </label>
          <label>Subtitle size: <output id="sub-out"><?= (int) $p['subtitle_size'] ?></output> px
            <input type="range" name="subtitle_size" min="12" max="30" value="<?= (int) $p['subtitle_size'] ?>" data-preview="subtitle_size" data-out="sub-out">
          </label>
        </fieldset>

        <fieldset class="card">
          <legend>Prices</legend>
          <ol class="items" id="items">
<?php foreach (($p['items'] ?: [['title' => '', 'price' => '', 'description' => '']]) as $it): ?>
            <li class="item">
              <div class="grid-2">
                <label>Service <input name="item_title[]" value="<?= e($it['title']) ?>" maxlength="120"></label>
                <label>Price <input name="item_price[]" value="<?= e($it['price']) ?>" maxlength="60"></label>
              </div>
              <label>Details <small>(optional)</small><textarea name="item_desc[]" rows="2" maxlength="1000"><?= e($it['description']) ?></textarea></label>
              <div class="item__tools">
                <button type="button" class="btn-sm" data-item="up" aria-label="Move up">↑</button>
                <button type="button" class="btn-sm" data-item="down" aria-label="Move down">↓</button>
                <button type="button" class="btn-sm danger" data-item="remove">Remove</button>
              </div>
            </li>
<?php endforeach; ?>
          </ol>
          <button type="button" class="btn btn--ghost" id="add-item">+ Add price</button>
          <p class="muted small">Empty rows are ignored when you save.</p>
        </fieldset>
      </div>

      <aside class="editor__preview">
        <p class="muted small">Live preview</p>
        <div class="preview-wrap">
          <article class="sp-card" id="preview" style="--bg:<?= e($c['bg']) ?>;--bg-hover:<?= e($c['bg_hover']) ?>;--ink:<?= e(hex_to_rgb($c['ink'])) ?>;--ink-a:<?= e((string) $c['ink_alpha']) ?>;--sub-size:<?= (int) $p['subtitle_size'] ?>px;--logo-h:<?= (int) $p['logo_height'] ?>px">
            <img class="sp-card__logo" src="<?= $p['logo'] ? e(asset($p['logo'])) : '' ?>" alt="" <?= $p['logo'] ? '' : 'hidden' ?>>
            <h3 class="sp-card__title"><span data-show="name"><?= e($p['name']) ?></span><br data-show="tagbr"><span class="sp-card__tag" data-show="tag"><?= e($p['tag'] ?? '') ?></span></h3>
            <p class="sp-card__subtitle" data-show="subtitle"><?= e($p['subtitle'] ?? '') ?></p>
            <div class="sp-card__text"><p data-show="description"><?= e_br($p['description'] ?? '') ?></p></div>
            <ul class="price-list" data-show="items"></ul>
          </article>
        </div>
        <div class="editor__save">
          <button class="btn" type="submit"><?= $isNew ? 'Add provider' : 'Save changes' ?></button>
          <a class="btn btn--ghost" href="index.php?view=providers">Cancel</a>
        </div>
      </aside>
    </form>
    <template id="item-template">
      <li class="item">
        <div class="grid-2">
          <label>Service <input name="item_title[]" maxlength="120"></label>
          <label>Price <input name="item_price[]" maxlength="60"></label>
        </div>
        <label>Details <small>(optional)</small><textarea name="item_desc[]" rows="2" maxlength="1000"></textarea></label>
        <div class="item__tools">
          <button type="button" class="btn-sm" data-item="up" aria-label="Move up">↑</button>
          <button type="button" class="btn-sm" data-item="down" aria-label="Move down">↓</button>
          <button type="button" class="btn-sm danger" data-item="remove">Remove</button>
        </div>
      </li>
    </template>
    <?php
    admin_footer();
    break;

// ---------------------------------------------------------------- Partners
case 'partners':
    $list = $content['partners'];
    $edit = $id !== '' ? find_by_id($list, $id) : null;
    $roles = array_values(array_unique(array_merge(['A project of', 'In collaboration with', 'Part of'], array_column($list, 'role'))));
    admin_header('Partners', 'partners');
    ?>
    <div class="page-head">
      <div>
        <h1>Partners</h1>
        <p class="muted">The logos under the Molecule title. Partners with the same label next to each other show as one group.</p>
      </div>
    </div>
    <ul class="rows">
<?php foreach ($list as $p): ?>
      <li class="row<?= ($p['visible'] ?? true) ? '' : ' is-hidden' ?>">
        <span class="row__swatch row__swatch--logo"><?php if (!empty($p['logo'])): ?><img src="<?= e(asset($p['logo'])) ?>" alt=""><?php endif; ?></span>
        <span class="row__main">
          <a class="row__title" href="index.php?view=partners&amp;id=<?= e($p['id']) ?>#partner-form"><?= e($p['name']) ?></a>
          <span class="muted"><?= e($p['role']) ?><?= ($p['visible'] ?? true) ? '' : ' · <strong>hidden</strong>' ?></span>
        </span>
        <span class="row__actions">
          <?= action_button('move', ['list' => 'partners', 'id' => $p['id'], 'dir' => 'up'], '↑', '', '', 'Move up') ?>
          <?= action_button('move', ['list' => 'partners', 'id' => $p['id'], 'dir' => 'down'], '↓', '', '', 'Move down') ?>
          <?= action_button('toggle', ['list' => 'partners', 'id' => $p['id']], ($p['visible'] ?? true) ? 'Hide' : 'Show') ?>
          <a class="btn-sm" href="index.php?view=partners&amp;id=<?= e($p['id']) ?>#partner-form">Edit</a>
          <?= action_button('delete', ['list' => 'partners', 'id' => $p['id']], 'Delete', 'danger', 'Delete ' . $p['name'] . '? This cannot be undone.') ?>
        </span>
      </li>
<?php endforeach; ?>
    </ul>

    <form method="post" action="action.php" enctype="multipart/form-data" class="card stack" id="partner-form">
      <h2><?= $edit ? 'Edit ' . e($edit['name']) : 'Add a partner' ?></h2>
      <?= csrf_field() ?>
      <input type="hidden" name="do" value="save_partner">
      <input type="hidden" name="id" value="<?= e($edit['id'] ?? '') ?>">
      <div class="grid-2">
        <label>Name <input name="name" value="<?= e($edit['name'] ?? '') ?>" required maxlength="120"></label>
        <label>Label <input name="role" value="<?= e($edit['role'] ?? 'Part of') ?>" required maxlength="60" list="roles"></label>
      </div>
      <datalist id="roles"><?php foreach ($roles as $r): ?><option value="<?= e($r) ?>"><?php endforeach; ?></datalist>
      <label>Website <small>(optional, makes the logo a link)</small><input name="url" type="url" value="<?= e($edit['url'] ?? '') ?>" placeholder="https://"></label>
      <div class="logo-field">
<?php if (!empty($edit['logo'])): ?><img class="logo-field__img" src="<?= e(asset($edit['logo'])) ?>" alt=""><?php endif; ?>
        <label>Logo <?= $edit ? '<small>(leave empty to keep the current one)</small>' : '' ?>
          <input type="file" name="logo" accept="image/png,image/jpeg,image/webp,image/gif"<?= $edit ? '' : ' required' ?>>
        </label>
      </div>
      <div class="row-btns">
        <button class="btn" type="submit"><?= $edit ? 'Save changes' : 'Add partner' ?></button>
<?php if ($edit): ?><a class="btn btn--ghost" href="index.php?view=partners">Cancel</a><?php endif; ?>
      </div>
    </form>
    <?php
    admin_footer();
    break;

// ---------------------------------------------------------------- Gallery
case 'gallery':
    $list = $content['gallery'];
    admin_header('Gallery', 'gallery');
    ?>
    <div class="page-head">
      <div>
        <h1>Gallery</h1>
        <p class="muted"><?= count($list) ?> photos. Photos are resized and saved as WebP in three sizes, so they load fast on phones.</p>
      </div>
    </div>
    <form method="post" action="action.php" enctype="multipart/form-data" class="card dropzone" id="dropzone">
      <?= csrf_field() ?>
      <input type="hidden" name="do" value="upload_gallery">
      <label class="dropzone__label">
        <strong>Add photos</strong>
        <span class="muted">Drop photos here or click to choose. JPG, PNG, WebP or GIF, up to 15 MB each.</span>
        <input type="file" name="photos[]" accept="image/png,image/jpeg,image/webp,image/gif" multiple required>
      </label>
      <button class="btn" type="submit">Upload</button>
    </form>

    <ul class="gal-admin">
<?php foreach ($list as $g): ?>
      <li class="gal-admin__item<?= ($g['visible'] ?? true) ? '' : ' is-hidden' ?>">
        <img src="<?= e(asset(gallery_smallest($g))) ?>" alt="" loading="lazy" width="<?= (int) $g['width'] ?>" height="<?= (int) $g['height'] ?>">
        <form method="post" action="action.php" class="stack-sm">
          <?= csrf_field() ?>
          <input type="hidden" name="do" value="save_photo">
          <input type="hidden" name="id" value="<?= e($g['id']) ?>">
          <label>Description for screen readers <input name="alt" value="<?= e($g['alt'] ?? '') ?>" maxlength="200"></label>
          <label>Caption <small>(optional, shown on hover and in the viewer)</small><input name="caption" value="<?= e($g['caption'] ?? '') ?>" maxlength="200"></label>
          <label class="check"><input type="checkbox" name="featured" value="1"<?= !empty($g['featured']) ? ' checked' : '' ?>> Large tile</label>
          <label class="check"><input type="checkbox" name="visible" value="1"<?= ($g['visible'] ?? true) ? ' checked' : '' ?>> Show on the site</label>
          <button class="btn-sm" type="submit">Save</button>
        </form>
        <div class="row__actions">
          <?= action_button('move', ['list' => 'gallery', 'id' => $g['id'], 'dir' => 'up'], '←', '', '', 'Move earlier') ?>
          <?= action_button('move', ['list' => 'gallery', 'id' => $g['id'], 'dir' => 'down'], '→', '', '', 'Move later') ?>
          <?= action_button('delete', ['list' => 'gallery', 'id' => $g['id']], 'Delete', 'danger', 'Delete this photo? This cannot be undone.') ?>
        </div>
      </li>
<?php endforeach; ?>
    </ul>
<?php if (!$list): ?><p class="empty">No photos yet. The gallery is hidden on the site until you add one.</p><?php endif; ?>
    <?php
    admin_footer();
    break;

// ---------------------------------------------------------------- Account
case 'account':
    $acct = admin_account();
    admin_header('Account', 'account');
    ?>
    <section class="card card--narrow">
      <h1>Change password</h1>
      <p class="muted">Logged in as <strong><?= e($acct['username'] ?? '') ?></strong>.</p>
      <form method="post" action="action.php" class="stack">
        <?= csrf_field() ?>
        <input type="hidden" name="do" value="change_password">
        <label>Current password <input name="current" type="password" required autocomplete="current-password"></label>
        <label>New password <input name="password" type="password" required minlength="10" autocomplete="new-password"></label>
        <label>Repeat new password <input name="confirm" type="password" required minlength="10" autocomplete="new-password"></label>
        <button class="btn" type="submit">Change password</button>
      </form>
    </section>
    <?php
    admin_footer();
    break;

default:
    redirect('index.php');
}
