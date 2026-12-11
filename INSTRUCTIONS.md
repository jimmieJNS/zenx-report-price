# zenX Beat-a-Price / Report a Price — Instructions

Version v1.0.0 · Requires Zen Cart 2.2.0, 2.2.1 or 2.2.2 · Author: zenX

## What it does

Beat-a-Price Guarantee + Report a Price form (`index.php?main_page=report_a_price&products_id=...`): the product is prefilled, the shopper enters the competitor's price, URL and proof. Submissions are validated (including CSRF, a honeypot field and a rate limit) and stored in the `jns_report_price_submissions` table, with a configurable email notification. Admin list, detail, status, delete and settings live under **Tools > Report a Price**.

## Requirements

Zen Cart 2.2.x only. No other plugin required. A link to the form must be shown on your product page — the plugin's own template hook adds one; if your template does not show it, add a link to the `report_a_price` page with the product ID.

## Install

1. In your Zen Cart admin, go to **Modules > Plugin Manager**.
2. If the plugin is already listed, skip to step 4. Otherwise, upload the
   plugin folder (`JnsReportPrice`) into your store's
   `zc_plugins/` directory, keeping the version folder inside it
   (`zc_plugins/JnsReportPrice/v1.0.0/`).
3. In **Modules > Plugin Manager**, find the plugin in the list and click
   **Install**. The installer creates the tables and settings it needs.
4. If your admin profile does not see the new menu item, go to
   **Admin > Admins > Admin Profiles**, edit your profile, and tick the
   new page.
5. Test on a copy of your store first if you can, and take a backup
   (files + database) before installing any plugin.

## Uninstall

Go to **Modules > Plugin Manager**, select the plugin and click
**Uninstall**. Uninstalling removes the plugin's files from the store
and its admin pages. Check the plugin's own notes below for anything
it stores in the database that uninstalling does or does not remove.

## Configure

Settings live in admin configuration (keys start with `JNS_REPORT_PRICE_`):
- **Report a Price Enabled** (default on).
- **Report a Price Email Notification Enabled** (default off).
- **Report a Price Notification Email** — blank means your store email.
- **Report a Price Max Submissions Per Hour (per IP/email)** — default 5.

## How to use it

1. A shopper clicks Report a Price on a product page and fills in the competitor's price, link and proof.
2. Go to **Tools > Report a Price** to read submissions, change their status, or delete them.
3. Reply to the shopper from your own email — the plugin does not reply for you.

Day to day: check the list when you check orders, and decide each report on its merits; the rate limit keeps one person from flooding you.

## Notes and conflicts

Proof is whatever the shopper uploads or links to — always check the competitor's page yourself before matching a price.

---
*zenX plugin for Zen Cart. Install on a test copy of your store first, and keep a backup.*
