# WP Theme Preview

Preview any installed theme on the live site — with your real content — without activating it. Visitors keep seeing the live theme; only you see the preview.

## Why

Activating a theme to "just check how it looks" is risky: a broken theme can take the whole site down, and every visitor sees the experiment. The Customizer preview is limited to the theme you're already editing. This plugin lets you browse the live site as any installed theme, exactly as a visitor would see it, and switch back in one click.

## How it works

- Pick a theme from **Preview Theme** in the admin bar (front end, admins only). The choice is stored in a cookie (12-hour expiry) and applied through the `template` / `stylesheet` filters.
- The preview applies only to logged-in users with the `switch_themes` capability, only on the front end — never in wp-admin, the Customizer, AJAX, cron or REST requests.
- Preview links are nonce-protected, and the theme slug is re-validated on every request, so the cookie alone can never switch the theme for anyone else.
- While previewing, the admin bar shows **Previewing: \<Theme Name\>** with an **Exit preview** link, and the `<body>` gets a `wtp-previewing-theme` class you can target with CSS.

## Usage

1. Install and activate the plugin — no settings page, nothing to configure.
2. Visit the front end of your site.
3. In the admin bar, hover **Preview Theme** and click any installed theme.
4. Browse the site as that theme. Click **Exit preview** (or pick another theme) when you're done.

Direct links also work (handy for sharing a preview with another admin — they'll need to be logged in with theme-switching rights):

```
https://example.com/?wtp_preview=twentytwentyfive&_wpnonce=...
```

Use the admin-bar menu to generate a valid link — the nonce is required.

## Notes

- Child themes preview correctly: both the template and the stylesheet are swapped.
- Menus and widgets are the live theme's — a previewed theme shows its own registered menu locations, so a missing menu in the preview usually means that location isn't assigned in the previewed theme, not a bug.
- The preview cookie expires after 12 hours; closing the browser does not clear it (it's not a session cookie), so use **Exit preview** when you're finished.
- The plugin stores nothing in the database, so uninstalling needs no cleanup.

## Requirements

- WordPress 5.8+
- PHP 7.4+

## License

GPL-2.0-or-later — see [LICENSE](LICENSE).
