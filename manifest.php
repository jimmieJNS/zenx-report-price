<?php
/**
 * @license GNU General Public License v2.0 (GPL-2.0) — see LICENSE
 */
return [
    'pluginVersion' => 'v1.0.3',
    'pluginName' => 'zenX Beat-a-Price / Report a Price',
    'pluginDescription' => 'Beat-a-Price Guarantee + Report a Price form (main_page=report_a_price&products_id=...): product prefill, competitor price/URL/proof, validation, CSRF, honeypot, rate limit, submissions stored in zenx_report_price_submissions, configurable email notification, Tools > Report a Price admin (list/detail/status/delete/settings). One Report a Price link on the product page is enough.',
    'pluginAuthor' => 'zenX',
    'pluginId' => 0,
    'zcVersions' => ['v220', 'v221', 'v222'],
    'changelog' => 'v1.0.3 2026-12-21: admin layout only (Submissions/Detail/Settings tabs, cards/badges, search, expand/collapse, sticky save, unsaved warning, dark/light) - no config, data or report behavior changes; v1.0.2 2026-12-17: renamed to zenX (ZenxReportPrice folder, zenx_report_price admin page/functions, zenx-rp-* classes/ids; ZENX_REPORT_PRICE_* settings dual-read legacy JNS_ keys), with installer migration from the pre-rename registration, admin page and stored setting helpers - settings, tables and data preserved, delete the old plugin folder after installing; v1.0.1 2026-12-17: database tables renamed to zenx_ prefix (installer migrates legacy table names preserving data; uninstall/purge lists zenx_ tables only). v1.0.0 initial release 2026-12-10 (staging)',
    'pluginGroups' => [],
];
