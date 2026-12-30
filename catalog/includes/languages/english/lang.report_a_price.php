<?php
if (!defined('IS_ADMIN_FLAG') && PHP_SAPI !== 'cli') { die('Illegal Access'); }
/** @license GNU General Public License v2.0 (GPL-2.0) — see LICENSE */
$define = [
    'NAVBAR_TITLE' => 'Report a Price',
    'HEADING_TITLE' => 'Report a Price',
    'TEXT_SUCCESS' => 'Thank you — we received your price report. We will review the proof and get back to you.',
    'TEXT_UNAVAILABLE' => 'Report a Price is not available right now. Please contact the store for help.',
    'TEXT_NO_PRODUCT' => 'Please open Report a Price from a product page so we know which product to beat the price on, or contact the store for help.',
];
return $define;
