<?php
declare(strict_types=1);
require __DIR__ . '/inc/bootstrap.php';
$content   = load_content();
$providers = array_values(array_filter($content['providers'], fn($p) => $p['visible'] ?? true));
$gallery   = array_values(array_filter($content['gallery'], fn($g) => $g['visible'] ?? true));
$partners  = partner_groups($content['partners']);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Home - Molecule</title>
  <meta name="description" content="Molecule: together, we grow. One stop shop for all your business needs.">
  <meta property="og:title" content="Molecule">
  <meta property="og:description" content="One stop shop for all your business needs.">
  <meta property="og:image" content="assets/img/logo.png">
  <link rel="icon" href="assets/img/logo-icon.png" type="image/png">
  <link rel="preload" href="assets/fonts/poppins-600.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
  <a class="skip-link" href="#content">Skip to content</a>

  <header class="site-header">
    <a class="site-header__logo" href="#top" aria-label="Molecule home">
      <img src="assets/img/logo-icon.png" alt="Molecule" width="23" height="23">
    </a>
    <button class="nav-toggle" type="button" aria-label="Menu" aria-expanded="false" aria-controls="site-nav">
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18M3 12h18M3 18h18" stroke="currentColor" stroke-width="2" stroke-linecap="round" fill="none"/></svg>
    </button>
    <nav class="nav" id="site-nav" aria-label="Main">
      <ul>
        <li><a href="#service-providers">Service Providers</a></li>
        <li><a href="#gallery">Gallery</a></li>
        <li><a href="#contact">Contact</a></li>
      </ul>
    </nav>
  </header>

  <main id="content">
    <section class="hero" id="top">
      <div class="hero__brand">
        <img class="hero__logo" src="assets/img/logo.png" alt="Molecule logo" width="300" height="300">
        <div class="hero__titles">
          <p class="hero__kicker">TOGETHER, WE GROW</p>
          <h1 class="hero__name">Molecule</h1>
          <p class="hero__tagline">ONE STOP SHOP</p>
          <p class="hero__sub">FOR ALL YOUR BUSINESS NEEDS</p>
        </div>
      </div>

      <div class="partners">
<?php foreach ($partners as $group): ?>
        <div class="partners__group">
          <p class="partners__label"><?= e($group['role']) ?></p>
          <div class="partners__logos">
<?php foreach ($group['items'] as $p): $img = '<img src="' . e($p['logo']) . '" alt="' . e($p['name']) . '" height="75" loading="lazy">'; ?>
            <?= !empty($p['url']) ? '<a href="' . e($p['url']) . '" target="_blank" rel="noopener">' . $img . '</a>' : $img ?>

<?php endforeach; ?>
          </div>
        </div>
<?php endforeach; ?>
      </div>

      <div class="hero__actions">
        <a class="btn btn--orange" href="#contact">Get in touch</a>
        <a class="btn btn--whatsapp" href="https://wa.me/923018510470" target="_blank" rel="noopener">
          <svg viewBox="0 0 448 512" aria-hidden="true"><path d="M380.9 97.1C339 55.1 283.2 32 223.9 32c-122.4 0-222 99.6-222 222 0 39.1 10.2 77.3 29.6 111L0 480l117.7-30.9c32.4 17.7 68.9 27 106.1 27h.1c122.3 0 224.1-99.6 224.1-222 0-59.3-25.2-115-67.1-157zm-157 341.6c-33.2 0-65.7-8.9-94-25.7l-6.7-4-69.8 18.3L72 359.2l-4.4-7c-18.5-29.4-28.2-63.3-28.2-98.2 0-101.7 82.8-184.5 184.6-184.5 49.3 0 95.6 19.2 130.4 54.1 34.8 34.9 56.2 81.2 56.1 130.5 0 101.8-84.9 184.6-186.6 184.6zm101.2-138.2c-5.5-2.8-32.8-16.2-37.9-18-5.1-1.9-8.8-2.8-12.5 2.8-3.7 5.6-14.3 18-17.6 21.8-3.2 3.7-6.5 4.2-12 1.4-32.6-16.3-54-29.1-75.5-66-5.7-9.8 5.7-9.1 16.3-30.3 1.8-3.7.9-6.9-.5-9.7-1.4-2.8-12.5-30.1-17.1-41.2-4.5-10.8-9.1-9.3-12.5-9.5-3.2-.2-6.9-.2-10.6-.2-3.7 0-9.7 1.4-14.8 6.9-5.1 5.6-19.4 19-19.4 46.3 0 27.3 19.9 53.7 22.6 57.4 2.8 3.7 39.1 59.7 94.8 83.8 35.2 15.2 49 16.5 66.6 13.9 10.7-1.6 32.8-13.4 37.4-26.4 4.6-13 4.6-24.1 3.2-26.4-1.3-2.5-5-3.9-10.5-6.6z"/></svg>
          WhatsApp
        </a>
      </div>
    </section>

    <div class="band band--orange"><h2>SERVICE PROVIDERS</h2></div>

    <section class="services" id="service-providers" aria-label="Service providers">
      <div class="services__grid">
