<?php
/**
 * @license GNU General Public License v2.0 (GPL-2.0) — see LICENSE
 */
return [
    'pluginVersion' => 'v1.0.6',
    'pluginName' => 'zenX Beat-a-Price / Report a Price',
    'pluginDescription' => 'Beat-a-Price Guarantee + Report a Price form (main_page=report_a_price&products_id=...): product prefill, competitor price/URL/proof, validation, CSRF, honeypot, rate limit, submissions stored in zenx_report_price_submissions, configurable email notification, Tools > Report a Price admin (list/detail/status/delete/settings). One Report a Price link on the product page is enough.',
    'pluginAuthor' => 'zenX',
    'pluginId' => 0,
    'zcVersions' => ['v200', 'v201', 'v210', 'v221', 'v222', 'v223'],
    'changelog' => 'v1.0.6 2026-12-30: Admin header fix: pagination variable renamed so the stock admin header menu (which overwrites $page with its menu array) can no longer fatal the list page mid-render and strip the zenX sidebar/search/Help bubble. No settings or data changes. v1.0.5 2026-12-30: direct-access guards on plugin PHP files (typing a plugin file URL now shows Illegal Access instead of a server error); uninstall configuration-group cleanup. v1.0.4 2026-12-23: Zen Cart 2.0.0-2.2.3 compatibility (PHP 8.0 or later; Zen Cart 2.2.x itself requires PHP 8.2+). Installer no longer requires the ScriptedInstallHelpers added in 2.0.1 / changed in 2.1.0, and executeUpgrade signature matches the 2.0.x parent class. No settings, data or feature changes. v1.0.3 2026-12-21: admin layout only (Submissions/Detail/Settings tabs, cards/badges, search, expand/collapse, sticky save, unsaved warning, dark/light) - no config, data or report behavior changes; v1.0.2 2026-12-17: renamed to zenX (ZenxReportPrice folder, zenx_report_price admin page/functions, zenx-rp-* classes/ids; ZENX_REPORT_PRICE_* settings dual-read legacy JNS_ keys), with installer migration from the pre-rename registration, admin page and stored setting helpers - settings, tables and data preserved, delete the old plugin folder after installing; v1.0.1 2026-12-17: database tables renamed to zenx_ prefix (installer migrates legacy table names preserving data; uninstall/purge lists zenx_ tables only). v1.0.0 initial release 2026-12-10 (staging)',
    'pluginGroups' => [],
];
