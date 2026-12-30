<?php
if (!defined('IS_ADMIN_FLAG') && PHP_SAPI !== 'cli') { die('Illegal Access'); }
/** @license GNU General Public License v2.0 (GPL-2.0) — see LICENSE */
/** zenX Beat-a-Price / Report a Price: filenames + table (admin). */
if (!defined('FILENAME_ZENX_REPORT_PRICE')) {
    define('FILENAME_ZENX_REPORT_PRICE', 'zenx_report_price');
}
if (!defined('FILENAME_REPORT_A_PRICE')) {
    define('FILENAME_REPORT_A_PRICE', 'report_a_price');
}
if (!defined('TABLE_ZENX_REPORT_PRICE_SUBMISSIONS')) {
    define('TABLE_ZENX_REPORT_PRICE_SUBMISSIONS', DB_PREFIX . 'zenx_report_price_submissions');
}
