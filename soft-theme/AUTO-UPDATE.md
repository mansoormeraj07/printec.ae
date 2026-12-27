# Auto-update on cPanel

A cron job on the hosting account downloads the `main` branch every 5 minutes and copies `soft-theme/dist/` into the website folder. Whatever is merged to `main` is live within about 5 minutes. The repository is public, so the server needs no key or password.

## Setup (once)

1. cPanel → **Domains**: note the *Document Root* of the site, for example `public_html`.
2. cPanel → **Cron Jobs** → Common Settings: *Once Per Five Minutes*.
3. Paste this command, with `public_html` replaced by the Document Root if it differs, and press **Add New Cron Job**:

```
cd "$HOME" && (curl -fsS -o .printec-site.tgz https://codeload.github.com/mansoormeraj07/printec.ae/tar.gz/refs/heads/main && tar -xzf .printec-site.tgz -C public_html --strip-components=3 --wildcards '*/soft-theme/dist/*' && echo "updated $(date)") > printec-update.log 2>&1
```

`printec-update.log` in the home folder shows the time of the last successful update, or the error.

## Good to know

- If the download fails, the live site stays as it is.
- Files edited directly on the server are overwritten. Make changes in GitHub.
- Content saved in the admin panel and images in `uploads/` are not overwritten.
- Other files in the website folder are left alone. A page deleted from GitHub must also be deleted on the server by hand.
- To pause updates, delete the cron job.
