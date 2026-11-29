<?php
require '../config/db.php';
require '../includes/functions.php';
requireAdmin();

$editId = (int)($_GET['edit'] ?? 0);
$editCoupon = null;
if ($editId) {
    $stmt = $pdo->prepare("SELECT * FROM coupons WHERE coupon_id = ?");
    $stmt->execute([$editId]);
    $editCoupon = $stmt->fetch();
}

$coupons = $pdo->query(
    "SELECT c.*,
            COUNT(bc.booking_coupon_id) AS times_used,
            COALESCE(SUM(bc.discount_amount),0) AS total_discount_given
     FROM coupons c
     LEFT JOIN booking_coupons bc ON bc.coupon_id = c.coupon_id
     GROUP BY c.coupon_id
     ORDER BY c.is_active DESC, c.coupon_id DESC"
)->fetchAll();

$msg = $_GET['msg'] ?? '';
$err = $_GET['err'] ?? '';
$pageTitle = 'Coupons — Casa Terra Admin';
$activeNav = 'coupons';
require '../includes/admin_header.php';
?>
<div class="topbar">
    <h1>Coupons</h1>
    <?php if ($editCoupon): ?><a href="coupons.php" class="btn btn-outline btn-sm">+ Add New Instead</a><?php endif; ?>
</div>
<div class="content">
    <?php if ($msg): ?><div class="alert alert-success"><?= h($msg) ?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert alert-error"><?= h($err) ?></div><?php endif; ?>

    <div class="card">
        <div class="card-head">
            <div>
                <h2><?= $editCoupon ? 'Edit Coupon' : 'Add New Coupon' ?></h2>
                <div class="muted" style="font-size:12px;margin-top:5px;">Coupons shown as active and within their dates are available on the customer payment page.</div>
            </div>
        </div>
        <form method="post" action="coupon_action.php">
            <input type="hidden" name="action" value="<?= $editCoupon ? 'update' : 'add' ?>">
            <?php if ($editCoupon): ?><input type="hidden" name="coupon_id" value="<?= (int)$editCoupon['coupon_id'] ?>"><?php endif; ?>
            <div class="form-row">
                <div class="form-group">
                    <label>Coupon Code</label>
                    <input type="text" name="coupon_code" maxlength="30" placeholder="e.g. SUMMER20" value="<?= h($editCoupon['coupon_code'] ?? '') ?>" style="text-transform:uppercase;" required>
                </div>
                <div class="form-group">
                    <label>Coupon Name</label>
                    <input type="text" name="coupon_name" maxlength="100" placeholder="e.g. Summer Offer" value="<?= h($editCoupon['coupon_name'] ?? '') ?>" required>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Discount Type</label>
                    <select name="discount_type" required>
                        <option value="Percentage" <?= ($editCoupon['discount_type'] ?? 'Percentage')==='Percentage'?'selected':'' ?>>Percentage (%)</option>
                        <option value="Fixed" <?= ($editCoupon['discount_type'] ?? '')==='Fixed'?'selected':'' ?>>Fixed Amount (₹)</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Discount Value</label>
                    <input type="number" name="discount_value" min="0.01" step="0.01" value="<?= h($editCoupon['discount_value'] ?? '') ?>" placeholder="e.g. 10 or 500" required>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Minimum Booking Amount</label>
                    <input type="number" name="min_order_amount" min="0" step="0.01" value="<?= h($editCoupon['min_order_amount'] ?? '0') ?>" required>
                </div>
                <div class="form-group">
                    <label>Maximum Discount <span class="muted">(optional)</span></label>
                    <input type="number" name="max_discount" min="0" step="0.01" value="<?= h($editCoupon['max_discount'] ?? '') ?>" placeholder="Mostly useful for percentage coupons">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Valid From <span class="muted">(optional)</span></label>
                    <input type="date" name="valid_from" value="<?= h($editCoupon['valid_from'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Valid Until <span class="muted">(optional)</span></label>
                    <input type="date" name="valid_until" value="<?= h($editCoupon['valid_until'] ?? '') ?>">
                </div>
            </div>
            <div class="form-group" style="display:flex;align-items:center;gap:9px;">
                <input id="is_active" type="checkbox" name="is_active" value="1" style="width:auto;" <?= !isset($editCoupon['is_active']) || (int)$editCoupon['is_active']===1 ? 'checked' : '' ?>>
                <label for="is_active" style="margin:0;">Active — customers can use this coupon when its date/amount rules match</label>
            </div>
            <div class="gap-8">
                <button class="btn btn-primary" type="submit"><?= $editCoupon ? 'Save Coupon Changes' : '+ Add Coupon' ?></button>
                <?php if ($editCoupon): ?><a href="coupons.php" class="btn btn-outline">Cancel Edit</a><?php endif; ?>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="card-head">
            <div>
                <h2>All Coupons</h2>
                <div class="muted" style="font-size:12px;margin-top:5px;">Editing a coupon changes future uses. Discounts already applied to bookings remain saved on those bookings.</div>
            </div>
        </div>
        <div class="table-wrap">
        <table>
            <thead><tr><th>Code</th><th>Offer</th><th>Minimum</th><th>Validity</th><th>Usage</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
            <?php foreach ($coupons as $coupon): ?>
                <?php
                    $offer = $coupon['discount_type'] === 'Fixed'
                        ? money($coupon['discount_value']) . ' off'
                        : rtrim(rtrim(number_format((float)$coupon['discount_value'], 2, '.', ''), '0'), '.') . '% off';
                    if ($coupon['discount_type'] === 'Percentage' && $coupon['max_discount'] !== null) {
                        $offer .= ' · max ' . money($coupon['max_discount']);
                    }
                    $dateBits = [];
                    if ($coupon['valid_from']) $dateBits[] = 'From ' . niceDate($coupon['valid_from']);
                    if ($coupon['valid_until']) $dateBits[] = 'Until ' . niceDate($coupon['valid_until']);
                ?>
                <tr>
                    <td><strong><?= h($coupon['coupon_code']) ?></strong><div class="muted" style="font-size:11px;"><?= h($coupon['coupon_name']) ?></div></td>
                    <td><?= h($offer) ?></td>
                    <td><?= money($coupon['min_order_amount']) ?></td>
                    <td><?= $dateBits ? h(implode(' · ', $dateBits)) : '<span class="muted">No date limit</span>' ?></td>
                    <td><?= (int)$coupon['times_used'] ?> use(s)<div class="muted" style="font-size:11px;"><?= money($coupon['total_discount_given']) ?> discount</div></td>
                    <td><span class="pill <?= (int)$coupon['is_active']===1 ? 'pill-green' : 'pill-gray' ?>"><?= (int)$coupon['is_active']===1 ? 'Active' : 'Inactive' ?></span></td>
                    <td style="white-space:nowrap;">
                        <a href="coupons.php?edit=<?= (int)$coupon['coupon_id'] ?>" class="btn btn-outline btn-sm">Edit</a>
                        <form method="post" action="coupon_action.php" style="display:inline;">
                            <input type="hidden" name="action" value="toggle">
                            <input type="hidden" name="coupon_id" value="<?= (int)$coupon['coupon_id'] ?>">
                            <button class="btn btn-outline btn-sm" type="submit"><?= (int)$coupon['is_active']===1 ? 'Deactivate' : 'Activate' ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$coupons): ?><tr><td colspan="7" class="muted">No coupons created yet.</td></tr><?php endif; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>
<?php require '../includes/admin_footer.php'; ?>
