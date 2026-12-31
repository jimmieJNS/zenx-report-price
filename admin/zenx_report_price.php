<?php
if (!defined('IS_ADMIN_FLAG') && !is_file('includes/application_top.php')) { die('Illegal Access'); }
/** @license GNU General Public License v2.0 (GPL-2.0) — see LICENSE */
/** Tools > Report a Price: Beat-a-Price submissions + settings. */
require 'includes/application_top.php';
global $db, $messageStack;

require_once dirname(__DIR__) . '/catalog/includes/classes/ZenxReportPriceManager.php';
ZenxReportPriceManager::ensureSchema();

function zenx_rp_e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function zenx_rp_save($key, $value) {
    global $db;
    // Dual-write: keep any pre-rename legacy JNS_ row in sync so older
    // companion code reading it sees the same value.
    if (strpos((string)$key, 'ZENX_') === 0) {
        $legacy = 'JNS_' . substr((string)$key, 5);
        $db->Execute("UPDATE " . TABLE_CONFIGURATION . " SET configuration_value = '"
            . zen_db_input($value) . "', last_modified = NOW() WHERE configuration_key = '"
            . zen_db_input($legacy) . "'");
    }
    // Insert if the installer has not run yet, otherwise update.
    $check = $db->Execute("SELECT configuration_id FROM " . TABLE_CONFIGURATION
        . " WHERE configuration_key = '" . zen_db_input($key) . "' LIMIT 1");
    if ($check->EOF) {
        $db->Execute("INSERT INTO " . TABLE_CONFIGURATION
            . " (configuration_title, configuration_key, configuration_value, configuration_description,"
            . " configuration_group_id, sort_order, date_added) VALUES ('" . zen_db_input($key) . "', '"
            . zen_db_input($key) . "', '" . zen_db_input($value)
            . "', 'Managed on Tools > Report a Price.', 902, 10, NOW())");
    } else {
        $db->Execute("UPDATE " . TABLE_CONFIGURATION . " SET configuration_value = '"
            . zen_db_input($value) . "' WHERE configuration_key = '" . zen_db_input($key) . "'");
    }
}
function zenx_rp_check_token() {
    global $messageStack;
    if (!isset($_POST['securityToken'])
        || !hash_equals((string)($_SESSION['securityToken'] ?? ''), (string)$_POST['securityToken'])) {
        $messageStack->add_session('Security token mismatch. Please try again.', 'error');
        zen_redirect(zen_href_link(FILENAME_ZENX_REPORT_PRICE));
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    zenx_rp_check_token();
    $action = (string)($_POST['zenx_rp_action'] ?? '');
    if ($action === 'settings') {
        zenx_rp_save('ZENX_REPORT_PRICE_ENABLED', !empty($_POST['enabled']) ? '1' : '0');
        zenx_rp_save('ZENX_REPORT_PRICE_EMAIL_ENABLED', !empty($_POST['email_enabled']) ? '1' : '0');
        $emailTo = trim((string)($_POST['email_to'] ?? ''));
        if ($emailTo === '' || zen_validate_email($emailTo)) {
            zenx_rp_save('ZENX_REPORT_PRICE_EMAIL_TO', $emailTo);
        } else {
            $messageStack->add_session('Notification email is not a valid address; it was not changed.', 'error');
        }
        $limit = max(1, min(50, (int)($_POST['rate_limit'] ?? 5)));
        zenx_rp_save('ZENX_REPORT_PRICE_RATE_LIMIT', (string)$limit);
        $guarantee = trim((string)($_POST['guarantee_text'] ?? ''));
        zenx_rp_save('ZENX_REPORT_PRICE_GUARANTEE_TEXT',
            $guarantee !== '' ? $guarantee : ZenxReportPriceManager::GUARANTEE_DEFAULT);
        $db->Execute("DELETE FROM " . TABLE_DB_CACHE);
        $messageStack->add_session('Report a Price settings saved.', 'success');
    } elseif ($action === 'status') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0 && ZenxReportPriceManager::updateStatus($id, (string)($_POST['status'] ?? ''),
                isset($_POST['admin_notes']) ? trim((string)$_POST['admin_notes']) : null)) {
            $messageStack->add_session('Submission #' . $id . ' updated.', 'success');
        } else {
            $messageStack->add_session('Could not update that submission.', 'error');
        }
        zen_redirect(zen_href_link(FILENAME_ZENX_REPORT_PRICE, 'id=' . $id));
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            ZenxReportPriceManager::delete($id);
            $messageStack->add_session('Submission #' . $id . ' deleted.', 'success');
        }
    }
    zen_redirect(zen_href_link(FILENAME_ZENX_REPORT_PRICE));
}

