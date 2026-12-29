<?php
require_once __DIR__ . '/../includes/admin_header.php';
requireAdminRole();

$message = '';
$messageType = 'success';
$cfg = getMailConfig();
$pdo = getDBConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'save';
    $bookingActions = ['confirm_recent_booking', 'cancel_recent_booking', 'send_checkout_thank_you'];
    if (in_array($action, $bookingActions, true)) {
        $bookingId = (int) ($_POST['booking_id'] ?? 0);
        $stmtBooking = $pdo->prepare("
            SELECT b.*, c.fullname AS customer_name, c.email AS customer_email,
                   r.room_number, rt.name AS room_type,
                   (SELECT p.payment_method FROM payments p
                    WHERE p.booking_id = b.id ORDER BY p.payment_date DESC, p.id DESC LIMIT 1) AS payment_method
            FROM bookings b
            JOIN customers c ON c.id = b.customer_id
            JOIN rooms r ON r.id = b.room_id
            JOIN room_types rt ON rt.id = r.room_type_id
            WHERE b.id = ?
        ");
        $stmtBooking->execute([$bookingId]);
        $booking = $stmtBooking->fetch();

        if (!$booking) {
            $message = 'Không tìm thấy đơn đặt phòng.';
            $messageType = 'danger';
        } elseif ($action === 'confirm_recent_booking') {
            if ($booking['status'] !== 'pending') {
                $message = 'Chỉ có thể xác nhận đơn đang chờ xác nhận.';
                $messageType = 'warning';
            } else {
                $stmtUpdate = $pdo->prepare("UPDATE bookings SET status = 'confirmed' WHERE id = ? AND status = 'pending'");
                $stmtUpdate->execute([$bookingId]);
                if ($stmtUpdate->rowCount() === 0) {
                    $message = 'Đơn đã được xử lý ở nơi khác. Vui lòng tải lại trang.';
                    $messageType = 'warning';
                } else {
                    $mailSent = sendBookingStatusUpdateEmail($booking, 'confirmed');
                    $message = $mailSent
                        ? 'Đã xác nhận đơn ' . htmlspecialchars($booking['booking_code']) . ' và gửi email cho khách.'
                        : 'Đã xác nhận đơn ' . htmlspecialchars($booking['booking_code']) . ' nhưng gửi email chưa thành công. Kiểm tra địa chỉ email và logs/mail_log.html.';
                    $messageType = $mailSent ? 'success' : 'warning';
                }
            }
        } elseif ($action === 'cancel_recent_booking') {
            if (!in_array($booking['status'], ['pending', 'confirmed'], true)) {
                $message = 'Chỉ có thể hủy đơn đang chờ xác nhận hoặc đã xác nhận.';
                $messageType = 'warning';
            } else {
                $stmtUpdate = $pdo->prepare("UPDATE bookings SET status = 'cancelled' WHERE id = ? AND status IN ('pending', 'confirmed')");
                $stmtUpdate->execute([$bookingId]);
                if ($stmtUpdate->rowCount() === 0) {
                    $message = 'Đơn đã được xử lý ở nơi khác. Vui lòng tải lại trang.';
                    $messageType = 'warning';
                } else {
                    $mailSent = sendBookingStatusUpdateEmail($booking, 'cancelled');
                    $message = $mailSent
                        ? 'Đã hủy đơn ' . htmlspecialchars($booking['booking_code']) . ' và gửi email thông báo cho khách.'
                        : 'Đã hủy đơn ' . htmlspecialchars($booking['booking_code']) . ' nhưng gửi email chưa thành công. Kiểm tra địa chỉ email và logs/mail_log.html.';
                    $messageType = $mailSent ? 'success' : 'warning';
                }
            }
        } else {
            if ($booking['status'] !== 'checked_out') {
                $message = 'Chỉ có thể gửi thư cảm ơn sau khi đơn đã check-out.';
                $messageType = 'warning';
            } else {
                $mailSent = notifyCheckoutThankYouEmail($booking);
                $message = $mailSent
                    ? 'Đã gửi lại thư cảm ơn cho đơn ' . htmlspecialchars($booking['booking_code']) . '.'
                    : 'Gửi thư cảm ơn chưa thành công. Kiểm tra địa chỉ email và logs/mail_log.html.';
                $messageType = $mailSent ? 'success' : 'warning';
            }
        }
    } else {
        $inboxesRaw = cleanInput($_POST['hotel_inboxes'] ?? '');
        $inboxes = array_values(array_filter(array_map('trim', preg_split('/[\s,;]+/', $inboxesRaw))));
        $smtpEnabled = isset($_POST['smtp_enabled']);
        $smtpUser = trim($_POST['smtp_username'] ?? '');
        $smtpPass = trim($_POST['smtp_password'] ?? '');
        $existingPass = $cfg['smtp']['password'] ?? '';
        if ($smtpPass === '') {
            $smtpPass = $existingPass;
        }

        $overrides = [
            'hotel_inboxes' => $inboxes,
            'from_name' => cleanInput($_POST['from_name'] ?? 'Sài Gòn Star Hotel'),
            'smtp' => [
                'enabled' => $smtpEnabled,
                'host' => cleanInput($_POST['smtp_host'] ?? 'smtp.gmail.com'),
                'port' => (int) ($_POST['smtp_port'] ?? 587),
                'encryption' => cleanInput($_POST['smtp_encryption'] ?? 'tls'),
                'username' => $smtpUser,
                'password' => $smtpPass,
            ],
        ];

        if (saveMailLocalConfig($overrides)) {
            $cfg = array_replace_recursive($cfg, $overrides);
            if ($smtpEnabled && $smtpUser) {
                $cfg['from_email'] = $smtpUser;
            }
            $message = 'Đã lưu cấu hình email.';
        } else {
            $message = 'Không ghi được file cấu hình. Kiểm tra quyền thư mục config/.';
            $messageType = 'danger';
        }

        if ($action === 'test' && $messageType === 'success') {
            $testTo = trim($_POST['test_to'] ?? '');
            if (!isValidEmailAddress($testTo)) {
                $message = 'Địa chỉ email thử không hợp lệ.';
                $messageType = 'danger';
            } else {
                $html = wrapHotelEmailHtml(
                    'Email thử hệ thống đặt phòng',
                    '<p>Đây là email thử từ trang quản trị Sài Gòn Star Hotel. Nếu quý vị nhận được thư này, cấu hình gửi email đang hoạt động.</p>',
                    true
                );
                $ok = sendRawHotelMail($testTo, 'Email thử - Sài Gòn Star Hotel', $html);
                $message = $ok
                    ? 'Hệ thống gửi email đã chấp nhận email thử tới ' . htmlspecialchars($testTo) . '.'
                    : 'Gửi thử thất bại. Kiểm tra App Password Gmail, bật SMTP, và xem logs/mail_log.html.';
                $messageType = $ok ? 'success' : 'danger';
            }
        }
    }
}

