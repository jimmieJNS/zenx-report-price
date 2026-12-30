<?php
if (!defined('IS_ADMIN_FLAG') && PHP_SAPI !== 'cli') { die('Illegal Access'); }
/** @license GNU General Public License v2.0 (GPL-2.0) — see LICENSE */
/**
 * zenX Beat-a-Price Guarantee / Report a Price page.
 * URL: index.php?main_page=report_a_price&products_id=NNN
 * Replaces the live email-only module: submissions are stored in the DB,
 * email is a gated notification (see ZenxReportPriceManager).
 */
$zco_notifier->notify('NOTIFY_HEADER_START_REPORT_A_PRICE');

require_once dirname(__DIR__, 4) . '/includes/classes/ZenxReportPriceManager.php';

$zenx_rp_enabled = ZenxReportPriceManager::enabled();
$zenx_rp_guarantee = ZenxReportPriceManager::guaranteeText();
$zenx_rp_success = isset($_GET['action']) && $_GET['action'] === 'success';
$zenx_rp_error = false;
$zenx_rp_product = null;
$zenx_rp_pid = (int)($_POST['products_id'] ?? $_GET['products_id'] ?? $_GET['pID'] ?? 0);

if ($zenx_rp_pid > 0) {
    $r = $db->Execute("SELECT p.products_id, p.products_model, p.products_image, pd.products_name
        FROM " . TABLE_PRODUCTS . " p, " . TABLE_PRODUCTS_DESCRIPTION . " pd
        WHERE p.products_status = 1
          AND p.products_id = " . $zenx_rp_pid . "
          AND p.products_id = pd.products_id
          AND pd.language_id = " . (int)$_SESSION['languages_id'] . "
        LIMIT 1");
    if (!$r->EOF) {
        $zenx_rp_product = $r->fields;
    }
}

// Form values (prefill from the logged-in customer; POST wins on error).
$zenx_rp_values = [
    'customer_name' => '', 'customer_email' => '', 'customer_phone' => '',
    'competitor_name' => '', 'competitor_location' => '',
    'competitor_price' => '', 'competitor_url' => '', 'proof_notes' => '',
];
if (!empty($_SESSION['customer_id']) && function_exists('zen_is_logged_in') && zen_is_logged_in()) {
    $c = $db->Execute("SELECT customers_firstname, customers_lastname,
            customers_email_address, customers_telephone
        FROM " . TABLE_CUSTOMERS . "
        WHERE customers_id = " . (int)$_SESSION['customer_id'] . " LIMIT 1");
    if (!$c->EOF) {
        $zenx_rp_values['customer_name'] = trim($c->fields['customers_firstname'] . ' ' . $c->fields['customers_lastname']);
        $zenx_rp_values['customer_email'] = (string)$c->fields['customers_email_address'];
        $zenx_rp_values['customer_phone'] = (string)$c->fields['customers_telephone'];
    }
}

require DIR_WS_MODULES . zen_get_module_directory('require_languages.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_GET['action'] ?? '') === 'send') {
    foreach (array_keys($zenx_rp_values) as $field) {
        $zenx_rp_values[$field] = trim(strip_tags((string)($_POST[$field] ?? '')));
    }
    $errors = [];

    // CSRF (Zen Cart also enforces securityToken on POST in init_sanitize).
    if (!isset($_POST['securityToken'])
        || !hash_equals((string)($_SESSION['securityToken'] ?? ''), (string)$_POST['securityToken'])) {
        $errors[] = 'Your session expired. Please review the form and submit again.';
    }
    // Honeypots: our field + Zen Cart's rotating antispam field.
    $antiSpamFieldName = $_SESSION['antispam_fieldname'] ?? 'should_be_empty';
    if (!empty($_POST['zenx_rp_website']) || !empty($_POST[$antiSpamFieldName])) {
        $errors[] = 'Your submission could not be accepted. Please contact the store for help.';
    }
    if (!$zenx_rp_enabled) {
        $errors[] = TEXT_UNAVAILABLE;
    }
    if ($zenx_rp_product === null) {
        $errors[] = TEXT_NO_PRODUCT;
    }
    if (strlen($zenx_rp_values['customer_name']) < 2 || strlen($zenx_rp_values['customer_name']) > 128
        || preg_match('~https?://~i', $zenx_rp_values['customer_name'])) {
        $errors[] = 'Please enter your full name.';
    }
    if (!zen_validate_email($zenx_rp_values['customer_email'])) {
        $errors[] = 'Please enter a valid email address.';
    }
    if ($zenx_rp_values['customer_phone'] !== ''
        && (strlen(preg_replace('/\D+/', '', $zenx_rp_values['customer_phone'])) < 7
            || strlen($zenx_rp_values['customer_phone']) > 64)) {
        $errors[] = 'Please enter a valid phone number, or leave it blank.';
    }
    if ($zenx_rp_values['competitor_name'] === '' || strlen($zenx_rp_values['competitor_name']) > 192) {
        $errors[] = 'Please enter the competitor / store name.';
    }
    $priceRaw = str_replace(['$', ',', ' '], '', $zenx_rp_values['competitor_price']);
    $price = is_numeric($priceRaw) ? (float)$priceRaw : 0.0;
    if ($price <= 0 || $price > 9999999) {
        $errors[] = 'Please enter the competitor price (for example 123.45).';
    }
    if ($zenx_rp_values['competitor_url'] !== '') {
        $scheme = strtolower((string)parse_url($zenx_rp_values['competitor_url'], PHP_URL_SCHEME));
        if (!in_array($scheme, ['http', 'https'], true)
            || filter_var($zenx_rp_values['competitor_url'], FILTER_VALIDATE_URL) === false
            || strlen($zenx_rp_values['competitor_url']) > 1024) {
            $errors[] = 'Please enter a valid competitor link starting with http:// or https://, or leave it blank.';
        }
    }
    if ($zenx_rp_values['competitor_url'] === '' && $zenx_rp_values['proof_notes'] === '') {
        $errors[] = 'Proof of advertised price is required: paste the competitor link or describe the proof (ad, quote, screenshot details).';
    }
    if (strlen($zenx_rp_values['proof_notes']) > 5000 || strlen($zenx_rp_values['competitor_location']) > 255) {
        $errors[] = 'One of the fields is too long. Please shorten it and try again.';
    }

    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
    if ($errors === [] && ZenxReportPriceManager::rateLimitExceeded($ip, $zenx_rp_values['customer_email'])) {
        $errors[] = 'We have received several price reports from you recently. Please wait a bit, or contact the store for help.';
    }

    if ($errors !== []) {
        $zenx_rp_error = true;
        foreach ($errors as $msg) {
            $messageStack->add('report_a_price', $msg, 'error');
        }
    } else {
        $data = $zenx_rp_values + [
            'products_id' => (int)$zenx_rp_product['products_id'],
            'products_name' => (string)$zenx_rp_product['products_name'],
            'products_model' => (string)$zenx_rp_product['products_model'],
            'competitor_price' => $price,
            'customers_id' => !empty($_SESSION['customer_id']) ? (int)$_SESSION['customer_id'] : null,
            'ip_address' => $ip,
            'user_agent' => (string)($_SERVER['HTTP_USER_AGENT'] ?? ''),
        ];
        $id = ZenxReportPriceManager::insert($data);
        if ($id > 0) {
            // Gated inside: no zen_mail() call unless email toggle + SEND_EMAILS are on.
            ZenxReportPriceManager::sendNotification($id, $data);
            $zco_notifier->notify('NOTIFY_REPORT_A_PRICE_SUBMITTED', $id, $data);
            zen_redirect(zen_href_link(FILENAME_REPORT_A_PRICE,
                'action=success&products_id=' . (int)$zenx_rp_product['products_id'], 'SSL'));
        }
        $zenx_rp_error = true;
        $messageStack->add('report_a_price',
            'Your price report could not be saved. Please contact the store for help.', 'error');
    }
}

$breadcrumb->add(NAVBAR_TITLE);
$zco_notifier->notify('NOTIFY_HEADER_END_REPORT_A_PRICE');
