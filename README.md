# zenX Beat-a-Price / Report a Price (v1.0.4)

Encapsulated plugin. Storefront page:
`index.php?main_page=report_a_price&products_id=NNN`
Admin: Tools > zenX Report a Price (settings, submissions, status, delete).

Submissions are stored in `zenx_report_price_submissions`. Email notification
is gated by the Tools > zenX Report a Price toggle **and** Zen Cart `SEND_EMAILS`;
with either off, `zen_mail()` is never called (staging default: toggle off).

## Product-page snippet (parent integrates into tpl_product_info_display.php)

Add one link only. `$zenx_pid` is the product id variable in that template.
On pre-rename stores the settings may still be stored under the legacy
`JNS_REPORT_PRICE_*` keys; the plugin dual-reads them, and the snippet
below works either way if you also check the legacy constant.

```php
<?php if (!defined('ZENX_REPORT_PRICE_ENABLED') || ZENX_REPORT_PRICE_ENABLED === '1') { ?>
<div class="zenx-beat-price border rounded p-3 my-3">
  <p class="mb-2"><strong><?= htmlspecialchars(defined('ZENX_REPORT_PRICE_GUARANTEE_TEXT') && trim(ZENX_REPORT_PRICE_GUARANTEE_TEXT) !== '' ? ZENX_REPORT_PRICE_GUARANTEE_TEXT : "Beat-a-Price Guarantee: We'll beat any competitor's out-the-door price on identical products. (Proof of advertised price required.)", ENT_QUOTES, 'UTF-8') ?></strong></p>
  <a class="btn btn-outline-primary" href="<?= htmlspecialchars(zen_href_link(defined('FILENAME_REPORT_A_PRICE') ? FILENAME_REPORT_A_PRICE : 'report_a_price', 'products_id=' . (int)$zenx_pid), ENT_QUOTES, 'UTF-8') ?>">Report a Price</a>
</div>
<?php } ?>
```

## Install

Plugin Manager > zenX Beat-a-Price / Report a Price > Install (creates the
table, hidden config group 902, admin page `toolsZenxReportPrice`). Uninstall
keeps submission data.

## Compatibility and changelog

- **v1.0.4 (2026-12-23):** Zen Cart **2.0.0 through 2.2.3**, PHP 8.0 or later (Zen Cart 2.2.x itself requires PHP 8.2+). Installer compatibility for Zen Cart 2.0.0/2.0.1 (ScriptedInstallHelpers arrived in 2.0.1 and the configuration-group signature changed in 2.1.0). No settings, data or feature changes.


## v1.0.6 (2026-12-30)

- Direct-access guards: opening a plugin PHP file by its web address now shows "Illegal Access" instead of a server error.
- Uninstall now removes the plugin's Configuration section once its settings are deleted (a shared section is kept while another plugin still uses it), so no empty section is left behind.
