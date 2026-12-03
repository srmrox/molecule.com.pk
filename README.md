# molecule.com.pk

The Molecule one-page website (https://molecule.com.pk), with a small
login-protected admin panel. Plain PHP 8, HTML, CSS and JavaScript.
No database, no build step, no dependencies. Runs on Hostinger shared hosting.

## Structure

```
index.php             the page (hero, partners, service providers, gallery, contact)
admin/                admin panel: login, providers, partners, gallery, password
inc/                  shared PHP (data, login/CSRF, image uploads) - not public
data/seed.json        starting content, used until the first save in the admin
storage/              live content + admin login, written by the admin - not public
uploads/              logos and photos uploaded in the admin
assets/css/style.css  site styles
assets/js/main.js     mobile menu, active nav link, gallery lightbox, contact form, cookie notice
assets/img/gallery/   bundled gallery photos (WebP, 480/960/1600 px)
```

## Run locally

```
php -S localhost:8080
```

Then open http://localhost:8080 and http://localhost:8080/admin/.

## Admin panel

- Open `/admin/`. The first visit shows a one-time page to create the admin
  username and password. After that, the page is switched off.
- Service providers: add, edit, delete, hide, reorder. The editor has a live
  card preview, colour pickers, logo upload and a list of prices.
- Partners: the logos under the title ("A project of", "Part of", ...).
- Gallery: upload photos (drag and drop, several at once), caption, large tile,
  hide, reorder, delete. Each photo is saved as WebP in up to three sizes.
- Account: change the password.

Security: password hashed with `password_hash`, session cookie is HttpOnly +
SameSite=Strict (+ Secure on HTTPS), CSRF token on every change, 5 failed
logins lock the IP for 15 minutes, all output is escaped, uploads are decoded
and re-encoded with GD (only JPG/PNG/WebP/GIF), and `uploads/` cannot run
scripts. `inc/`, `data/` and `storage/` are blocked by `.htaccess`.

Forgot the password? Delete `storage/admin.json` in the Hostinger File
Manager, then open `/admin/` again to create a new login.

## Deploying

`storage/` and `uploads/` hold the live content. They are not in git.
**Do not delete or overwrite them when you deploy.** Upload the repo files
over the existing ones; do not empty `public_html` first.

Before the first deploy over the old static site, delete the old `index.html`
in `public_html` (`.htaccess` already prefers `index.php`).

To back up the live content, download `storage/` and `uploads/`.
The admin also keeps the previous version in `storage/content.backup.json`.

## Contact form

The site has no mail sending, so the form opens WhatsApp (+92 301 8510470)
with the message filled in. The provider list in the form comes from the
admin automatically.
