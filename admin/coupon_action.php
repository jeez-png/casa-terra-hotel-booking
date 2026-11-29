<?php
require '../config/db.php';
require '../includes/functions.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('coupons.php');

$action = $_POST['action'] ?? '';
$adminId = (int)$_SESSION['admin_id'];

function couponInput() {
    $code = strtoupper(trim($_POST['coupon_code'] ?? ''));
    $name = trim($_POST['coupon_name'] ?? '');
    $type = $_POST['discount_type'] ?? 'Percentage';
    $value = (float)($_POST['discount_value'] ?? 0);
    $minimum = max(0, (float)($_POST['min_order_amount'] ?? 0));
    $maxRaw = trim($_POST['max_discount'] ?? '');
    $maxDiscount = $maxRaw === '' ? null : max(0, (float)$maxRaw);
    $validFrom = trim($_POST['valid_from'] ?? '') ?: null;
    $validUntil = trim($_POST['valid_until'] ?? '') ?: null;
    $active = isset($_POST['is_active']) ? 1 : 0;

    if (!$code || !$name) throw new Exception('Coupon code and name are required.');
    if (!preg_match('/^[A-Z0-9_-]+$/', $code)) throw new Exception('Coupon code can use only letters, numbers, hyphens and underscores.');
    if (!in_array($type, ['Percentage','Fixed'], true)) throw new Exception('Invalid discount type.');
    if ($value <= 0) throw new Exception('Discount value must be greater than 0.');
    if ($type === 'Percentage' && $value > 100) throw new Exception('Percentage discount cannot be more than 100%.');
    if ($validFrom && $validUntil && strtotime($validUntil) < strtotime($validFrom)) throw new Exception('Valid Until cannot be before Valid From.');

    return [$code, $name, $type, $value, $minimum, $maxDiscount, $validFrom, $validUntil, $active];
}

try {
    if ($action === 'add') {
        [$code,$name,$type,$value,$minimum,$maxDiscount,$validFrom,$validUntil,$active] = couponInput();
        $stmt = $pdo->prepare(
            "INSERT INTO coupons
             (coupon_code,coupon_name,discount_type,discount_value,min_order_amount,max_discount,valid_from,valid_until,is_active)
             VALUES (?,?,?,?,?,?,?,?,?)"
        );
        $stmt->execute([$code,$name,$type,$value,$minimum,$maxDiscount,$validFrom,$validUntil,$active]);
        $id = (int)$pdo->lastInsertId();
        logActivity($pdo, $adminId, 'CREATE', 'coupons', $id, "Coupon $code added");
        redirect('coupons.php?msg=' . urlencode('Coupon added successfully.'));
    }

    if ($action === 'update') {
        $id = (int)($_POST['coupon_id'] ?? 0);
        if (!$id) throw new Exception('Coupon not found.');
        [$code,$name,$type,$value,$minimum,$maxDiscount,$validFrom,$validUntil,$active] = couponInput();
        $stmt = $pdo->prepare(
            "UPDATE coupons SET coupon_code=?, coupon_name=?, discount_type=?, discount_value=?,
                    min_order_amount=?, max_discount=?, valid_from=?, valid_until=?, is_active=?
             WHERE coupon_id=?"
        );
        $stmt->execute([$code,$name,$type,$value,$minimum,$maxDiscount,$validFrom,$validUntil,$active,$id]);
        logActivity($pdo, $adminId, 'UPDATE', 'coupons', $id, "Coupon $code updated");
        redirect('coupons.php?msg=' . urlencode('Coupon updated successfully.'));
    }

    if ($action === 'toggle') {
        $id = (int)($_POST['coupon_id'] ?? 0);
        $stmt = $pdo->prepare("SELECT coupon_code, is_active FROM coupons WHERE coupon_id = ?");
        $stmt->execute([$id]);
        $coupon = $stmt->fetch();
        if (!$coupon) throw new Exception('Coupon not found.');
        $newState = (int)$coupon['is_active'] === 1 ? 0 : 1;
        $pdo->prepare("UPDATE coupons SET is_active = ? WHERE coupon_id = ?")->execute([$newState, $id]);
        logActivity($pdo, $adminId, 'UPDATE', 'coupons', $id, "Coupon {$coupon['coupon_code']} " . ($newState ? 'activated' : 'deactivated'));
        redirect('coupons.php?msg=' . urlencode('Coupon ' . ($newState ? 'activated.' : 'deactivated.')));
    }

    redirect('coupons.php');
} catch (PDOException $e) {
    $message = $e->getCode() === '23000' ? 'That coupon code already exists.' : 'Could not save the coupon.';
    redirect('coupons.php?err=' . urlencode($message));
} catch (Exception $e) {
    redirect('coupons.php?err=' . urlencode($e->getMessage()));
}
