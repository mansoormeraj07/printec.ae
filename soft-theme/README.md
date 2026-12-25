# Printec – Soft theme

A second design for printec.ae: soft, neumorphic look with a light/dark toggle,
shop-style home page (toner finder, product categories, quote list) and a
phone layout with a fixed "Request a Quote" bar.

The Glass 1 Astro site in the repository root is unchanged.

## Files

- `dist/` – the finished website. Upload its contents to cPanel `public_html`
  (includes `.htaccess` for clean URLs).
- `build.py` – builds `dist/` from `template.html` and the shared content in
  `../src/data/` (`site.json`, `services.json`).
- `template.html` – home page design the build starts from.
- `fonts/` – self-hosted Plus Jakarta Sans.

## Rebuild after editing content

```
python3 soft-theme/build.py
```

Fill in phone, WhatsApp, email, hours and the Web3Forms key in
`src/data/site.json`, then rebuild. Product names on the home page are samples
and should be replaced with real models in `template.html`.
