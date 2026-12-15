<?php
/** Tools > Report a Price: Beat-a-Price submissions + settings. */
require 'includes/application_top.php';
global $db, $messageStack;

require_once dirname(__DIR__) . '/catalog/includes/classes/JnsReportPriceManager.php';
JnsReportPriceManager::ensureSchema();

function jns_rp_e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function jns_rp_save($key, $value) {
    global $db;
    // Insert if the installer has not run yet, otherwise update.
    $check = $db->Execute("SELECT configuration_id FROM " . TABLE_CONFIGURATION
        . " WHERE configuration_key = '" . zen_db_input($key) . "' LIMIT 1");
    if ($check->EOF) {
        $db->Execute("INSERT INTO " . TABLE_CONFIGURATION
            . " (configuration_title, configuration_key, configuration_value, configuration_description,"
            . " configuration_group_id, sort_order, date_added) VALUES ('" . zen_db_input($key) . "', '"
            . zen_db_input($key) . "', '" . zen_db_input($value)
            . "', 'Managed on Tools > Report a Price.', (SELECT configuration_group_id FROM " . TABLE_CONFIGURATION_GROUP . " WHERE configuration_group_title = 'zenX Report a Price' LIMIT 1), 10, NOW())");
    } else {
        $db->Execute("UPDATE " . TABLE_CONFIGURATION . " SET configuration_value = '"
            . zen_db_input($value) . "' WHERE configuration_key = '" . zen_db_input($key) . "'");
    }
}
function jns_rp_check_token() {
    global $messageStack;
    if (!isset($_POST['securityToken'])
        || !hash_equals((string)($_SESSION['securityToken'] ?? ''), (string)$_POST['securityToken'])) {
        $messageStack->add_session('Security token mismatch. Please try again.', 'error');
        zen_redirect(zen_href_link(FILENAME_JNS_REPORT_PRICE));
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    jns_rp_check_token();
    $action = (string)($_POST['jns_rp_action'] ?? '');
    if ($action === 'settings') {
        jns_rp_save('JNS_REPORT_PRICE_ENABLED', !empty($_POST['enabled']) ? '1' : '0');
        jns_rp_save('JNS_REPORT_PRICE_EMAIL_ENABLED', !empty($_POST['email_enabled']) ? '1' : '0');
        $emailTo = trim((string)($_POST['email_to'] ?? ''));
        if ($emailTo === '' || zen_validate_email($emailTo)) {
            jns_rp_save('JNS_REPORT_PRICE_EMAIL_TO', $emailTo);
        } else {
            $messageStack->add_session('Notification email is not a valid address; it was not changed.', 'error');
        }
        $limit = max(1, min(50, (int)($_POST['rate_limit'] ?? 5)));
        jns_rp_save('JNS_REPORT_PRICE_RATE_LIMIT', (string)$limit);
        $guarantee = trim((string)($_POST['guarantee_text'] ?? ''));
        jns_rp_save('JNS_REPORT_PRICE_GUARANTEE_TEXT',
            $guarantee !== '' ? $guarantee : JnsReportPriceManager::GUARANTEE_DEFAULT);
        $db->Execute("DELETE FROM " . TABLE_DB_CACHE);
        $messageStack->add_session('Report a Price settings saved.', 'success');
    } elseif ($action === 'status') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0 && JnsReportPriceManager::updateStatus($id, (string)($_POST['status'] ?? ''),
                isset($_POST['admin_notes']) ? trim((string)$_POST['admin_notes']) : null)) {
            $messageStack->add_session('Submission #' . $id . ' updated.', 'success');
        } else {
            $messageStack->add_session('Could not update that submission.', 'error');
        }
        zen_redirect(zen_href_link(FILENAME_JNS_REPORT_PRICE, 'id=' . $id));
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            JnsReportPriceManager::delete($id);
            $messageStack->add_session('Submission #' . $id . ' deleted.', 'success');
        }
    }
    zen_redirect(zen_href_link(FILENAME_JNS_REPORT_PRICE));
}

