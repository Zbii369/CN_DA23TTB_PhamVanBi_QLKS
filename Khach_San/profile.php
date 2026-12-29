<?php
require_once __DIR__ . '/includes/functions.php';

// Yêu cầu đăng nhập
if (!isset($_SESSION['customer_id'])) {
    header("Location: login.php?redirect=profile.php");
    exit;
}

$pdo = getDBConnection();
ensureCustomerColumnsExist($pdo);
ensureBookingVoucherColumnsExist($pdo);
ensureCccdImageColumnExists($pdo);
ensureCustomerEmailTableExists($pdo);

$customerId = (int) $_SESSION['customer_id'];
$msg = '';
$error = '';

// ── Cập nhật thông tin cá nhân ────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_profile') {
    $fullname  = cleanInput($_POST['fullname'] ?? '');
    $email     = cleanInput($_POST['email'] ?? '');
    $dateOfBirth = cleanInput($_POST['date_of_birth'] ?? '');
    $address   = cleanInput($_POST['address'] ?? '');
    $identityCard = cleanInput($_POST['identity_card'] ?? '');

    if (empty($fullname)) {
        $error = "Họ và tên không được để trống.";
    } elseif ($dateOfBirth !== '' && !isValidDateOfBirth($dateOfBirth)) {
        $error = "Ngày sinh không hợp lệ.";
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE customers SET fullname = ?, email = ?, date_of_birth = ?, address = ?, identity_card = ? WHERE id = ?");
            $stmt->execute([$fullname, $email, $dateOfBirth ?: null, $address, $identityCard, $customerId]);
            $_SESSION['customer_name'] = $fullname;
            $_SESSION['customer_email'] = $email;
            $msg = "Cập nhật thông tin thành công!";
        } catch (Exception $e) {
            $error = "Có lỗi xảy ra. Vui lòng thử lại.";
        }
    }
}

// ── Lấy thông tin khách hàng ─────────────────────────────────────────────────
$stmtC = $pdo->prepare("SELECT * FROM customers WHERE id = ?");
$stmtC->execute([$customerId]);
$customer = $stmtC->fetch();

if (!$customer) {
    session_destroy();
    header("Location: login.php");
    exit;
}

