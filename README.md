# zenX Beat-a-Price / Report a Price (v1.0.0)

Beat-a-Price Guarantee + Report a Price form (`index.php?main_page=report_a_price&products_id=...`): product prefill, competitor price/URL/proof, validation, CSRF, honeypot, rate limit, submissions stored in the database, optional email notification, Tools > Report a Price admin (list/detail/status/delete/settings). Add one link to the form from your product page template, e.g. `zen_href_link('report_a_price', 'products_id=' . $products_id)`.

Requirements: Zen Cart 2.2.0–2.2.2, PHP 8.x. Encapsulated plugin — no core files are edited.

## Install

1. Back up your store files and database.
2. Unzip the package and copy the `JnsReportPrice` folder into your store so the plugin files sit at exactly `zc_plugins/JnsReportPrice/v1.0.0/` (i.e. `zc_plugins/JnsReportPrice/v1.0.0/manifest.php` must exist). Do not copy the `admin/` or `catalog/` folders into your store root — encapsulated plugins load from `zc_plugins/` only.
3. In Zen Cart admin go to **Modules > Plugin Manager**, find **zenX Beat-a-Price / Report a Price** (v1.0.0), and click **Install**, then make sure it shows as enabled/installed.
4. Grant the plugin's admin page (if any) to other admin profiles under Admin Access if needed; the superuser profile is granted automatically.

## Configure

Tools > Report a Price: enabled, email notification (off by default; Zen Cart `SEND_EMAILS` must also be true), notification address (blank = store email), rate limit per hour per IP/email (default 5), guarantee text. Keys: `JNS_REPORT_PRICE_ENABLED`, `JNS_REPORT_PRICE_EMAIL_ENABLED`, `JNS_REPORT_PRICE_EMAIL_TO`, `JNS_REPORT_PRICE_RATE_LIMIT`, `JNS_REPORT_PRICE_GUARANTEE_TEXT` (hidden group `zenX Report a Price`).

## Upgrade

1. Back up files and database.
2. Copy the new version folder alongside the old one (`zc_plugins/JnsReportPrice/<new-version>/`), then in **Modules > Plugin Manager** install/upgrade to the new version. Do not uninstall first — uninstalling removes settings (see below).
3. After Plugin Manager shows the new version installed, the old version folder may be deleted.
4. Reinstalling this same version (v1.0.0): replace the files in `zc_plugins/JnsReportPrice/v1.0.0/` and re-run Install in Plugin Manager if prompted; existing data and settings are preserved (installers are idempotent and never overwrite existing configuration values).

## Uninstall

In **Modules > Plugin Manager**, click **Uninstall** for zenX Beat-a-Price / Report a Price, then optionally delete the `zc_plugins/JnsReportPrice/v1.0.0/` folder. No core files were edited, so nothing else needs reverting.

### Data retained on uninstall

`<DB_PREFIX>jns_report_price_submissions` (all submissions) and the `zenX Report a Price` configuration group. The five `JNS_REPORT_PRICE_*` keys and the admin page registration are removed.

## Purge (delete retained data permanently)

Only do this after uninstalling, with a fresh database backup. In the SQL below replace `<DB_PREFIX>` with your store's table prefix from `includes/configure.php` (`DB_PREFIX`, often empty — then just remove the placeholder).

```sql
DROP TABLE IF EXISTS `<DB_PREFIX>jns_report_price_submissions`;
DELETE FROM `<DB_PREFIX>configuration` WHERE configuration_key LIKE 'JNS_REPORT_PRICE_%';
DELETE FROM `<DB_PREFIX>configuration_group` WHERE configuration_group_title = 'zenX Report a Price';
```

Also remove any leftover admin-page rows if present: `DELETE FROM `<DB_PREFIX>admin_pages` WHERE page_key LIKE 'toolsJns%';` — only for this plugin's page key, and only if you are sure no other zenX plugin uses it.

## External services

None by itself. Optional notification uses Zen Cart's own `zen_mail()` and your store's configured mail transport (SMTP/sendmail as set in Configuration > E-Mail Options) — no third-party API. Competitor URLs submitted by customers are stored as text and are not fetched.

## Notes

Table name honors `DB_PREFIX`. No core files are edited.

## License

GPL-2.0 — see LICENSE.
