<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/** Escape output safely */
function h($str) {
    return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}

/** Format a number as currency (INR) */
function money($n) {
    return '₹' . number_format((float)$n, 2);
}

/** Format a date nicely */
function niceDate($d) {
    if (!$d) return '—';
    return date('d M Y', strtotime($d));
}

/** Format a datetime nicely */
function niceDateTime($d) {
    if (!$d) return '—';
    return date('d M Y, h:i A', strtotime($d));
}

/** Number of nights between two dates */
function nights($checkin, $checkout) {
    $n = (strtotime($checkout) - strtotime($checkin)) / 86400;
    return max(1, (int)$n);
}

/** Redirect helper */
function redirect($url) {
    header("Location: $url");
    exit;
}

/** Require an admin to be logged in (used on every admin page) */
function requireAdmin() {
    if (empty($_SESSION['admin_id'])) {
        redirect('login.php');
    }
}

/** Is the currently logged-in admin the super admin? */
function isSuperAdmin(PDO $pdo) {
    if (empty($_SESSION['admin_id'])) return false;
    $stmt = $pdo->prepare("SELECT is_super_admin FROM admins WHERE admin_id = ?");
    $stmt->execute([$_SESSION['admin_id']]);
    $row = $stmt->fetch();
    return $row && (int)$row['is_super_admin'] === 1;
}

/** Require the logged-in admin to be the super admin (used for managing admin accounts) */
function requireSuperAdmin(PDO $pdo) {
    requireAdmin();
    if (!isSuperAdmin($pdo)) {
        redirect('dashboard.php?err=' . urlencode('Only the super admin can manage admin accounts.'));
    }
}

/** Write a row to admin_activity_log */
function logActivity(PDO $pdo, $adminId, $actionType, $tableName = null, $recordId = null, $description = null) {
    $stmt = $pdo->prepare(
        "INSERT INTO admin_activity_log (admin_id, action_type, table_name, record_id, action_description)
         VALUES (?, ?, ?, ?, ?)"
    );
    $stmt->execute([$adminId, $actionType, $tableName, $recordId, $description]);
}

/**
 * Find a free room of a given room type for a date range.
 * A room is unavailable if it has an overlapping booking that
 * is not Cancelled or already Checked-Out before the requested check-in.
 */
function findAvailableRoom(PDO $pdo, $roomTypeId, $checkin, $checkout, $excludeBookingId = null) {
    $sql = "SELECT r.room_id
            FROM rooms r
            WHERE r.room_type_id = ?
              AND r.room_status != 'Maintenance'
              AND r.room_id NOT IN (
                  SELECT b.room_id FROM bookings b
                  WHERE b.booking_status NOT IN ('Cancelled', 'Checked-Out')
                    AND b.check_in_date < ?
                    AND b.check_out_date > ?"
                    . ($excludeBookingId ? " AND b.booking_id != ?" : "") . "
              )
            ORDER BY r.room_price ASC, r.room_number ASC
            LIMIT 1";
    $params = [$roomTypeId, $checkout, $checkin];
    if ($excludeBookingId) $params[] = $excludeBookingId;
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $row = $stmt->fetch();
    return $row ? $row['room_id'] : null;
}

/** Count how many rooms of a type are free for a date range */
function countAvailableRooms(PDO $pdo, $roomTypeId, $checkin, $checkout) {
    $sql = "SELECT COUNT(*) c
            FROM rooms r
            WHERE r.room_type_id = ?
              AND r.room_status != 'Maintenance'
              AND r.room_id NOT IN (
                  SELECT b.room_id FROM bookings b
                  WHERE b.booking_status NOT IN ('Cancelled', 'Checked-Out')
                    AND b.check_in_date < ?
                    AND b.check_out_date > ?
              )";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$roomTypeId, $checkout, $checkin]);
    return (int)$stmt->fetch()['c'];
}

/** Small status -> pill class map used in admin tables */
function statusClass($status) {
    $map = [
        'Pending'     => 'pill pill-amber',
        'Confirmed'   => 'pill pill-blue',
        'Checked-In'  => 'pill pill-green',
        'Checked-Out' => 'pill pill-gray',
        'Cancelled'   => 'pill pill-red',
        'Paid'        => 'pill pill-green',
        'Partial'     => 'pill pill-amber',
        'Successful'  => 'pill pill-green',
        'Available'   => 'pill pill-green',
        'Occupied'    => 'pill pill-blue',
        'Maintenance' => 'pill pill-red',
    ];
    return $map[$status] ?? 'pill pill-gray';
}