$enabled = ZenxReportPriceManager::enabled();
$emailEnabled = ZenxReportPriceManager::setting('ZENX_REPORT_PRICE_EMAIL_ENABLED', '0') === '1';
$emailTo = ZenxReportPriceManager::setting('ZENX_REPORT_PRICE_EMAIL_TO');
$rateLimit = ZenxReportPriceManager::rateLimit();
$guarantee = ZenxReportPriceManager::guaranteeText();
$sendEmails = defined('SEND_EMAILS') ? SEND_EMAILS : '';
$counts = ZenxReportPriceManager::countsByStatus();
$detailId = (int)($_GET['id'] ?? 0);
$detail = $detailId > 0 ? ZenxReportPriceManager::get($detailId) : null;
$filter = (string)($_GET['status'] ?? '');
$zrpPage = max(1, (int)($_GET['page'] ?? 1));
$list = ZenxReportPriceManager::listing($filter, $zrpPage, 50);
$pages = max(1, (int)ceil($list['total'] / 50));
$token = zenx_rp_e($_SESSION['securityToken'] ?? '');
?>
<!doctype html>
<html <?php echo HTML_PARAMS; ?>>
<head>
<meta charset="<?php echo CHARSET; ?>">
<title>Report a Price</title>
<?php require DIR_WS_INCLUDES . 'admin_html_head.php'; ?>
<style>
.zenx-rp-tabs{position:sticky;top:0;z-index:30;display:flex;flex-wrap:wrap;gap:6px;padding:10px 0;margin:14px 0;background:inherit}
.zenx-rp-tab{appearance:none;border:1px solid #337ab7;background:#fff;color:#23527c;border-radius:999px;padding:8px 18px;font-weight:600;cursor:pointer}
.zenx-rp-tab:hover{background:#eaf2fb}.zenx-rp-tab.active{background:#337ab7;color:#fff}
.zenx-rp-pane{display:none}.zenx-rp-pane.active{display:block}
.zenx-rp-toolbar{position:sticky;top:52px;z-index:25;display:flex;flex-wrap:wrap;gap:8px;align-items:center;padding:10px;border:1px solid #ddd;border-radius:8px;margin-bottom:14px;background:#f7f7f7}
.zenx-rp-toolbar input[type=search]{max-width:340px}
.zenx-rp-cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;margin-bottom:16px}
.zenx-rp-card{border:1px solid #ddd;border-radius:8px;padding:14px 16px;background:#fff}
.zenx-rp-card h3{margin:0 0 6px;font-size:14px;text-transform:uppercase;letter-spacing:.04em;color:#666}
.zenx-rp-card .zenx-rp-big{font-size:22px;font-weight:700}
.zenx-rp-row{display:grid;grid-template-columns:minmax(220px,1fr) minmax(240px,1.4fr);gap:8px 24px;align-items:center;padding:12px 0;border-bottom:1px solid #e5e5e5}
.zenx-rp-row label{margin:0}.zenx-rp-help{display:block;font-weight:400;color:#666;margin-top:3px}
.zenx-rp-section{border:1px solid #ddd;border-radius:8px;padding:6px 18px 14px;margin-bottom:16px;background:#fff}
.zenx-rp-section>summary{cursor:pointer;font-size:18px;font-weight:600;padding:12px 0}
.zenx-rp-savebar{position:sticky;bottom:0;z-index:25;display:flex;flex-wrap:wrap;gap:12px;align-items:center;padding:12px 0;background:inherit}
.zenx-rp-unsaved{display:none;color:#8a6d3b;font-weight:600}.zenx-rp-unsaved.show{display:inline}
.zenx-rp-badge{display:inline-block;border-radius:999px;padding:2px 10px;font-weight:600;background:#eaf2fb;color:#23527c}
.zenx-rp-badge.ok{background:#dff0d8;color:#2d662d}.zenx-rp-badge.bad{background:#f2dede;color:#8b2e2e}
.zenx-rp-badge.warn{background:#fcf8e3;color:#8a6d3b}
.zenx-rp-detail{display:grid;grid-template-columns:minmax(180px,.7fr) minmax(240px,1.6fr);gap:0 24px}
.zenx-rp-detail dt,.zenx-rp-detail dd{padding:9px 0;border-bottom:1px solid #e5e5e5;margin:0}
@media(max-width:700px){.zenx-rp-row,.zenx-rp-detail{grid-template-columns:1fr}}
@media(prefers-color-scheme:dark){
 .zenx-rp-tab{background:#2b3440;color:#cfe3f7;border-color:#5b8dc0}.zenx-rp-tab:hover{background:#364454}.zenx-rp-tab.active{background:#2f6fb3;color:#fff}
 .zenx-rp-toolbar{background:#232b35;border-color:#44515f}.zenx-rp-section,.zenx-rp-card{background:#232b35;border-color:#44515f}
 .zenx-rp-row,.zenx-rp-detail dt,.zenx-rp-detail dd{border-color:#3a4653}.zenx-rp-help,.zenx-rp-card h3{color:#aeb9c4}
 .zenx-rp-badge{background:#2b3440;color:#cfe3f7}.zenx-rp-badge.ok{background:#24402a;color:#b7e1b7}.zenx-rp-badge.bad{background:#4a2b2b;color:#f0c0c0}
 .zenx-rp-badge.warn{background:#4a4020;color:#f0d98c}.zenx-rp-unsaved{color:#f0c36d}
}
html[data-theme="dark"] .zenx-rp-tab,body.dark .zenx-rp-tab{background:#2b3440;color:#cfe3f7;border-color:#5b8dc0}
html[data-theme="dark"] .zenx-rp-tab.active,body.dark .zenx-rp-tab.active{background:#2f6fb3;color:#fff}
html[data-theme="dark"] .zenx-rp-toolbar,body.dark .zenx-rp-toolbar{background:#232b35;border-color:#44515f}
html[data-theme="dark"] .zenx-rp-section,body.dark .zenx-rp-section,html[data-theme="dark"] .zenx-rp-card,body.dark .zenx-rp-card{background:#232b35;border-color:#44515f}
html[data-theme="dark"] .zenx-rp-row,body.dark .zenx-rp-row{border-color:#3a4653}
html[data-theme="dark"] .zenx-rp-help,body.dark .zenx-rp-help,html[data-theme="dark"] .zenx-rp-card h3,body.dark .zenx-rp-card h3{color:#aeb9c4}
html[data-theme="dark"] .zenx-rp-badge.ok,body.dark .zenx-rp-badge.ok{background:#24402a;color:#b7e1b7}
html[data-theme="dark"] .zenx-rp-badge.bad,body.dark .zenx-rp-badge.bad{background:#4a2b2b;color:#f0c0c0}
html[data-theme="dark"] .zenx-rp-badge.warn,body.dark .zenx-rp-badge.warn{background:#4a4020;color:#f0d98c}
</style>
</head>
<body>
<?php require DIR_WS_INCLUDES . 'header.php'; ?>
<div class="container-fluid">
<h1>zenX Beat-a-Price Guarantee — Report a Price</h1>
<p>Customers report a competitor's out-the-door price from the product page
(one “Report a Price” link). Every submission is stored here; email is only a
notification.</p>

<div class="zenx-rp-cards">
<div class="zenx-rp-card"><h3>Submissions shown</h3><div class="zenx-rp-big"><?php echo (int)$list['total']; ?></div></div>
<?php foreach (ZenxReportPriceManager::STATUSES as $s) { ?>
<div class="zenx-rp-card"><h3><?php echo ucfirst($s); ?></h3><div class="zenx-rp-big"><?php echo (int)$counts[$s]; ?></div></div>
<?php } ?>
<div class="zenx-rp-card"><h3>Storefront</h3><div class="zenx-rp-big"><span class="zenx-rp-badge <?php echo $enabled ? 'ok' : 'bad'; ?>"><?php echo $enabled ? 'Enabled' : 'Off'; ?></span></div></div>
<div class="zenx-rp-card"><h3>Email notices</h3><div class="zenx-rp-big"><span class="zenx-rp-badge <?php echo ($emailEnabled && $sendEmails === 'true') ? 'ok' : 'warn'; ?>"><?php echo ($emailEnabled && $sendEmails === 'true') ? 'Sending' : 'Not sending'; ?></span></div></div>
</div>

<nav class="zenx-rp-tabs" aria-label="Report a Price sections">
<button type="button" class="zenx-rp-tab" data-rp-tab="submissions">Submissions</button>
<?php if ($detail !== null) { ?><button type="button" class="zenx-rp-tab" data-rp-tab="detail">Submission #<?php echo (int)$detail['id']; ?></button><?php } ?>
<button type="button" class="zenx-rp-tab" data-rp-tab="settings">Settings</button>
</nav>

<div class="zenx-rp-toolbar">
<label for="zenx-rp-search" style="margin:0">Search this page</label>
<input type="search" id="zenx-rp-search" class="form-control" placeholder="Product, customer, competitor, status…">
<button type="button" class="btn btn-default" id="zenx-rp-expand">Expand all</button>
<button type="button" class="btn btn-default" id="zenx-rp-collapse">Collapse all</button>
</div>

<section class="zenx-rp-pane" data-rp-pane="submissions">
<details class="zenx-rp-section" open>
<summary>Submissions (<?php echo (int)$list['total']; ?>)</summary>
<p>
<a href="<?php echo zen_href_link(FILENAME_ZENX_REPORT_PRICE); ?>"><span class="zenx-rp-badge<?php echo $filter === '' ? ' ok' : ''; ?>">All</span></a>
<?php foreach (ZenxReportPriceManager::STATUSES as $s) { ?>
 <a href="<?php echo zen_href_link(FILENAME_ZENX_REPORT_PRICE, 'status=' . $s); ?>"><span class="zenx-rp-badge<?php echo $filter === $s ? ' ok' : ''; ?>"><?php echo ucfirst($s); ?> (<?php echo (int)$counts[$s]; ?>)</span></a>
<?php } ?>
</p>
<?php if ($list['rows'] === []) { ?>
<p>No submissions<?php echo $filter !== '' ? ' with status “' . zenx_rp_e($filter) . '”' : ''; ?> yet.</p>
<?php } else { ?>
<div class="table-responsive"><table class="table table-striped">
<thead><tr><th>#</th><th>Date</th><th>Product</th><th>Customer</th>
<th>Competitor</th><th>Price</th><th>Status</th><th></th></tr></thead>
<tbody>
<?php foreach ($list['rows'] as $row) { ?>
<tr data-rp-search-row>
<td><?php echo (int)$row['id']; ?></td>
<td><?php echo zenx_rp_e($row['date_added']); ?></td>
<td><?php echo zenx_rp_e($row['products_name']); ?><br>
<span class="text-muted"><?php echo zenx_rp_e($row['products_model']); ?></span></td>
<td><?php echo zenx_rp_e($row['customer_name']); ?><br>
<span class="text-muted"><?php echo zenx_rp_e($row['customer_email']); ?></span></td>
<td><?php echo zenx_rp_e($row['competitor_name']); ?></td>
<td>$<?php echo number_format((float)$row['competitor_price'], 2); ?></td>
<td><span class="zenx-rp-badge"><?php echo zenx_rp_e($row['status']); ?></span></td>
<td><a class="btn btn-default btn-sm"
 href="<?php echo zen_href_link(FILENAME_ZENX_REPORT_PRICE, 'id=' . (int)$row['id']); ?>">View</a></td>
</tr>
<?php } ?>
</tbody></table></div>
<p class="zenx-rp-help" id="zenx-rp-nomatch" style="display:none">No rows on this page match your search.</p>
<?php if ($pages > 1) { ?>
<p>Page <?php echo $zrpPage; ?> of <?php echo $pages; ?>
<?php if ($zrpPage > 1) { ?> · <a href="<?php echo zen_href_link(FILENAME_ZENX_REPORT_PRICE,
    'status=' . urlencode($filter) . '&page=' . ($zrpPage - 1)); ?>">Previous</a><?php } ?>
<?php if ($zrpPage < $pages) { ?> · <a href="<?php echo zen_href_link(FILENAME_ZENX_REPORT_PRICE,
    'status=' . urlencode($filter) . '&page=' . ($zrpPage + 1)); ?>">Next</a><?php } ?>
</p>
<?php } } ?>
</details>
</section>

<?php if ($detail !== null) { ?>
<section class="zenx-rp-pane" data-rp-pane="detail">
<details class="zenx-rp-section" open>
<summary>Submission #<?php echo (int)$detail['id']; ?> <span class="zenx-rp-badge"><?php echo zenx_rp_e($detail['status']); ?></span></summary>
<dl class="zenx-rp-detail">
<dt>Date</dt><dd><?php echo zenx_rp_e($detail['date_added']); ?></dd>
<dt>Product</dt><dd><?php echo zenx_rp_e($detail['products_name']); ?>
 (<?php echo zenx_rp_e($detail['products_model']); ?>, ID <?php echo (int)$detail['products_id']; ?>)</dd>
<dt>Customer</dt><dd><?php echo zenx_rp_e($detail['customer_name']); ?>
 &lt;<?php echo zenx_rp_e($detail['customer_email']); ?>&gt;
 <?php echo $detail['customer_phone'] !== '' ? '· ' . zenx_rp_e($detail['customer_phone']) : ''; ?></dd>
<dt>Competitor</dt><dd><?php echo zenx_rp_e($detail['competitor_name']); ?>
 <?php echo $detail['competitor_location'] !== '' ? '· ' . zenx_rp_e($detail['competitor_location']) : ''; ?></dd>
<dt>Competitor price</dt><dd>$<?php echo number_format((float)$detail['competitor_price'], 2); ?></dd>
<dt>Competitor URL</dt><dd><?php echo $detail['competitor_url'] !== ''
    ? '<a href="' . zenx_rp_e($detail['competitor_url']) . '" target="_blank" rel="noopener noreferrer">'
      . zenx_rp_e($detail['competitor_url']) . '</a>' : '—'; ?></dd>
<dt>Proof / notes</dt><dd><?php echo nl2br(zenx_rp_e($detail['proof_notes'])); ?></dd>
<dt>Email sent</dt><dd><span class="zenx-rp-badge <?php echo !empty($detail['email_sent']) ? 'ok' : 'warn'; ?>"><?php echo !empty($detail['email_sent']) ? 'Yes' : 'No'; ?></span></dd>
<dt>IP</dt><dd><?php echo zenx_rp_e($detail['ip_address']); ?></dd>
</dl>
<form method="post" action="<?php echo zen_href_link(FILENAME_ZENX_REPORT_PRICE); ?>" data-rp-unsaved-form>
<input type="hidden" name="securityToken" value="<?php echo $token; ?>">
<input type="hidden" name="zenx_rp_action" value="status">
<input type="hidden" name="id" value="<?php echo (int)$detail['id']; ?>">
<div class="zenx-rp-row">
<label for="status">Status<span class="zenx-rp-help">Where this submission stands.</span></label>
<div><select name="status" id="status" class="form-control" style="max-width:280px">
<?php foreach (ZenxReportPriceManager::STATUSES as $s) { ?>
<option value="<?php echo $s; ?>"<?php echo $detail['status'] === $s ? ' selected' : ''; ?>><?php echo ucfirst($s); ?></option>
<?php } ?>
</select></div>
</div>
<div class="zenx-rp-row">
<label for="admin_notes">Admin notes<span class="zenx-rp-help">Internal only — the customer never sees these.</span></label>
<div><textarea class="form-control" id="admin_notes" name="admin_notes" rows="3"><?php echo zenx_rp_e($detail['admin_notes']); ?></textarea></div>
</div>
<div class="zenx-rp-savebar">
<button type="submit" class="btn btn-primary">Update Submission</button>
<span class="zenx-rp-unsaved" data-rp-unsaved>Unsaved changes</span>
</div>
</form>
<form method="post" action="<?php echo zen_href_link(FILENAME_ZENX_REPORT_PRICE); ?>"
 onsubmit="return confirm('Delete submission #<?php echo (int)$detail['id']; ?>?');">
<input type="hidden" name="securityToken" value="<?php echo $token; ?>">
<input type="hidden" name="zenx_rp_action" value="delete">
<input type="hidden" name="id" value="<?php echo (int)$detail['id']; ?>">
<button type="submit" class="btn btn-danger">Delete</button>
</form>
<p style="margin-top:12px"><a href="<?php echo zen_href_link(FILENAME_ZENX_REPORT_PRICE); ?>">&larr; All submissions</a></p>
</details>
</section>
<?php } ?>

<section class="zenx-rp-pane" data-rp-pane="settings">
<details class="zenx-rp-section" open>
<summary>Settings</summary>
<?php if (!$emailEnabled || $sendEmails !== 'true') { ?>
<div class="alert alert-warning">Email notifications are currently
<strong>not being sent</strong>
(<?php echo !$emailEnabled ? 'notification toggle is off' : 'store SEND_EMAILS is off'; ?>).
Submissions are still saved.</div>
<?php } else { ?>
<div class="alert alert-success">Email notifications are on.</div>
<?php } ?>
<form method="post" action="<?php echo zen_href_link(FILENAME_ZENX_REPORT_PRICE); ?>" data-rp-unsaved-form>
<input type="hidden" name="securityToken" value="<?php echo $token; ?>">
<input type="hidden" name="zenx_rp_action" value="settings">
<div class="zenx-rp-row">
<label for="enabled">Enable Report a Price<span class="zenx-rp-help">Show the Report a Price link/form on the storefront.</span></label>
<div><input type="checkbox" id="enabled" name="enabled" value="1"<?php echo $enabled ? ' checked' : ''; ?>></div>
</div>
<div class="zenx-rp-row">
<label for="email_enabled">Email the store<span class="zenx-rp-help">Email on each submission. Also requires Configuration &gt; E-Mail Options &gt; Send E-Mails = true.</span></label>
<div><input type="checkbox" id="email_enabled" name="email_enabled" value="1"<?php echo $emailEnabled ? ' checked' : ''; ?>></div>
</div>
<div class="zenx-rp-row">
<label for="email_to">Notification email<span class="zenx-rp-help">Blank = store email<?php echo defined('EMAIL_FROM') ? ': ' . zenx_rp_e(EMAIL_FROM) : ''; ?>.</span></label>
<div><input type="email" class="form-control" id="email_to" name="email_to" style="max-width:420px"
 value="<?php echo zenx_rp_e($emailTo); ?>"></div>
</div>
<div class="zenx-rp-row">
<label for="rate_limit">Max submissions per hour<span class="zenx-rp-help">Per IP / email, 1–50.</span></label>
<div><input type="number" class="form-control" id="rate_limit" name="rate_limit" min="1" max="50"
 style="max-width:140px" value="<?php echo $rateLimit; ?>"></div>
</div>
<div class="zenx-rp-row">
<label for="guarantee_text">Beat-a-Price Guarantee text<span class="zenx-rp-help">Shown on the product page and the form. Blank restores the default.</span></label>
<div><textarea class="form-control" id="guarantee_text" name="guarantee_text" rows="2"><?php echo zenx_rp_e($guarantee); ?></textarea></div>
</div>
<div class="zenx-rp-savebar">
<button type="submit" class="btn btn-primary">Save Settings</button>
<span class="zenx-rp-unsaved" data-rp-unsaved>Unsaved changes</span>
</div>
</form>
</details>
</section>
</div>
<script>
(function(){
 var tabs=[].slice.call(document.querySelectorAll('[data-rp-tab]'));
 var panes=[].slice.call(document.querySelectorAll('[data-rp-pane]'));
 function show(name){
  tabs.forEach(function(t){t.classList.toggle('active',t.getAttribute('data-rp-tab')===name);});
  panes.forEach(function(p){p.classList.toggle('active',p.getAttribute('data-rp-pane')===name);});
  try{history.replaceState(null,'','#'+name);}catch(e){}
 }
 tabs.forEach(function(t){t.addEventListener('click',function(){show(t.getAttribute('data-rp-tab'));});});
 var start=(location.hash||'').replace('#','');
 <?php if ($detail !== null) { ?>if(!start)start='detail';<?php } ?>
 if(!panes.some(function(p){return p.getAttribute('data-rp-pane')===start;}))start='submissions';
 show(start);
 var search=document.getElementById('zenx-rp-search');
 if(search){search.addEventListener('input',function(){
  var q=search.value.trim().toLowerCase(),visible=0;
  document.querySelectorAll('[data-rp-search-row]').forEach(function(r){
   var hit=!q||r.textContent.toLowerCase().indexOf(q)>-1;
   r.style.display=hit?'':'none';if(hit)visible++;
  });
  var nm=document.getElementById('zenx-rp-nomatch');
  if(nm)nm.style.display=(q&&visible===0)?'':'none';
 });}
 function setAll(open){document.querySelectorAll('.zenx-rp-section').forEach(function(d){d.open=open;});}
 var ex=document.getElementById('zenx-rp-expand'),co=document.getElementById('zenx-rp-collapse');
 if(ex)ex.addEventListener('click',function(){setAll(true);});
 if(co)co.addEventListener('click',function(){setAll(false);});
 var dirty=false;
 document.querySelectorAll('[data-rp-unsaved-form]').forEach(function(form){
  form.addEventListener('input',function(){
   dirty=true;
   var flag=form.querySelector('[data-rp-unsaved]');if(flag)flag.classList.add('show');
  });
  form.addEventListener('submit',function(){dirty=false;});
 });
 window.addEventListener('beforeunload',function(e){if(dirty){e.preventDefault();e.returnValue='';}});
})();
</script>
<?php require DIR_WS_INCLUDES . 'footer.php'; ?>
</body>
</html>
<?php require DIR_WS_INCLUDES . 'application_bottom.php'; ?>