$enabled = JnsReportPriceManager::enabled();
$emailEnabled = JnsReportPriceManager::setting('JNS_REPORT_PRICE_EMAIL_ENABLED', '0') === '1';
$emailTo = JnsReportPriceManager::setting('JNS_REPORT_PRICE_EMAIL_TO');
$rateLimit = JnsReportPriceManager::rateLimit();
$guarantee = JnsReportPriceManager::guaranteeText();
$sendEmails = defined('SEND_EMAILS') ? SEND_EMAILS : '';
$counts = JnsReportPriceManager::countsByStatus();
$detailId = (int)($_GET['id'] ?? 0);
$detail = $detailId > 0 ? JnsReportPriceManager::get($detailId) : null;
$filter = (string)($_GET['status'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$list = JnsReportPriceManager::listing($filter, $page, 50);
$pages = max(1, (int)ceil($list['total'] / 50));
$token = jns_rp_e($_SESSION['securityToken'] ?? '');
?>
<!doctype html>
<html <?php echo HTML_PARAMS; ?>>
<head>
<meta charset="<?php echo CHARSET; ?>">
<title>Report a Price</title>
<?php require DIR_WS_INCLUDES . 'admin_html_head.php'; ?>
</head>
<body>
<?php require DIR_WS_INCLUDES . 'header.php'; ?>
<div class="container-fluid">
<h1>Beat-a-Price Guarantee — Report a Price</h1>
<p>Customers report a competitor's out-the-door price from the product page
(one “Report a Price” link). Every submission is stored here; email is only a
notification.</p>

<div class="panel panel-default"><div class="panel-body">
<h2>Settings</h2>
<?php if (!$emailEnabled || $sendEmails !== 'true') { ?>
<div class="alert alert-warning">Email notifications are currently
<strong>not being sent</strong>
(<?php echo !$emailEnabled ? 'notification toggle is off' : 'store SEND_EMAILS is off'; ?>).
Submissions are still saved below.</div>
<?php } else { ?>
<div class="alert alert-success">Email notifications are on.</div>
<?php } ?>
<form method="post" action="<?php echo zen_href_link(FILENAME_JNS_REPORT_PRICE); ?>">
<input type="hidden" name="securityToken" value="<?php echo $token; ?>">
<input type="hidden" name="jns_rp_action" value="settings">
<div class="form-group"><label>
<input type="checkbox" name="enabled" value="1"<?php echo $enabled ? ' checked' : ''; ?>>
 Enable Report a Price on the storefront</label></div>
<div class="form-group"><label>
<input type="checkbox" name="email_enabled" value="1"<?php echo $emailEnabled ? ' checked' : ''; ?>>
 Email the store on each submission</label>
<span class="help-block">Also requires Configuration &gt; E-Mail Options &gt; Send E-Mails = true.</span></div>
<div class="form-group">
<label for="email_to">Notification email (blank = store email<?php echo defined('EMAIL_FROM') ? ': ' . jns_rp_e(EMAIL_FROM) : ''; ?>)</label>
<input type="email" class="form-control" id="email_to" name="email_to" style="max-width:420px"
 value="<?php echo jns_rp_e($emailTo); ?>"></div>
<div class="form-group">
<label for="rate_limit">Max submissions per hour (per IP / email)</label>
<input type="number" class="form-control" id="rate_limit" name="rate_limit" min="1" max="50"
 style="max-width:140px" value="<?php echo $rateLimit; ?>"></div>
<div class="form-group">
<label for="guarantee_text">Beat-a-Price Guarantee text (product page + form)</label>
<textarea class="form-control" id="guarantee_text" name="guarantee_text" rows="2"
 style="max-width:760px"><?php echo jns_rp_e($guarantee); ?></textarea></div>
<button type="submit" class="btn btn-primary">Save Settings</button>
</form>
</div></div>

<?php if ($detail !== null) { ?>
<div class="panel panel-default"><div class="panel-body">
<h2>Submission #<?php echo (int)$detail['id']; ?> — <?php echo jns_rp_e($detail['status']); ?></h2>
<table class="table table-bordered" style="max-width:900px">
<tr><th style="width:220px">Date</th><td><?php echo jns_rp_e($detail['date_added']); ?></td></tr>
<tr><th>Product</th><td><?php echo jns_rp_e($detail['products_name']); ?>
 (<?php echo jns_rp_e($detail['products_model']); ?>, ID <?php echo (int)$detail['products_id']; ?>)</td></tr>
<tr><th>Customer</th><td><?php echo jns_rp_e($detail['customer_name']); ?>
 &lt;<?php echo jns_rp_e($detail['customer_email']); ?>&gt;
 <?php echo $detail['customer_phone'] !== '' ? '· ' . jns_rp_e($detail['customer_phone']) : ''; ?></td></tr>
<tr><th>Competitor</th><td><?php echo jns_rp_e($detail['competitor_name']); ?>
 <?php echo $detail['competitor_location'] !== '' ? '· ' . jns_rp_e($detail['competitor_location']) : ''; ?></td></tr>
<tr><th>Competitor price</th><td>$<?php echo number_format((float)$detail['competitor_price'], 2); ?></td></tr>
<tr><th>Competitor URL</th><td><?php echo $detail['competitor_url'] !== ''
    ? '<a href="' . jns_rp_e($detail['competitor_url']) . '" target="_blank" rel="noopener noreferrer">'
      . jns_rp_e($detail['competitor_url']) . '</a>' : '—'; ?></td></tr>
<tr><th>Proof / notes</th><td><?php echo nl2br(jns_rp_e($detail['proof_notes'])); ?></td></tr>
<tr><th>Email sent</th><td><?php echo !empty($detail['email_sent']) ? 'Yes' : 'No'; ?></td></tr>
<tr><th>IP</th><td><?php echo jns_rp_e($detail['ip_address']); ?></td></tr>
</table>
<form method="post" action="<?php echo zen_href_link(FILENAME_JNS_REPORT_PRICE); ?>" style="display:inline-block">
<input type="hidden" name="securityToken" value="<?php echo $token; ?>">
<input type="hidden" name="jns_rp_action" value="status">
<input type="hidden" name="id" value="<?php echo (int)$detail['id']; ?>">
<label>Status
<select name="status" class="form-control" style="display:inline-block;width:auto">
<?php foreach (JnsReportPriceManager::STATUSES as $s) { ?>
<option value="<?php echo $s; ?>"<?php echo $detail['status'] === $s ? ' selected' : ''; ?>><?php echo ucfirst($s); ?></option>
<?php } ?>
</select></label>
<div class="form-group" style="margin-top:8px">
<label for="admin_notes">Admin notes</label>
<textarea class="form-control" id="admin_notes" name="admin_notes" rows="3"
 style="max-width:760px"><?php echo jns_rp_e($detail['admin_notes']); ?></textarea></div>
<button type="submit" class="btn btn-primary">Update Submission</button>
</form>
<form method="post" action="<?php echo zen_href_link(FILENAME_JNS_REPORT_PRICE); ?>"
 style="display:inline-block;margin-left:8px"
 onsubmit="return confirm('Delete submission #<?php echo (int)$detail['id']; ?>?');">
<input type="hidden" name="securityToken" value="<?php echo $token; ?>">
<input type="hidden" name="jns_rp_action" value="delete">
<input type="hidden" name="id" value="<?php echo (int)$detail['id']; ?>">
<button type="submit" class="btn btn-danger">Delete</button>
</form>
<p style="margin-top:12px"><a href="<?php echo zen_href_link(FILENAME_JNS_REPORT_PRICE); ?>">&larr; All submissions</a></p>
</div></div>
<?php } ?>

<h2>Submissions (<?php echo (int)$list['total']; ?>)</h2>
<p>
<a href="<?php echo zen_href_link(FILENAME_JNS_REPORT_PRICE); ?>">All</a>
<?php foreach (JnsReportPriceManager::STATUSES as $s) { ?>
 · <a href="<?php echo zen_href_link(FILENAME_JNS_REPORT_PRICE, 'status=' . $s); ?>">
<?php echo ucfirst($s); ?> (<?php echo (int)$counts[$s]; ?>)</a>
<?php } ?>
</p>
<?php if ($list['rows'] === []) { ?>
<p>No submissions<?php echo $filter !== '' ? ' with status “' . jns_rp_e($filter) . '”' : ''; ?> yet.</p>
<?php } else { ?>
<table class="table table-striped">
<thead><tr><th>#</th><th>Date</th><th>Product</th><th>Customer</th>
<th>Competitor</th><th>Price</th><th>Status</th><th></th></tr></thead>
<tbody>
<?php foreach ($list['rows'] as $row) { ?>
<tr>
<td><?php echo (int)$row['id']; ?></td>
<td><?php echo jns_rp_e($row['date_added']); ?></td>
<td><?php echo jns_rp_e($row['products_name']); ?><br>
<span class="text-muted"><?php echo jns_rp_e($row['products_model']); ?></span></td>
<td><?php echo jns_rp_e($row['customer_name']); ?><br>
<span class="text-muted"><?php echo jns_rp_e($row['customer_email']); ?></span></td>
<td><?php echo jns_rp_e($row['competitor_name']); ?></td>
<td>$<?php echo number_format((float)$row['competitor_price'], 2); ?></td>
<td><?php echo jns_rp_e($row['status']); ?></td>
<td><a class="btn btn-default btn-sm"
 href="<?php echo zen_href_link(FILENAME_JNS_REPORT_PRICE, 'id=' . (int)$row['id']); ?>">View</a></td>
</tr>
<?php } ?>
</tbody></table>
<?php if ($pages > 1) { ?>
<p>Page <?php echo $page; ?> of <?php echo $pages; ?>
<?php if ($page > 1) { ?> · <a href="<?php echo zen_href_link(FILENAME_JNS_REPORT_PRICE,
    'status=' . urlencode($filter) . '&page=' . ($page - 1)); ?>">Previous</a><?php } ?>
<?php if ($page < $pages) { ?> · <a href="<?php echo zen_href_link(FILENAME_JNS_REPORT_PRICE,
    'status=' . urlencode($filter) . '&page=' . ($page + 1)); ?>">Next</a><?php } ?>
</p>
<?php } } ?>
</div>
<?php require DIR_WS_INCLUDES . 'footer.php'; ?>
</body>
</html>
<?php require DIR_WS_INCLUDES . 'application_bottom.php'; ?>
