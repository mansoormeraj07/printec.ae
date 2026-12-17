# printec.ae

Corporate website for **Printec Technologies LLC** – printing solutions, managed print services, document management and IT solutions in the UAE.

Built with [Astro](https://astro.build): a static site (plain HTML/CSS, very little JavaScript), so it is fast, secure and needs no PHP, database or cPanel.

## Pages

`/` · `/printing-solutions` · `/managed-print-services` · `/document-management` · `/it-solutions` · `/about` · `/contact` · `/thank-you` · `404`

## Editing content (no coding)

All text lives in three JSON files:

| File | What it holds |
| --- | --- |
| `src/data/site.json` | Phone, WhatsApp, email, address, hours, quote-form key |
| `src/data/home.json` | Homepage hero, highlights, products, industries, partners |
| `src/data/services.json` | The four service pages |

Easiest way: open **https://app.pagescms.org**, sign in with GitHub and pick this repository. It reads `.pages.yml` and gives a simple form editor with photo upload. Every save is a commit, and the live site rebuilds automatically.

Photos: upload into `public/images/` and set the `image` field. Until a photo is set, a branded blue panel is shown instead of an empty box.

Partners: only add real partner brands with permission to use their logos.

## Quote form

1. Create a free access key at https://web3forms.com with the email that should receive enquiries.
2. Put it in `web3formsKey` in `src/data/site.json`.

Without a key, the form opens the visitor's email app addressed to `email` from `site.json`.

## Hosting (free) – Cloudflare Pages

1. Cloudflare dashboard → Workers & Pages → Create → Pages → Connect to Git → choose this repo.
2. Framework preset **Astro**, build command `npm run build`, output directory `dist`.
3. Add custom domain `printec.ae` (and `www.printec.ae`) and follow the DNS steps.

Security headers and caching are set in `public/_headers`. Netlify or Vercel also work with the same settings.

## Hosting on cPanel (Apache)

1. `npm run build` (or use the ready zip), then upload everything inside `dist/` to `public_html`.
2. `.htaccess` (included) gives clean URLs (`/about`), the 404 page, caching and security headers.
3. Turn on SSL and "Force HTTPS Redirect" in cPanel → Domains.

## Local development

```bash
npm install
npm run dev      # http://localhost:4321
npm run build    # output in dist/
```