/** Get net successfully paid amount for a booking (refunds reduce the paid total). */
function getPaidTotal(PDO $pdo, $bookingId) {
    $stmt = $pdo->prepare(
        "SELECT COALESCE(SUM(CASE WHEN payment_type = 'Refund' THEN -amount ELSE amount END),0) s
         FROM payments
         WHERE booking_id = ? AND payment_status='Successful'"
    );
    $stmt->execute([$bookingId]);
    return max(0, (float)$stmt->fetch()['s']);
}

/** Compute the full charge total (room + services) for a booking row that includes room_price */
function getBookingChargeTotal(PDO $pdo, $booking) {
    $n = nights($booking['check_in_date'], $booking['check_out_date']);
    $roomTotal = $n * $booking['room_price'];
    $svcStmt = $pdo->prepare(
        "SELECT bs.quantity, bs.unit_price FROM booking_services bs WHERE bs.booking_id = ?"
    );
    $svcStmt->execute([$booking['booking_id']]);
    $svcTotal = 0;
    foreach ($svcStmt->fetchAll() as $s) $svcTotal += $s['quantity'] * $s['unit_price'];
    return $roomTotal + $svcTotal;
}

/**
 * Return a minimalist inline SVG illustration for a room type,
 * so room cards have visual interest without needing external photo files.
 */
function roomIllustration($roomTypeName) {
    $key = strtolower(trim($roomTypeName));

    if (strpos($key, 'suite') !== false) {
        // Wider bed, two pillows, a small plant — suggests more space
        return '<svg viewBox="0 0 300 150" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="xMidYMid slice">
            <rect width="300" height="150" fill="#e9ddc8"/>
            <rect x="0" y="0" width="300" height="150" fill="url(#g-suite)"/>
            <defs>
                <linearGradient id="g-suite" x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0" stop-color="#f0e4cf"/>
                    <stop offset="1" stop-color="#c98f57"/>
                </linearGradient>
            </defs>
            <rect x="40" y="95" width="180" height="10" rx="3" fill="#ffffff" opacity="0.85"/>
            <rect x="48" y="68" width="164" height="30" rx="8" fill="#ffffff" opacity="0.92"/>
            <rect x="56" y="58" width="46" height="22" rx="6" fill="#fff" opacity="0.97"/>
            <rect x="108" y="58" width="46" height="22" rx="6" fill="#fff" opacity="0.97"/>
            <circle cx="248" cy="100" r="16" fill="#7c9a6b" opacity="0.85"/>
            <rect x="243" y="95" width="10" height="26" fill="#7c9a6b" opacity="0.6"/>
            <line x1="0" y1="128" x2="300" y2="128" stroke="#8a5c33" stroke-width="1" opacity="0.35"/>
        </svg>';
    }

    if (strpos($key, 'deluxe') !== false) {
        // Bed with a bedside lamp and nightstand
        return '<svg viewBox="0 0 300 150" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="xMidYMid slice">
            <rect width="300" height="150" fill="url(#g-deluxe)"/>
            <defs>
                <linearGradient id="g-deluxe" x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0" stop-color="#ecdec6"/>
                    <stop offset="1" stop-color="#b3562f"/>
                </linearGradient>
            </defs>
            <rect x="55" y="98" width="150" height="9" rx="3" fill="#ffffff" opacity="0.85"/>
            <rect x="62" y="72" width="136" height="28" rx="8" fill="#ffffff" opacity="0.92"/>
            <rect x="70" y="62" width="44" height="20" rx="6" fill="#fff" opacity="0.97"/>
            <rect x="222" y="88" width="26" height="20" rx="2" fill="#7a4b2c" opacity="0.7"/>
            <circle cx="235" cy="66" r="10" fill="#f4d58d" opacity="0.9"/>
            <line x1="235" y1="76" x2="235" y2="88" stroke="#7a4b2c" stroke-width="2" opacity="0.7"/>
            <line x1="0" y1="128" x2="300" y2="128" stroke="#7a4b2c" stroke-width="1" opacity="0.3"/>
        </svg>';
    }

    // Standard — simple bed only
    return '<svg viewBox="0 0 300 150" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="xMidYMid slice">
        <rect width="300" height="150" fill="url(#g-standard)"/>
        <defs>
            <linearGradient id="g-standard" x1="0" y1="0" x2="1" y2="1">
                <stop offset="0" stop-color="#e9ddc8"/>
                <stop offset="1" stop-color="#cfa375"/>
            </linearGradient>
        </defs>
        <rect x="75" y="96" width="150" height="9" rx="3" fill="#ffffff" opacity="0.85"/>
        <rect x="82" y="70" width="136" height="28" rx="8" fill="#ffffff" opacity="0.92"/>
        <rect x="90" y="60" width="50" height="20" rx="6" fill="#fff" opacity="0.97"/>
        <line x1="0" y1="126" x2="300" y2="126" stroke="#8a5c33" stroke-width="1" opacity="0.3"/>
    </svg>';
}

