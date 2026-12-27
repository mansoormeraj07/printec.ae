# Printec – Soft theme

A second design for printec.ae: soft, neumorphic look with a light/dark toggle,
shop-style home page (toner finder, product categories, quote list) and a
phone layout with a fixed "Request a Quote" bar.

The Glass 1 Astro site in the repository root is unchanged.

## Files

- `dist/` – the finished website. Upload its contents to cPanel `public_html`
  (includes `.htaccess` for clean URLs).
- `build.py` – builds `dist/` from `template.html`, `server/`, `images/` and the
  shared content in `../src/data/` (`site.json`, `services.json`). Needs PHP on
  the build machine, because service pages are rendered by `server/app/render.php`.
- `server/` – admin panel (`/admin`), page renderer and `.htaccess`.
- `images/` – service photos, with their sources in `images/SOURCES.md`.
- `template.html` – home page design the build starts from.
- `fonts/` – self-hosted Plus Jakarta Sans.

## Admin panel

`https://printec.ae/admin` edits services, sub-services and their images.

- First visit: enter the setup code and choose a username and password. Only a
  hash of the code is stored here (`server/app/config.php`).
- Content and the account are saved next to the website folder, in
  `printec-data-public_html/`. Uploaded images go to `public_html/uploads/`. The
  GitHub auto-update does not touch either of them.
- The ready-made pages in `dist/` are served until the first save. From then on
  the saved content is used, so later edits to `services.json` no longer change
  the live services. To go back, delete `uploads/.live` and `services.php` in the
  data folder.
- The last 30 versions of the content are in `backups/` in the data folder.
- Forgotten password: delete `account.php` in the data folder with cPanel File
  Manager, then set up again with the setup code.

## Rebuild after editing content

```
python3 soft-theme/build.py
```

Fill in phone, WhatsApp, email, hours and the Web3Forms key in
`src/data/site.json`, then rebuild. Product names on the home page are samples
and should be replaced with real models in `template.html`.
