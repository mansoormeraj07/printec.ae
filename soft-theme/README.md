# Printec – Soft theme

A second design for printec.ae: soft, neumorphic look with a light/dark toggle,
shop-style home page (toner finder, product categories, quote list) and a
phone layout with a fixed "Request a Quote" bar.

The Glass 1 Astro site in the repository root is unchanged.

## Files

- `dist/` – the finished website. Upload its contents to cPanel `public_html`
  (includes `.htaccess` for clean URLs).
- `build.php` – builds `dist/` from `server/`, `images/`, the logos in
  `../public` and the content in `../src/data/` (`services.json`, `content.json`).
- `server/` – everything that runs on the website: page renderer (`app/`), admin
  panel (`admin/`), styles and scripts (`assets/`), quote form (`quote.php`) and
  `.htaccess`.
- `images/` – photos, with their sources in `images/SOURCES.md`.

Edit files in `server/`, never in `dist/`, then rebuild:

```
php soft-theme/build.php
```

## Admin panel

`https://printec.ae/admin` edits services, every section of the home page, the
About and Contact pages, contact details, footer and all images. It also lists the
quote requests sent from the website.

- The editable sections and their fields are described in `server/app/schema.php`.
- First visit: enter the setup code and choose a username and password. Only a
  hash of the code is stored here (`server/app/config.php`).
- Content, quote requests and the account are saved next to the website folder, in
  `printec-data-public_html/`. Uploaded images go to `public_html/uploads/`. The
  GitHub auto-update does not touch either of them.
- The ready-made pages in `dist/` are served until the first save. From then on
  pages come from the saved content. Services (`services.php`) and website sections
  (`content.php`) are saved separately. Once one is saved, later edits to its JSON
  file here no longer change the live text. Delete the saved file to go back.
- The last 30 versions of each are in `backups/` in the data folder.
- Quote requests are also emailed when an address is set under Contact details.
- Forgotten password: delete `account.php` in the data folder with cPanel File
  Manager, then set up again with the setup code.

## Themes

The admin panel has a Theme page with seven looks: Soft (the default), Clean White,
Shop Style, Dark Tech, Warm Orange, Bento Grid and Swiss Modern. All use the same
content. The choice is saved in `content.php` as `theme.name`.

- `server/app/themes.php` lists the themes and draws the home page and page frame of
  every theme except Soft, which `render.php` draws.
- `server/assets/themes/base.css` is shared, `<theme>.css` holds the look of each one,
  `shots/<theme>.jpg` are the pictures in the admin panel.
- `/?theme=dark-tech` previews a theme without changing it for visitors.
- The small headings from the admin panel are shown in Soft only.
- Fonts in `server/assets/fonts/` (Manrope, DM Sans, Sora, Nunito, Figtree, Inter) are
  from Google Fonts under the SIL Open Font License 1.1.
