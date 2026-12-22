# zenX Beat-a-Price / Report a Price — Instructions

## Install
1. Copy `ZenxReportPrice` into `zc_plugins/` so the plugin lives at
   `zc_plugins/ZenxReportPrice/v1.0.3/`.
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