/**
 * Record a payment (used by both guest-facing simulated gateway and admin panel)
 * and keep the invoice (if one exists) in sync. Returns the new payment_id.
 */
function recordPayment(PDO $pdo, $bookingId, $amount, $method, $type, $status = 'Successful') {
    // Create the invoice automatically before a successful payment so customer
    // payments always appear in the admin Invoices section.
    if ($status === 'Successful') {
        ensureBookingInvoice($pdo, $bookingId);
    }

    $stmt = $pdo->prepare(
        "INSERT INTO payments (booking_id, amount, payment_method, payment_type, payment_status) VALUES (?, ?, ?, ?, ?)"
    );
    $stmt->execute([$bookingId, $amount, $method, $type, $status]);
    $paymentId = $pdo->lastInsertId();

    if ($status === 'Successful') {
        syncBookingInvoiceTotals($pdo, $bookingId);
    }
    return $paymentId;
}

/** Is a guest currently logged in to a guest account? */
function isGuestLoggedIn() {
    return !empty($_SESSION['guest_account_id']);
}

/** Fetch the logged-in guest's account row, or null if not logged in */
function currentGuestAccount(PDO $pdo) {
    if (empty($_SESSION['guest_account_id'])) return null;
    $stmt = $pdo->prepare("SELECT * FROM guest_accounts WHERE guest_account_id = ?");
    $stmt->execute([$_SESSION['guest_account_id']]);
    $acct = $stmt->fetch();
    if (!$acct) {
        // Account no longer exists (e.g. was removed) — clear the stale session
        unset($_SESSION['guest_account_id'], $_SESSION['guest_account_name']);
    }
    return $acct ?: null;
}

/** Require a guest to be logged in to view this page (used by account/dashboard.php etc.) */
function requireGuestLogin() {
    if (empty($_SESSION['guest_account_id'])) {
        $returnTo = urlencode($_SERVER['REQUEST_URI'] ?? '');
        redirect('guest_login.php?next=' . $returnTo);
    }
}

/** Fetch the coupon currently applied to a booking, or null. */
function getAppliedCoupon(PDO $pdo, $bookingId) {
    $stmt = $pdo->prepare(
        "SELECT bc.*, c.coupon_code, c.coupon_name, c.discount_type, c.discount_value,
                c.min_order_amount, c.max_discount
         FROM booking_coupons bc
         JOIN coupons c ON c.coupon_id = bc.coupon_id
         WHERE bc.booking_id = ?"
    );
    $stmt->execute([$bookingId]);
    $coupon = $stmt->fetch();
    return $coupon ?: null;
}

/** Return the stored discount amount for a booking. */
function getBookingDiscount(PDO $pdo, $bookingId) {
    $coupon = getAppliedCoupon($pdo, $bookingId);
    return $coupon ? (float)$coupon['discount_amount'] : 0.0;
}

/** Total payable after any applied coupon discount. */
function getBookingPayableTotal(PDO $pdo, $booking) {
    $gross = getBookingChargeTotal($pdo, $booking);
    $discount = getBookingDiscount($pdo, $booking['booking_id']);
    return max(0, $gross - $discount);
}

/** Calculate the discount a coupon would provide for a gross booking total. */
function calculateCouponDiscount($coupon, $grossTotal) {
    $grossTotal = (float)$grossTotal;
    if (($coupon['discount_type'] ?? '') === 'Fixed') {
        $discount = (float)$coupon['discount_value'];
    } else {
        $discount = $grossTotal * ((float)$coupon['discount_value'] / 100);
        if ($coupon['max_discount'] !== null && $coupon['max_discount'] !== '') {
            $discount = min($discount, (float)$coupon['max_discount']);
        }
    }
    return round(max(0, min($discount, $grossTotal)), 2);
}

/** Return active coupons that are currently valid for a booking total. */
function getAvailableCoupons(PDO $pdo, $grossTotal) {
    $stmt = $pdo->prepare(
        "SELECT * FROM coupons
         WHERE is_active = 1
           AND min_order_amount <= ?
           AND (valid_from IS NULL OR valid_from <= CURDATE())
           AND (valid_until IS NULL OR valid_until >= CURDATE())
         ORDER BY min_order_amount ASC, coupon_id ASC"
    );
    $stmt->execute([(float)$grossTotal]);
    return $stmt->fetchAll();
}