<?php foreach ($providers as $p): $c = $p['colors'] ?? []; ?>
        <article class="sp-card<?= !empty($p['wide']) ? ' sp-card--wide' : '' ?>" id="sp-<?= e($p['id']) ?>" style="--bg:<?= e($c['bg'] ?? '#ECECEC') ?>;--bg-hover:<?= e($c['bg_hover'] ?? '#DADADA') ?>;--ink:<?= e(hex_to_rgb($c['ink'] ?? '#000000')) ?>;--ink-a:<?= e((string) ($c['ink_alpha'] ?? 0.85)) ?>;--sub-size:<?= (int) ($p['subtitle_size'] ?? 22) ?>px;--logo-h:<?= (int) ($p['logo_height'] ?? 100) ?>px">
<?php if (!empty($p['logo'])): ?>
          <img class="sp-card__logo" src="<?= e($p['logo']) ?>" alt="<?= e($p['name']) ?> logo" loading="lazy">
<?php endif; ?>
          <h3 class="sp-card__title"><?= e($p['name']) ?><?php if (!empty($p['tag'])): ?><br><span class="sp-card__tag"><?= e($p['tag']) ?></span><?php endif; ?></h3>
<?php if (!empty($p['subtitle'])): ?>
          <p class="sp-card__subtitle"><?= e($p['subtitle']) ?></p>
<?php endif; ?>
<?php if (!empty($p['description'])): ?>
          <div class="sp-card__text"><p><?= e_br($p['description']) ?></p></div>
<?php endif; ?>
<?php if (!empty($p['items'])): ?>
          <ul class="price-list">
<?php foreach ($p['items'] as $it): ?>
            <li>
              <div class="price-list__head"><span class="price-list__title"><?= e($it['title']) ?></span><span class="price-list__sep"></span><span class="price-list__price"><?= e($it['price']) ?></span></div>
<?php if (!empty($it['description'])): ?>
              <p class="price-list__desc"><?= e_br($it['description']) ?></p>
<?php endif; ?>
            </li>
<?php endforeach; ?>
          </ul>
<?php endif; ?>
        </article>
<?php endforeach; ?>
      </div>
    </section>

<?php if ($gallery): ?>
    <div class="band band--orange band--gallery"><h2>GALLERY</h2></div>
    <section class="gallery" id="gallery" aria-label="Gallery">
      <ul class="gallery__grid">
<?php foreach ($gallery as $i => $g): ?>
        <li class="gallery__item <?= gallery_shape($g) ?>">
          <a class="gallery__link" href="<?= e(gallery_largest($g)) ?>" data-index="<?= $i ?>" data-srcset="<?= e(gallery_srcset($g)) ?>" data-caption="<?= e($g['caption'] ?? '') ?>" data-w="<?= (int) $g['width'] ?>" data-h="<?= (int) $g['height'] ?>">
            <img src="<?= e(gallery_smallest($g)) ?>" srcset="<?= e(gallery_srcset($g)) ?>" sizes="(max-width: 767px) 50vw, (max-width: 1024px) 34vw, 25vw" alt="<?= e($g['alt'] ?? '') ?>" width="<?= (int) $g['width'] ?>" height="<?= (int) $g['height'] ?>" loading="lazy" decoding="async">
<?php if (!empty($g['caption'])): ?>
            <span class="gallery__caption"><?= e($g['caption']) ?></span>
<?php endif; ?>
          </a>
        </li>
<?php endforeach; ?>
      </ul>
    </section>
<?php endif; ?>

    <div class="band band--white"><h2>CONTACT</h2></div>

    <section class="contact" id="contact" aria-label="Contact">
      <div class="contact__side">
        <img src="assets/img/contact-side.png" alt="" loading="lazy" width="1024" height="708">
      </div>
      <img class="contact__circle" src="assets/img/orange-circle.png" alt="" loading="lazy" width="250" height="250">
      <div class="contact__form-wrap">
        <form class="form" id="contact-form" novalidate>
          <label class="sr-only" for="f-name">Name</label>
          <input id="f-name" name="name" type="text" placeholder="Name" autocomplete="name" required>

          <label class="sr-only" for="f-email">Email</label>
          <input id="f-email" name="email" type="email" placeholder="Email" autocomplete="email" required>

          <label class="sr-only" for="f-provider">Service Provider</label>
          <select id="f-provider" name="provider">
            <option value="">Service Provider</option>
<?php foreach ($providers as $p): ?>
            <option><?= e($p['name']) ?></option>
<?php endforeach; ?>
          </select>

          <label class="sr-only" for="f-message">Message</label>
          <textarea id="f-message" name="message" placeholder="Message" rows="6"></textarea>

          <button type="submit">Contact</button>
          <p class="form__note" id="form-note" role="status"></p>
        </form>
      </div>
    </section>
  </main>

  <div class="cookie" id="cookie" hidden>
    <span>We use cookies to ensure that we give you the best experience on our website. If you continue to use this site we will assume that you are happy with it.</span>
    <button type="button" id="cookie-ok">Ok</button>
  </div>

  <dialog class="lightbox" id="lightbox" aria-label="Photo viewer">
    <figure class="lightbox__stage">
      <img class="lightbox__img" alt="">
      <figcaption class="lightbox__caption"></figcaption>
    </figure>
    <p class="lightbox__count" aria-live="polite"></p>
    <button class="lightbox__btn lightbox__close" type="button" aria-label="Close">
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
    </button>
    <button class="lightbox__btn lightbox__prev" type="button" aria-label="Previous photo">
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg>
    </button>
    <button class="lightbox__btn lightbox__next" type="button" aria-label="Next photo">
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg>
    </button>
  </dialog>

  <script src="assets/js/main.js" defer></script>
</body>
</html>