// ── Hộp thư thông báo ─────────────────────────────────────────────────────────
$stmtEmails = $pdo->prepare("
    SELECT id, subject, body_html, booking_code, sent_at
    FROM customer_emails
    WHERE customer_id = ?
       OR (customer_id IS NULL AND LOWER(recipient_email) = LOWER(?))
    ORDER BY sent_at DESC, id DESC
    LIMIT 50
");
$stmtEmails->execute([$customerId, trim((string) ($customer['email'] ?? ''))]);
$customerEmails = $stmtEmails->fetchAll();

// ── Lấy lịch sử đặt phòng ────────────────────────────────────────────────────
$filter = $_GET['filter'] ?? 'all';

$sqlH = "SELECT b.*, r.room_number, r.price_per_night, r.image_url as room_image,
                rt.name as room_type_name, rt.max_guests
         FROM bookings b
         JOIN rooms r ON b.room_id = r.id
         JOIN room_types rt ON r.room_type_id = rt.id
         WHERE b.customer_id = ?";

if ($filter !== 'all') {
    $sqlH .= " AND b.status = ?";
}
$sqlH .= " ORDER BY b.created_at DESC";

$stmtH = $pdo->prepare($sqlH);
if ($filter !== 'all') {
    $stmtH->execute([$customerId, $filter]);
} else {
    $stmtH->execute([$customerId]);
}
$bookings = $stmtH->fetchAll();

// ── Tổng thống kê ─────────────────────────────────────────────────────────────
$stmtStats = $pdo->prepare("
    SELECT
        COUNT(*) AS total,
        COALESCE(SUM(CASE WHEN status='checked_out' THEN total_amount ELSE 0 END), 0) AS total_spent,
        COALESCE(SUM(CASE WHEN status='checked_out' THEN total_nights ELSE 0 END), 0) AS total_nights,
        COUNT(CASE WHEN status IN ('pending','confirmed','checked_in') THEN 1 END) AS active_count,
        COUNT(CASE WHEN status='cancelled' THEN 1 END) AS cancelled_count
    FROM bookings WHERE customer_id = ?
");
$stmtStats->execute([$customerId]);
$stats = $stmtStats->fetch();

require_once __DIR__ . '/includes/header.php';
?>

<div class="container py-5">

    <!-- ── Tiêu đề trang ───────────────────────────────────────────────────── -->
    <div class="d-flex align-items-center gap-3 mb-4">
        <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center flex-shrink-0"
             style="width:56px;height:56px;font-size:1.4rem;font-weight:700;">
            <?php echo mb_strtoupper(mb_substr(trim($customer['fullname']), 0, 1, 'UTF-8'), 'UTF-8'); ?>
        </div>
        <div>
            <h4 class="fw-bold mb-0"><?php echo htmlspecialchars($customer['fullname']); ?></h4>
            <span class="text-muted small"><i class="fa-solid fa-phone me-1"></i><?php echo htmlspecialchars($customer['phone']); ?></span>
        </div>
        <span class="badge bg-success ms-auto px-3 py-2 rounded-pill">
            <i class="fa-solid fa-circle-user me-1"></i>Khách hàng thành viên
        </span>
    </div>

    <?php if ($msg): ?>
        <div class="alert alert-success border-0 rounded-4 shadow-sm mb-4">
            <i class="fa-solid fa-circle-check me-2"></i><?php echo $msg; ?>
        </div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger border-0 rounded-4 shadow-sm mb-4">
            <i class="fa-solid fa-circle-exclamation me-2"></i><?php echo $error; ?>
        </div>
    <?php endif; ?>

    <!-- ── Thẻ thống kê ────────────────────────────────────────────────────── -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 text-center h-100">
                <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-inline-flex align-items-center justify-content-center mx-auto mb-2" style="width:44px;height:44px;">
                    <i class="fa-solid fa-calendar-check"></i>
                </div>
                <div class="fs-4 fw-bold"><?php echo $stats['total']; ?></div>
                <div class="small text-muted">Tổng đơn đặt</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 text-center h-100">
                <div class="bg-success bg-opacity-10 text-success rounded-circle d-inline-flex align-items-center justify-content-center mx-auto mb-2" style="width:44px;height:44px;">
                    <i class="fa-solid fa-coins"></i>
                </div>
                <div class="fs-6 fw-bold text-success"><?php echo formatVND($stats['total_spent']); ?></div>
                <div class="small text-muted">Tổng chi tiêu</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 text-center h-100">
                <div class="bg-warning bg-opacity-10 text-warning rounded-circle d-inline-flex align-items-center justify-content-center mx-auto mb-2" style="width:44px;height:44px;">
                    <i class="fa-solid fa-moon"></i>
                </div>
                <div class="fs-4 fw-bold"><?php echo $stats['total_nights']; ?></div>
                <div class="small text-muted">Tổng đêm lưu trú</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 text-center h-100">
                <div class="bg-info bg-opacity-10 text-info rounded-circle d-inline-flex align-items-center justify-content-center mx-auto mb-2" style="width:44px;height:44px;">
                    <i class="fa-solid fa-key"></i>
                </div>
                <div class="fs-4 fw-bold text-info"><?php echo $stats['active_count']; ?></div>
                <div class="small text-muted">Đang hoạt động</div>
            </div>
        </div>
    </div>

    <div class="row g-4">

        <!-- ══ Cột trái: Thông tin cá nhân ═════════════════════════════════ -->
        <div class="col-lg-4">

            <!-- Thông tin cơ bản -->
            <div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
                <h6 class="fw-bold text-uppercase text-muted small mb-3">
                    <i class="fa-solid fa-user me-1"></i>Thông Tin Cá Nhân
                </h6>
                <form action="profile.php" method="POST">
                    <input type="hidden" name="action" value="update_profile">
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Họ và tên <span class="text-danger">*</span></label>
                        <input type="text" class="form-control rounded-3" name="fullname"
                               value="<?php echo htmlspecialchars($customer['fullname']); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Số điện thoại</label>
                        <input type="text" class="form-control rounded-3 bg-light" 
                               value="<?php echo htmlspecialchars($customer['phone']); ?>" disabled>
                        <div class="form-text">Không thể thay đổi số điện thoại.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Email</label>
                        <input type="email" class="form-control rounded-3" name="email"
                               value="<?php echo htmlspecialchars($customer['email'] ?? ''); ?>"
                               placeholder="email@example.com">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Ngày sinh</label>
                        <input type="date" class="form-control rounded-3" name="date_of_birth"
                               value="<?php echo htmlspecialchars($customer['date_of_birth'] ?? ''); ?>">
                        <div class="form-text">Dùng để xác minh voucher BIRTHDAYSTAR.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Số CCCD / CMND</label>
                        <input type="text" class="form-control rounded-3" name="identity_card"
                               value="<?php echo htmlspecialchars($customer['identity_card'] ?? ''); ?>"
                               placeholder="Số căn cước công dân">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Địa chỉ thường trú</label>
                        <input type="text" class="form-control rounded-3" name="address"
                               value="<?php echo htmlspecialchars($customer['address'] ?? ''); ?>"
                               placeholder="Tỉnh / Thành phố">
                    </div>
                    <button type="submit" class="btn btn-primary rounded-3 w-100 fw-bold">
                        <i class="fa-solid fa-floppy-disk me-1"></i>Lưu thay đổi
                    </button>
                </form>
            </div>

            <!-- Ảnh CCCD -->
            <div class="card border-0 shadow-sm rounded-4 p-4">
                <h6 class="fw-bold text-uppercase text-muted small mb-3">
                    <i class="fa-solid fa-id-card me-1"></i>Ảnh Căn Cước Công Dân
                </h6>
                <?php if (!empty($customer['cccd_image']) && file_exists(__DIR__ . '/' . $customer['cccd_image'])): ?>
                    <div class="border rounded-3 overflow-hidden mb-2" style="background:#f8f9fa;">
                        <img src="<?php echo htmlspecialchars($customer['cccd_image']); ?>"
                             alt="Ảnh CCCD"
                             class="img-fluid w-100"
                             style="max-height:200px;object-fit:cover;cursor:zoom-in;"
                             onclick="window.open('<?php echo htmlspecialchars($customer['cccd_image']); ?>','_blank')">
                    </div>
                    <p class="small text-muted mb-0">
                        <i class="fa-solid fa-circle-check text-success me-1"></i>Đã xác thực · Click ảnh để phóng to
                    </p>
                <?php else: ?>
                    <div class="border rounded-3 d-flex flex-column align-items-center justify-content-center text-muted py-4"
                         style="border-style:dashed!important;min-height:140px;">
                        <i class="fa-solid fa-image fs-2 mb-2 opacity-25"></i>
                        <span class="small">Chưa có ảnh CCCD</span>
                    </div>
                    <p class="small text-muted mt-2 mb-0">
                        <i class="fa-solid fa-circle-info me-1"></i>
                        Vui lòng liên hệ lễ tân hoặc <a href="register.php" class="text-decoration-none">cập nhật hồ sơ</a> để tải ảnh CCCD.
                    </p>
                <?php endif; ?>
            </div>

        </div>

        <!-- ══ Cột phải: Lịch sử đặt phòng ═════════════════════════════════ -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-4 p-4 mb-4" id="customer-mailbox">
                <div class="d-flex justify-content-between align-items-center gap-3 mb-3">
                    <div>
                        <h6 class="fw-bold text-uppercase text-muted small mb-1">
                            <i class="fa-solid fa-inbox me-1"></i>Hộp thư thông báo
                        </h6>
                        <p class="small text-muted mb-0">Email đặt phòng và thông tin từ khách sạn.</p>
                    </div>
                    <span class="badge bg-primary rounded-pill"><?php echo count($customerEmails); ?></span>
                </div>

                <?php if (empty($customerEmails)): ?>
                    <div class="text-center text-muted py-4">
                        <i class="fa-regular fa-envelope-open fs-2 d-block mb-2 opacity-25"></i>
                        <span class="small">Chưa có email thông báo nào.</span>
                    </div>
                <?php else: ?>
                    <div class="customer-mail-list">
                        <?php foreach ($customerEmails as $customerEmail): ?>
                            <details class="customer-mail-item">
                                <summary>
                                    <span class="customer-mail-icon"><i class="fa-solid fa-envelope"></i></span>
                                    <span class="customer-mail-heading">
                                        <strong><?php echo htmlspecialchars($customerEmail['subject']); ?></strong>
                                        <small>
                                            <?php echo date('H:i d/m/Y', strtotime($customerEmail['sent_at'])); ?>
                                            <?php if (!empty($customerEmail['booking_code'])): ?>
                                                <span class="mx-1">·</span><?php echo htmlspecialchars($customerEmail['booking_code']); ?>
                                            <?php endif; ?>
                                        </small>
                                    </span>
                                    <i class="fa-solid fa-chevron-down customer-mail-chevron"></i>
                                </summary>
                                <div class="customer-mail-content">
                                    <iframe
                                        title="<?php echo htmlspecialchars($customerEmail['subject'], ENT_QUOTES, 'UTF-8'); ?>"
                                        sandbox=""
                                        referrerpolicy="no-referrer"
                                        loading="lazy"
                                        srcdoc="<?php echo htmlspecialchars($customerEmail['body_html'], ENT_QUOTES, 'UTF-8'); ?>">
                                    </iframe>
                                </div>
                            </details>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="card border-0 shadow-sm rounded-4 p-4">

                <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                    <h6 class="fw-bold text-uppercase text-muted small mb-0">
                        <i class="fa-solid fa-clock-rotate-left me-1"></i>Lịch Sử Đặt Phòng
                    </h6>
                    <!-- Bộ lọc trạng thái -->
                    <div class="d-flex gap-1 flex-wrap">
                        <?php
                        $filters = [
                            'all'        => ['label' => 'Tất cả',    'icon' => 'fa-list',           'color' => 'secondary'],
                            'pending'    => ['label' => 'Chờ xác nhận', 'icon' => 'fa-clock',       'color' => 'warning'],
                            'confirmed'  => ['label' => 'Đã xác nhận', 'icon' => 'fa-circle-check', 'color' => 'info'],
                            'checked_in' => ['label' => 'Đang ở',    'icon' => 'fa-key',            'color' => 'primary'],
                            'checked_out'=> ['label' => 'Đã trả',    'icon' => 'fa-flag-checkered', 'color' => 'success'],
                            'cancelled'  => ['label' => 'Đã hủy',    'icon' => 'fa-ban',            'color' => 'danger'],
                        ];
                        foreach ($filters as $val => $f):
                            $active = ($filter === $val) ? "btn-{$f['color']}" : "btn-outline-{$f['color']}";
                        ?>
                        <a href="profile.php?filter=<?php echo $val; ?>"
                           class="btn btn-sm <?php echo $active; ?> rounded-pill px-2" style="font-size:.75rem;">
                            <i class="fa-solid <?php echo $f['icon']; ?> me-1"></i><?php echo $f['label']; ?>
                        </a>
                        <?php endforeach; ?>
                    </div>
                </div>

                <?php if (empty($bookings)): ?>
                    <div class="text-center text-muted py-5">
                        <i class="fa-solid fa-calendar-xmark fs-2 d-block mb-2 opacity-25"></i>
                        <?php echo $filter === 'all' ? 'Bạn chưa có đơn đặt phòng nào.' : 'Không có đơn nào ở trạng thái này.'; ?>
                        <br>
                        <a href="search.php" class="btn btn-accent rounded-pill px-4 mt-3">
                            <i class="fa-solid fa-magnifying-glass me-1"></i>Tìm phòng ngay
                        </a>
                    </div>
                <?php else: ?>
                    <div class="d-flex flex-column gap-3">
                    <?php foreach ($bookings as $b):
                        $statusMap = [
                            'pending'     => ['label' => 'Chờ xác nhận',  'class' => 'warning text-dark', 'icon' => 'fa-clock'],
                            'confirmed'   => ['label' => 'Đã xác nhận',   'class' => 'info text-dark',    'icon' => 'fa-circle-check'],
                            'checked_in'  => ['label' => 'Đang ở',        'class' => 'primary',           'icon' => 'fa-key'],
                            'checked_out' => ['label' => 'Đã trả phòng',  'class' => 'success',           'icon' => 'fa-flag-checkered'],
                            'cancelled'   => ['label' => 'Đã hủy',        'class' => 'danger',            'icon' => 'fa-ban'],
                        ];
                        $s = $statusMap[$b['status']] ?? ['label' => $b['status'], 'class' => 'secondary', 'icon' => 'fa-circle'];
                        $isActive = in_array($b['status'], ['pending', 'confirmed', 'checked_in']);
                    ?>
                        <div class="card border-0 rounded-4 shadow-sm overflow-hidden <?php echo $b['status'] === 'cancelled' ? 'opacity-75' : ''; ?>">
                            <div class="row g-0">
                                <!-- Ảnh phòng -->
                                <div class="col-md-3 col-4">
                                    <img src="<?php echo htmlspecialchars($b['room_image'] ?? 'assets/images/room-default.jpg'); ?>"
                                         alt="Phòng <?php echo htmlspecialchars($b['room_number']); ?>"
                                         class="img-fluid h-100 w-100"
                                         style="object-fit:cover;min-height:130px;">
                                </div>

                                <!-- Chi tiết đơn -->
                                <div class="col-md-9 col-8 p-3">
                                    <div class="d-flex justify-content-between align-items-start flex-wrap gap-1 mb-2">
                                        <div>
                                            <span class="font-monospace fw-bold text-primary"><?php echo htmlspecialchars($b['booking_code']); ?></span>
                                            <span class="badge bg-dark ms-2">Phòng <?php echo htmlspecialchars($b['room_number']); ?></span>
                                        </div>
                                        <span class="badge bg-<?php echo $s['class']; ?> rounded-pill px-2">
                                            <i class="fa-solid <?php echo $s['icon']; ?> me-1"></i><?php echo $s['label']; ?>
                                        </span>
                                    </div>

                                    <div class="small text-muted mb-1">
                                        <i class="fa-solid fa-bed text-primary me-1"></i><?php echo htmlspecialchars($b['room_type_name']); ?>
                                        &bull; <i class="fa-solid fa-users text-primary ms-1 me-1"></i>Tối đa <?php echo $b['max_guests']; ?> khách
                                    </div>

                                    <div class="row g-2 mt-1">
                                        <div class="col-6">
                                            <div class="small text-muted">
                                                <i class="fa-regular fa-calendar-check text-success me-1"></i>
                                                <strong>Nhận:</strong> <?php echo date('d/m/Y', strtotime($b['check_in'])); ?>
                                            </div>
                                            <div class="small text-muted">
                                                <i class="fa-regular fa-calendar-xmark text-danger me-1"></i>
                                                <strong>Trả:</strong> <?php echo date('d/m/Y', strtotime($b['check_out'])); ?>
                                            </div>
                                        </div>
                                        <div class="col-6 text-end">
                                            <div class="small text-muted"><?php echo $b['total_nights']; ?> đêm</div>
                                            <div class="fw-bold text-success"><?php echo formatVND($b['total_amount']); ?></div>
                                            <?php if (!empty($b['voucher_code'])): ?>
                                                <div class="small text-primary">Voucher <?php echo htmlspecialchars($b['voucher_code']); ?></div>
                                                <?php if ((float) ($b['discount_amount'] ?? 0) > 0): ?>
                                                    <div class="small text-success">Giảm <?php echo formatVND($b['discount_amount']); ?></div>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        </div>
                                    </div>

                                    <?php if (!empty($b['notes'])): ?>
                                    <div class="mt-2 p-2 bg-light rounded-3 small text-muted">
                                        <i class="fa-solid fa-note-sticky me-1"></i><?php echo htmlspecialchars($b['notes']); ?>
                                    </div>
                                    <?php endif; ?>

                                    <?php if ($isActive): ?>
                                    <div class="mt-2 d-flex gap-2">
                                        <a href="lookup.php?booking_code=<?php echo urlencode($b['booking_code']); ?>"
                                           class="btn btn-sm btn-outline-primary rounded-pill px-3">
                                            <i class="fa-solid fa-receipt me-1"></i>Tra cứu / Check-out
                                        </a>
                                    </div>
                                    <?php endif; ?>

                                    <div class="mt-1 text-muted" style="font-size:.72rem;">
                                        <i class="fa-regular fa-clock me-1"></i>Đặt lúc: <?php echo $b['created_at'] ? date('H:i d/m/Y', strtotime($b['created_at'])) : '—'; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    </div>

                    <div class="mt-3 pt-2 border-top small text-muted">
                        Hiển thị <strong><?php echo count($bookings); ?></strong> đơn<?php echo $filter !== 'all' ? ' (đang lọc)' : ''; ?>.
                        <a href="search.php" class="ms-2 text-primary text-decoration-none fw-semibold">
                            <i class="fa-solid fa-plus me-1"></i>Đặt phòng mới
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    </div><!-- /row -->
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