/** Keep an existing invoice synchronized with the coupon and payment totals. */
function syncBookingInvoiceTotals(PDO $pdo, $bookingId) {
    $stmt = $pdo->prepare("SELECT * FROM invoices WHERE booking_id = ?");
    $stmt->execute([$bookingId]);
    $invoice = $stmt->fetch();
    if (!$invoice) return;

    $discount = getBookingDiscount($pdo, $bookingId);
    $grandTotal = max(0, (float)$invoice['subtotal'] + (float)$invoice['tax_amount'] - $discount);
    $paid = getPaidTotal($pdo, $bookingId);
    $balance = max(0, $grandTotal - $paid);
    $status = $balance <= 0 ? 'Paid' : ($paid > 0 ? 'Partial' : 'Pending');

    $pdo->prepare(
        "UPDATE invoices
         SET discount_amount = ?, grand_total = ?, advance_paid = ?, balance_due = ?, payment_status = ?
         WHERE invoice_id = ?"
    )->execute([$discount, $grandTotal, $paid, $balance, $status, $invoice['invoice_id']]);
}

/**
 * Create an invoice (with snapshot line items) when one does not already exist.
 * Returns the invoice id. Existing invoices are simply re-synchronized.
 */
function ensureBookingInvoice(PDO $pdo, $bookingId) {
    $existingStmt = $pdo->prepare("SELECT invoice_id FROM invoices WHERE booking_id = ? ORDER BY invoice_id LIMIT 1");
    $existingStmt->execute([$bookingId]);
    $existing = $existingStmt->fetch();
    if ($existing) {
        syncBookingInvoiceTotals($pdo, $bookingId);
        return (int)$existing['invoice_id'];
    }

    $bookingStmt = $pdo->prepare(
        "SELECT b.*, COALESCE(b.booked_room_price, r.room_price, rt.room_price) AS room_price,
                rt.room_type_name, r.room_number
         FROM bookings b
         JOIN rooms r ON r.room_id = b.room_id
         JOIN room_types rt ON rt.room_type_id = r.room_type_id
         WHERE b.booking_id = ?"
    );
    $bookingStmt->execute([$bookingId]);
    $booking = $bookingStmt->fetch();
    if (!$booking) {
        throw new Exception('Booking not found while creating invoice.');
    }

    $n = nights($booking['check_in_date'], $booking['check_out_date']);
    $roomTotal = $n * (float)$booking['room_price'];

    $svcStmt = $pdo->prepare(
        "SELECT bs.quantity, bs.unit_price, s.service_name
         FROM booking_services bs
         JOIN services s ON s.service_id = bs.service_id
         WHERE bs.booking_id = ?"
    );
    $svcStmt->execute([$bookingId]);
    $services = $svcStmt->fetchAll();
    $serviceTotal = 0.0;
    foreach ($services as $service) {
        $serviceTotal += (float)$service['quantity'] * (float)$service['unit_price'];
    }

    $subtotal = round($roomTotal + $serviceTotal, 2);
    $discount = getBookingDiscount($pdo, $bookingId);
    $grandTotal = max(0, round($subtotal - $discount, 2));
    $paid = getPaidTotal($pdo, $bookingId);
    $balance = max(0, round($grandTotal - $paid, 2));
    $paymentStatus = $balance <= 0 ? 'Paid' : ($paid > 0 ? 'Partial' : 'Pending');

    $ownsTransaction = !$pdo->inTransaction();
    if ($ownsTransaction) $pdo->beginTransaction();
    try {
        $insertInvoice = $pdo->prepare(
            "INSERT INTO invoices
             (booking_id, subtotal, tax_amount, discount_amount, grand_total, advance_paid, balance_due, payment_status)
             VALUES (?, ?, 0, ?, ?, ?, ?, ?)"
        );
        $insertInvoice->execute([$bookingId, $subtotal, $discount, $grandTotal, $paid, $balance, $paymentStatus]);
        $invoiceId = (int)$pdo->lastInsertId();

        $itemInsert = $pdo->prepare(
            "INSERT INTO invoice_items (invoice_id, item_type, description, quantity, unit_price, amount)
             VALUES (?, ?, ?, ?, ?, ?)"
        );
        $itemInsert->execute([
            $invoiceId,
            'Room',
            $booking['room_type_name'] . ' Room (' . $booking['room_number'] . ')',
            $n,
            $booking['room_price'],
            $roomTotal
        ]);
        foreach ($services as $service) {
            $amount = (float)$service['quantity'] * (float)$service['unit_price'];
            $itemInsert->execute([
                $invoiceId, 'Service', $service['service_name'], $service['quantity'], $service['unit_price'], $amount
            ]);
        }

        if ($ownsTransaction) $pdo->commit();
        return $invoiceId;
    } catch (Exception $e) {
        if ($ownsTransaction && $pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}