$inboxText = implode("\n", $cfg['hotel_inboxes'] ?? []);
$recentCustomers = $pdo->query("
    SELECT b.id, c.fullname, c.email, c.phone, b.booking_code, b.status, b.created_at,
           b.check_in, b.check_out, b.total_nights, b.total_amount,
           r.room_number, rt.name AS room_type
    FROM bookings b
    JOIN customers c ON c.id = b.customer_id
    JOIN rooms r ON r.id = b.room_id
    JOIN room_types rt ON rt.id = r.room_type_id
    WHERE b.id = (
        SELECT latest.id
        FROM bookings latest
        WHERE latest.customer_id = b.customer_id
        ORDER BY latest.created_at DESC, latest.id DESC
        LIMIT 1
    )
    ORDER BY b.created_at DESC, b.id DESC
    LIMIT 10
")->fetchAll();
$bookingStatusLabels = [
    'pending' => 'Chờ xác nhận',
    'confirmed' => 'Đã xác nhận',
    'checked_in' => 'Đang lưu trú',
    'checked_out' => 'Đã trả phòng',
    'cancelled' => 'Đã hủy',
];
$bookingStatusClasses = [
    'pending' => 'is-pending',
    'confirmed' => 'is-confirmed',
    'checked_in' => 'is-checked-in',
    'checked_out' => 'is-checked-out',
    'cancelled' => 'is-cancelled',
];
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-1"><i class="fa-solid fa-envelope text-primary me-2"></i>Cấu Hình Email Đặt Phòng</h3>
        <p class="text-muted mb-0">Gửi thông báo thành công / thất bại tới khách hàng và tài khoản khách sạn.</p>
    </div>
</div>

<?php if ($message): ?>
    <div class="alert alert-<?php echo htmlspecialchars($messageType); ?> rounded-4"><?php echo htmlspecialchars($message); ?></div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm rounded-4 p-4">
            <form method="POST">
                <input type="hidden" name="action" id="mail_action" value="save">
                <div class="mb-3">
                    <label class="form-label fw-bold">Tên người gửi</label>
                    <input type="text" name="from_name" class="form-control" value="<?php echo htmlspecialchars($cfg['from_name'] ?? ''); ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold">Hộp thư khách sạn (mỗi dòng hoặc cách bởi dấu phẩy)</label>
                    <textarea name="hotel_inboxes" class="form-control" rows="3" required><?php echo htmlspecialchars($inboxText); ?></textarea>
                    <small class="text-muted">Mọi đơn đặt phòng thành công hoặc thất bại sẽ được gửi vào các địa chỉ này.</small>
                </div>
                <hr>
                <div class="form-check form-switch mb-3">
                    <input class="form-check-input" type="checkbox" name="smtp_enabled" id="smtp_enabled" <?php echo !empty($cfg['smtp']['enabled']) ? 'checked' : ''; ?>>
                    <label class="form-check-label fw-bold" for="smtp_enabled">Bật SMTP (Gmail App Password) để gửi email thật</label>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-bold">SMTP Host</label>
                        <input type="text" name="smtp_host" class="form-control" value="<?php echo htmlspecialchars($cfg['smtp']['host'] ?? 'smtp.gmail.com'); ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold">Cổng</label>
                        <input type="number" name="smtp_port" class="form-control" value="<?php echo (int) ($cfg['smtp']['port'] ?? 587); ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-bold">Mã hóa</label>
                        <select name="smtp_encryption" class="form-select">
                            <option value="tls" <?php echo (($cfg['smtp']['encryption'] ?? 'tls') === 'tls') ? 'selected' : ''; ?>>TLS (587)</option>
                            <option value="ssl" <?php echo (($cfg['smtp']['encryption'] ?? '') === 'ssl') ? 'selected' : ''; ?>>SSL (465)</option>
                        </select>
                    </div>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Tài khoản Gmail khách sạn</label>
                        <input type="email" name="smtp_username" class="form-control" value="<?php echo htmlspecialchars($cfg['smtp']['username'] ?? ''); ?>" placeholder="phamvanbi@gmail.com">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">App Password</label>
                        <input type="password" name="smtp_password" class="form-control" placeholder="<?php echo !empty($cfg['smtp']['password']) ? '•••••••• (giữ nguyên nếu để trống)' : '16 ký tự từ Google'; ?>">
                    </div>
                </div>
                <div class="mb-4">
                    <label class="form-label fw-bold">Gửi email thử tới</label>
                    <input type="email" name="test_to" class="form-control" value="<?php echo htmlspecialchars($cfg['smtp']['username'] ?? ''); ?>">
                </div>
                <div class="d-flex gap-2 flex-wrap">
                    <button type="submit" class="btn btn-accent fw-bold" onclick="document.getElementById('mail_action').value='save'">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Lưu cấu hình
                    </button>
                    <button type="submit" class="btn btn-outline-primary fw-bold" onclick="document.getElementById('mail_action').value='test'">
                        <i class="fa-solid fa-paper-plane me-1"></i> Lưu và gửi thử
                    </button>
                </div>
            </form>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card recent-booking-card">
            <div class="recent-booking-header">
                <div class="d-flex justify-content-between align-items-center gap-2">
                    <div class="d-flex align-items-center gap-3">
                        <span class="recent-booking-heading-icon"><i class="fa-solid fa-users"></i></span>
                        <div>
                            <h6 class="fw-bold mb-1">Khách đặt phòng gần đây</h6>
                            <p class="small text-muted mb-0">Xác nhận, hủy hoặc gửi cảm ơn</p>
                        </div>
                    </div>
                    <span class="recent-booking-count"><?php echo count($recentCustomers); ?><span> / 10</span></span>
                </div>
            </div>
            <div class="recent-booking-list">
                <?php if (empty($recentCustomers)): ?>
                    <div class="recent-booking-empty">
                        <i class="fa-regular fa-calendar-xmark"></i>
                        <span>Chưa có khách hàng đặt phòng.</span>
                    </div>
                <?php else: ?>
                    <?php foreach ($recentCustomers as $recentCustomer): ?>
                        <div class="recent-booking-item">
                            <div class="recent-booking-item-heading">
                                <strong class="recent-booking-name"><?php echo htmlspecialchars($recentCustomer['fullname']); ?></strong>
                                <span class="recent-booking-status <?php echo htmlspecialchars($bookingStatusClasses[$recentCustomer['status']] ?? 'is-default'); ?>">
                                    <?php echo htmlspecialchars($bookingStatusLabels[$recentCustomer['status']] ?? $recentCustomer['status']); ?>
                                </span>
                            </div>
                            <div class="recent-booking-contact">
                                <?php if (isValidEmailAddress($recentCustomer['email'] ?? '')): ?>
                                    <a href="mailto:<?php echo htmlspecialchars($recentCustomer['email'], ENT_QUOTES, 'UTF-8'); ?>">
                                        <span class="recent-booking-email">
                                            <i class="fa-solid fa-envelope me-1"></i><?php echo htmlspecialchars($recentCustomer['email']); ?>
                                        </span>
                                    </a>
                                <?php else: ?>
                                    <span class="recent-booking-email text-muted">Chưa có email</span>
                                <?php endif; ?>
                            </div>
                            <div class="recent-booking-meta">
                                <span><i class="fa-solid fa-phone"></i><?php echo htmlspecialchars($recentCustomer['phone']); ?></span>
                                <span><i class="fa-solid fa-ticket"></i><?php echo htmlspecialchars($recentCustomer['booking_code']); ?></span>
                            </div>
                            <div class="recent-booking-date">
                                <i class="fa-regular fa-clock"></i>
                                Đặt ngày <?php echo date('d/m/Y H:i', strtotime($recentCustomer['created_at'])); ?>
                            </div>
                            <div class="recent-booking-actions">
                                <form method="POST">
                                    <input type="hidden" name="booking_id" value="<?php echo (int) $recentCustomer['id']; ?>">
                                    <button type="submit" name="action" value="confirm_recent_booking"
                                        class="btn btn-sm btn-outline-success"
                                        <?php echo $recentCustomer['status'] !== 'pending' ? 'disabled' : ''; ?>
                                        title="Xác nhận đơn và gửi email cho khách">
                                        <i class="fa-solid fa-check"></i> Xác nhận
                                    </button>
                                </form>
                                <form method="POST" onsubmit="return confirm('Xác nhận hủy đơn này và gửi email cho khách?');">
                                    <input type="hidden" name="booking_id" value="<?php echo (int) $recentCustomer['id']; ?>">
                                    <button type="submit" name="action" value="cancel_recent_booking"
                                        class="btn btn-sm btn-outline-danger"
                                        <?php echo !in_array($recentCustomer['status'], ['pending', 'confirmed'], true) ? 'disabled' : ''; ?>
                                        title="Hủy đơn và gửi email thông báo cho khách">
                                        <i class="fa-solid fa-xmark"></i> Hủy đơn
                                    </button>
                                </form>
                                <form method="POST" onsubmit="return confirm('Gửi lại thư cảm ơn cho đơn này?');">
                                    <input type="hidden" name="booking_id" value="<?php echo (int) $recentCustomer['id']; ?>">
                                    <button type="submit" name="action" value="send_checkout_thank_you"
                                        class="btn btn-sm btn-outline-primary"
                                        <?php echo $recentCustomer['status'] !== 'checked_out' ? 'disabled' : ''; ?>
                                        title="<?php echo $recentCustomer['status'] === 'checked_out' ? 'Gửi lại thư cảm ơn sau trả phòng' : 'Chỉ khả dụng sau khi check-out'; ?>">
                                        <i class="fa-solid fa-heart"></i> Cảm ơn
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <div class="recent-booking-footer">
                <a href="bookings.php" class="btn btn-sm btn-outline-primary">
                    Xem tất cả đơn đặt phòng<i class="fa-solid fa-arrow-right"></i>
                </a>
            </div>
        </div>
    </div>
</div>

</main>
</div>
</body>
</html>
