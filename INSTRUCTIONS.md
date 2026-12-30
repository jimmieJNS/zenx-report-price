# zenX Beat-a-Price / Report a Price — Instructions

## Install
1. Copy `ZenxReportPrice` into `zc_plugins/` so the plugin lives at
   `zc_plugins/ZenxReportPrice/v1.0.5/`.
2. Admin > Modules > Plugin Manager > install **zenX Beat-a-Price / Report a Price**.
3. Add one Report a Price link on your product page (snippet in README.md),
   pointing at `index.php?main_page=report_a_price&products_id=NNN`.
4. Configure the guarantee text, notification email and rate limit in
   Admin > Tools > zenX Report a Price. Email notification also requires
   Zen Cart's `SEND_EMAILS` to be on.

## Use
Shoppers submit a competitor price/URL/proof from the product page.
Submissions are stored in the `zenx_report_price_submissions` table
(with your DB_PREFIX if you use one) and managed in
Tools > zenX Report a Price (list, detail, status, delete).

## Uninstall / purge
Uninstall in Plugin Manager removes the admin page and settings and
keeps submission data. To purge completely after uninstalling, drop
the submissions table (add your DB_PREFIX): `DROP TABLE zenx_report_price_submissions;`

## License
GPL-2.0 — see LICENSE.

## Compatibility and changelog

- **v1.0.4 (2026-12-23):** Zen Cart **2.0.0 through 2.2.3**, PHP 8.0 or later (Zen Cart 2.2.x itself requires PHP 8.2+). Installer compatibility for Zen Cart 2.0.0/2.0.1 (ScriptedInstallHelpers arrived in 2.0.1 and the configuration-group signature changed in 2.1.0). No settings, data or feature changes.


## v1.0.5 (2026-12-30)

- Direct-access guards: opening a plugin PHP file by its web address now shows "Illegal Access" instead of a server error.
- Uninstall now removes the plugin's Configuration section once its settings are deleted (a shared section is kept while another plugin still uses it), so no empty section is left behind.
