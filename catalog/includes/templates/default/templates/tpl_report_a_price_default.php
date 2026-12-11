<?php
/** zenX Beat-a-Price Guarantee / Report a Price form (Bootstrap 5 markup;
 *  no template CSS edits needed — utility classes only). */
if (!defined('IS_ADMIN_FLAG')) { die('Illegal Access'); }
$jns_rp_e = static fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
$v = $jns_rp_values ?? [];
?>
<div class="centerColumn" id="reportAPrice">
  <h1 class="h2 fw-bold mb-3">Report a Price</h1>

  <div class="alert alert-success" role="note">
    <strong><?= $jns_rp_e($jns_rp_guarantee ?? "Beat-a-Price Guarantee: We'll beat any competitor's out-the-door price on identical products. (Proof of advertised price required.)") ?></strong>
  </div>

  <?php if (!empty($jns_rp_success)) { ?>
    <div class="alert alert-success" role="status"><?= $jns_rp_e(TEXT_SUCCESS) ?></div>
    <?php if (!empty($jns_rp_product)) { ?>
      <p><a class="btn btn-primary" href="<?= $jns_rp_e(zen_href_link(zen_get_info_page((int)$jns_rp_product['products_id']), 'products_id=' . (int)$jns_rp_product['products_id'])) ?>">Back to <?= $jns_rp_e($jns_rp_product['products_name']) ?></a></p>
    <?php } ?>
  <?php } elseif (empty($jns_rp_enabled)) { ?>
    <div class="alert alert-warning" role="status"><?= $jns_rp_e(TEXT_UNAVAILABLE) ?></div>
  <?php } elseif (empty($jns_rp_product)) { ?>
    <div class="alert alert-warning" role="status"><?= $jns_rp_e(TEXT_NO_PRODUCT) ?></div>
  <?php } else { ?>

    <div class="card mb-4">
      <div class="card-body d-flex gap-3 align-items-center">
        <?php if (!empty($jns_rp_product['products_image'])) { ?>
          <img src="<?= $jns_rp_e(DIR_WS_IMAGES . $jns_rp_product['products_image']) ?>"
               alt="<?= $jns_rp_e($jns_rp_product['products_name']) ?>"
               class="img-thumbnail" style="max-width:96px;max-height:96px;object-fit:contain">
        <?php } ?>
        <div>
          <div class="text-muted small">Product</div>
          <a class="fw-bold" href="<?= $jns_rp_e(zen_href_link(zen_get_info_page((int)$jns_rp_product['products_id']), 'products_id=' . (int)$jns_rp_product['products_id'])) ?>"><?= $jns_rp_e($jns_rp_product['products_name']) ?></a>
          <?php if (!empty($jns_rp_product['products_model'])) { ?>
            <div class="text-muted small">Model: <?= $jns_rp_e($jns_rp_product['products_model']) ?></div>
          <?php } ?>
        </div>
      </div>
    </div>

    <?php if ($messageStack->size('report_a_price') > 0) { echo $messageStack->output('report_a_price'); } ?>

    <?php echo zen_draw_form('report_a_price', zen_href_link(FILENAME_REPORT_A_PRICE,
        'action=send&products_id=' . (int)$jns_rp_product['products_id'], 'SSL'), 'post',
        'class="jns-report-price-form" novalidate'); ?>
    <input type="hidden" name="products_id" value="<?= (int)$jns_rp_product['products_id'] ?>">
    <?php // Honeypots: humans never see or fill these. ?>
    <div class="visually-hidden" aria-hidden="true">
      <label>Website <input type="text" name="jns_rp_website" value="" tabindex="-1" autocomplete="off"></label>
      <label>Leave empty <input type="text" name="<?= $jns_rp_e($_SESSION['antispam_fieldname'] ?? 'should_be_empty') ?>" value="" tabindex="-1" autocomplete="off"></label>
    </div>

    <div class="row g-3">
      <div class="col-md-6">
        <label class="form-label" for="jns-rp-name">Your Full Name <span class="text-danger" aria-hidden="true">*</span></label>
        <input class="form-control" type="text" id="jns-rp-name" name="customer_name" required maxlength="128"
               autocomplete="name" value="<?= $jns_rp_e($v['customer_name'] ?? '') ?>">
      </div>
      <div class="col-md-6">
        <label class="form-label" for="jns-rp-email">Email Address <span class="text-danger" aria-hidden="true">*</span></label>
        <input class="form-control" type="email" id="jns-rp-email" name="customer_email" required maxlength="192"
               autocomplete="email" value="<?= $jns_rp_e($v['customer_email'] ?? '') ?>">
      </div>
      <div class="col-md-6">
        <label class="form-label" for="jns-rp-phone">Phone</label>
        <input class="form-control" type="tel" id="jns-rp-phone" name="customer_phone" maxlength="64"
               autocomplete="tel" value="<?= $jns_rp_e($v['customer_phone'] ?? '') ?>">
      </div>
      <div class="col-md-6">
        <label class="form-label" for="jns-rp-competitor">Competitor / Store Name <span class="text-danger" aria-hidden="true">*</span></label>
        <input class="form-control" type="text" id="jns-rp-competitor" name="competitor_name" required maxlength="192"
               value="<?= $jns_rp_e($v['competitor_name'] ?? '') ?>">
      </div>
      <div class="col-md-6">
        <label class="form-label" for="jns-rp-price">Competitor Out-the-Door Price <span class="text-danger" aria-hidden="true">*</span></label>
        <div class="input-group">
          <span class="input-group-text">$</span>
          <input class="form-control" type="text" inputmode="decimal" id="jns-rp-price" name="competitor_price"
                 required placeholder="123.45" value="<?= $jns_rp_e($v['competitor_price'] ?? '') ?>">
        </div>
      </div>
      <div class="col-md-6">
        <label class="form-label" for="jns-rp-location">Competitor Location</label>
        <input class="form-control" type="text" id="jns-rp-location" name="competitor_location" maxlength="255"
               placeholder="City / store location (if not online)" value="<?= $jns_rp_e($v['competitor_location'] ?? '') ?>">
      </div>
      <div class="col-12">
        <label class="form-label" for="jns-rp-url">Link to Advertised Price (proof)</label>
        <input class="form-control" type="url" id="jns-rp-url" name="competitor_url" maxlength="1024"
               placeholder="https://…" value="<?= $jns_rp_e($v['competitor_url'] ?? '') ?>">
        <div class="form-text">Paste the competitor link, or describe the proof below — one of the two is required.</div>
      </div>
      <div class="col-12">
        <label class="form-label" for="jns-rp-proof">Proof / Notes</label>
        <textarea class="form-control" id="jns-rp-proof" name="proof_notes" rows="5" maxlength="5000"
                  placeholder="Advertised price details, quote number, sale dates, quantity/unit, anything that shows it is the identical product."><?= $jns_rp_e($v['proof_notes'] ?? '') ?></textarea>
      </div>
    </div>

    <div class="d-flex flex-wrap gap-2 mt-4">
      <button type="submit" class="btn btn-primary">Send Us the Price</button>
      <a class="btn btn-outline-secondary" href="<?= $jns_rp_e(zen_href_link(zen_get_info_page((int)$jns_rp_product['products_id']), 'products_id=' . (int)$jns_rp_product['products_id'])) ?>">Back to Product</a>
    </div>
    </form>
  <?php } ?>
</div>
