<?php
require_once __DIR__ . '/../includes/admin_header.php';

$pdo = getDBConnection();
ensureCccdImageColumnExists($pdo);


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $delId = intval($_POST['customer_id'] ?? 0);
    $res = deleteCustomerSafely($pdo, $delId);
    if ($res['ok']) {
        $_SESSION['flash_message'] = $res['message'];
    } else {
        $_SESSION['flash_error'] = $res['message'];
    }
    header('Location: customers.php');
    exit;
}

$customerId = intval($_GET['id'] ?? 0);
if (!$customerId) {
    header("Location: customers.php");
    exit;
}

$stmtC = $pdo->prepare("
    SELECT c.*,
           COUNT(b.id) AS total_bookings,
           COALESCE(SUM(CASE WHEN b.status='checked_out' THEN b.total_amount ELSE 0 END), 0) AS total_spent,
           COALESCE(SUM(CASE WHEN b.status='checked_out' THEN b.total_nights ELSE 0 END), 0) AS total_nights,
           MAX(b.created_at) AS last_booking_at,
           MIN(b.created_at) AS first_booking_at
    FROM customers c
    LEFT JOIN bookings b ON c.id = b.customer_id
    WHERE c.id = ?
    GROUP BY c.id
");
$stmtC->execute([$customerId]);
$customer = $stmtC->fetch();

if (!$customer) {
    header("Location: customers.php");
    exit;
}

$stmtStat = $pdo->prepare("
    SELECT status, COUNT(*) AS cnt,
           COALESCE(SUM(total_amount), 0) AS amount,
           COALESCE(SUM(total_nights), 0) AS nights
    FROM bookings
    WHERE customer_id = ?
    GROUP BY status
");
$stmtStat->execute([$customerId]);
$statRows = $stmtStat->fetchAll();
$statByStatus = [];
foreach ($statRows as $row) {
    $statByStatus[$row['status']] = $row;
}

$filterStatus = $_GET['status'] ?? 'all';
$sqlB = "
    SELECT b.*, r.room_number, r.price_per_night, r.image_url AS room_image,
           rt.name AS room_type_name, rt.max_guests
    FROM bookings b
    JOIN rooms r ON b.room_id = r.id
    JOIN room_types rt ON r.room_type_id = rt.id
    WHERE b.customer_id = ?
";
$paramsB = [$customerId];
if ($filterStatus !== 'all') {
    $sqlB .= " AND b.status = ?";
    $paramsB[] = $filterStatus;
}
$sqlB .= " ORDER BY b.created_at DESC";
$stmtB = $pdo->prepare($sqlB);
$stmtB->execute($paramsB);
$bookings = $stmtB->fetchAll();

$statusMap = [
    'pending'     => ['label' => 'Chờ xác nhận',  'class' => 'warning',  'text' => 'text-dark', 'icon' => 'fa-clock'],
    'confirmed'   => ['label' => 'Đã xác nhận',   'class' => 'info',     'text' => 'text-dark', 'icon' => 'fa-circle-check'],
    'checked_in'  => ['label' => 'Đang ở',        'class' => 'primary',  'text' => '',          'icon' => 'fa-key'],
    'checked_out' => ['label' => 'Đã trả phòng',  'class' => 'success',  'text' => '',          'icon' => 'fa-flag-checkered'],
    'cancelled'   => ['label' => 'Đã hủy',        'class' => 'danger',   'text' => '',          'icon' => 'fa-ban'],
];

$avatarPalette = ['#2563eb', '#059669', '#d97706', '#7c3aed', '#db2777', '#0891b2', '#ea580c', '#4f46e5'];
$initial = mb_strtoupper(mb_substr(trim($customer['fullname']), 0, 1, 'UTF-8'), 'UTF-8');
$avatarColor = $avatarPalette[$customer['id'] % count($avatarPalette)];
$cccdFileOk = !empty($customer['cccd_image']) && file_exists(__DIR__ . '/../' . $customer['cccd_image']);
?>

<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="customers.php" class="text-decoration-none"><i class="fa-solid fa-users me-1"></i>Khách hàng</a></li>
        <li class="breadcrumb-item active"><?php echo htmlspecialchars($customer['fullname']); ?></li>
    </ol>
</nav>

<div class="cust-profile-card mb-4">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
        <div class="d-flex align-items-center gap-3">
            <div class="cust-avatar" style="width:64px;height:64px;font-size:1.5rem;background:<?php echo $avatarColor; ?>;">
                <?php echo htmlspecialchars($initial); ?>
            </div>
            <div>
                <h4 class="fw-bold mb-2"><?php echo htmlspecialchars($customer['fullname']); ?></h4>
                <div class="d-flex gap-2 flex-wrap">
                    <?php if (!empty($customer['password'])): ?>
                        <span class="badge rounded-pill bg-success"><i class="fa-solid fa-circle-check me-1"></i>Đã đăng ký tài khoản</span>
                    <?php else: ?>
                        <span class="badge rounded-pill bg-secondary">Khách vãng lai</span>
                    <?php endif; ?>
                    <?php if ($cccdFileOk): ?>
                        <span class="badge rounded-pill bg-info text-dark"><i class="fa-solid fa-id-card me-1"></i>Có ảnh CCCD</span>
                    <?php endif; ?>
                    <span class="badge rounded-pill bg-white text-dark"><?php echo htmlspecialchars($customer['phone']); ?></span>
                </div>
            </div>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-light rounded-pill px-4 fw-semibold" data-bs-toggle="modal" data-bs-target="#editModal">
                <i class="fa-solid fa-user-pen me-1"></i>Sửa thông tin
            </button>
            <button class="btn btn-outline-danger rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#deleteDetailModal">
                <i class="fa-solid fa-trash me-1"></i>Xóa khách hàng
            </button>
            <a href="customers.php" class="btn btn-outline-light rounded-pill px-3">
                <i class="fa-solid fa-arrow-left me-1"></i>Quay lại
            </a>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="cust-stat">
            <div class="cust-stat-icon bg-primary bg-opacity-10 text-primary"><i class="fa-solid fa-calendar-check"></i></div>
            <div>
                <div class="fs-4 fw-bold lh-1"><?php echo (int)$customer['total_bookings']; ?></div>
                <div class="small text-muted mt-1">Lần đặt phòng</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="cust-stat">
            <div class="cust-stat-icon bg-success bg-opacity-10 text-success"><i class="fa-solid fa-coins"></i></div>
            <div>
                <div class="fs-6 fw-bold text-success lh-sm"><?php echo formatVND($customer['total_spent']); ?></div>
                <div class="small text-muted mt-1">Đã thanh toán</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="cust-stat">
            <div class="cust-stat-icon bg-warning bg-opacity-10 text-warning"><i class="fa-solid fa-moon"></i></div>
            <div>
                <div class="fs-4 fw-bold lh-1"><?php echo (int)$customer['total_nights']; ?></div>
                <div class="small text-muted mt-1">Đêm lưu trú</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="cust-stat">
            <div class="cust-stat-icon bg-danger bg-opacity-10 text-danger"><i class="fa-solid fa-ban"></i></div>
            <div>
                <div class="fs-4 fw-bold text-danger lh-1"><?php echo (int)($statByStatus['cancelled']['cnt'] ?? 0); ?></div>
                <div class="small text-muted mt-1">Đơn đã hủy</div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-xl-4 col-lg-5">
        <div class="card border-0 shadow-sm rounded-4 mb-4 overflow-hidden">
            <div class="card-header bg-white border-0 pt-3 pb-0 px-4">
                <h6 class="fw-bold mb-0"><i class="fa-solid fa-user text-primary me-2"></i>Thông tin cá nhân</h6>
            </div>
            <div class="card-body p-0 pt-2">
                <div class="cust-info-row">
                    <div class="cust-info-ico"><i class="fa-solid fa-signature"></i></div>
                    <div>
                        <div class="small text-muted">Họ và tên</div>
                        <div class="fw-bold"><?php echo htmlspecialchars($customer['fullname']); ?></div>
                    </div>
                </div>
                <div class="cust-info-row">
                    <div class="cust-info-ico"><i class="fa-solid fa-phone"></i></div>
                    <div>
                        <div class="small text-muted">Điện thoại</div>
                        <a href="tel:<?php echo htmlspecialchars($customer['phone']); ?>" class="fw-semibold text-decoration-none">
                            <?php echo htmlspecialchars($customer['phone']); ?>
                        </a>
                    </div>
                </div>
                <div class="cust-info-row">
                    <div class="cust-info-ico"><i class="fa-solid fa-envelope"></i></div>
                    <div>
                        <div class="small text-muted">Email</div>
                        <?php if (!empty($customer['email'])): ?>
                            <a href="mailto:<?php echo htmlspecialchars($customer['email']); ?>" class="text-decoration-none small">
                                <?php echo htmlspecialchars($customer['email']); ?>
                            </a>
                        <?php else: ?>
                            <span class="text-muted">—</span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="cust-info-row">
                    <div class="cust-info-ico"><i class="fa-solid fa-id-card"></i></div>
                    <div>
                        <div class="small text-muted">Số CCCD / CMND</div>
                        <div class="font-monospace"><?php echo htmlspecialchars($customer['identity_card'] ?: '—'); ?></div>
                    </div>
                </div>
                <div class="cust-info-row">
                    <div class="cust-info-ico"><i class="fa-solid fa-location-dot"></i></div>
                    <div>
                        <div class="small text-muted">Địa chỉ</div>
                        <div><?php echo htmlspecialchars($customer['address'] ?: '—'); ?></div>
                    </div>
                </div>
                <div class="cust-info-row">
                    <div class="cust-info-ico"><i class="fa-regular fa-calendar"></i></div>
                    <div>
                        <div class="small text-muted">Ngày tạo hồ sơ</div>
                        <div class="small"><?php echo $customer['created_at'] ? date('H:i d/m/Y', strtotime($customer['created_at'])) : '—'; ?></div>
                    </div>
                </div>
                <div class="cust-info-row">
                    <div class="cust-info-ico"><i class="fa-solid fa-clock-rotate-left"></i></div>
                    <div>
                        <div class="small text-muted">Đặt lần đầu / lần cuối</div>
                        <div class="small">
                            <?php echo $customer['first_booking_at'] ? date('d/m/Y', strtotime($customer['first_booking_at'])) : '—'; ?>
                            &nbsp;→&nbsp;
                            <?php echo $customer['last_booking_at'] ? date('d/m/Y', strtotime($customer['last_booking_at'])) : '—'; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-header bg-white border-0 pt-3 pb-0 px-4">
                <h6 class="fw-bold mb-0"><i class="fa-solid fa-chart-bar text-primary me-2"></i>Phân tích đơn đặt phòng</h6>
            </div>
            <div class="card-body px-4 pb-3 pt-3">
                <?php
                $allStatuses = ['pending', 'confirmed', 'checked_in', 'checked_out', 'cancelled'];
                foreach ($allStatuses as $st):
                    $cnt = $statByStatus[$st]['cnt'] ?? 0;
                    $s = $statusMap[$st];
                    $pct = $customer['total_bookings'] > 0 ? round($cnt / $customer['total_bookings'] * 100) : 0;
                ?>
                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="small fw-semibold">
                            <span class="badge bg-<?php echo $s['class']; ?> <?php echo $s['text']; ?> me-1">
                                <i class="fa-solid <?php echo $s['icon']; ?>"></i>
                            </span>
                            <?php echo $s['label']; ?>
                        </span>
                        <span class="small fw-bold"><?php echo $cnt; ?> đơn</span>
                    </div>
                    <div class="progress" style="height:6px;border-radius:10px;">
                        <div class="progress-bar bg-<?php echo $s['class']; ?>" style="width:<?php echo $pct; ?>%;border-radius:10px;"></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-header bg-white border-0 pt-3 pb-0 px-4">
                <h6 class="fw-bold mb-0"><i class="fa-solid fa-id-card text-primary me-2"></i>Ảnh căn cước công dân</h6>
            </div>
            <div class="card-body px-4 pb-4 pt-3">
                <?php if ($cccdFileOk): ?>
                    <div class="border rounded-3 overflow-hidden shadow-sm">
                        <img src="../<?php echo htmlspecialchars($customer['cccd_image']); ?>"
                             alt="Ảnh CCCD"
                             class="img-fluid w-100"
                             style="max-height:230px;object-fit:cover;cursor:zoom-in;"
                             onclick="window.open('../<?php echo htmlspecialchars($customer['cccd_image']); ?>','_blank')"
                             title="Click để xem toàn màn hình">
                    </div>
                    <p class="small text-muted mt-2 mb-0">
                        <i class="fa-solid fa-magnifying-glass-plus me-1 text-primary"></i>Click ảnh để phóng to
                    </p>
                <?php else: ?>
                    <div class="border rounded-3 d-flex flex-column align-items-center justify-content-center text-muted py-4"
                         style="border-style:dashed!important;min-height:140px;">
                        <i class="fa-solid fa-image fs-2 mb-2 opacity-25"></i>
                        <span class="small">Khách hàng chưa có ảnh CCCD</span>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-xl-8 col-lg-7">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-header bg-white border-0 pt-3 px-4">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h6 class="fw-bold mb-0">
                        <i class="fa-solid fa-clock-rotate-left text-primary me-2"></i>
                        Lịch sử đặt phòng
                        <span class="badge bg-primary rounded-pill ms-1"><?php echo (int)$customer['total_bookings']; ?></span>
                    </h6>
                    <div class="d-flex gap-1 flex-wrap">
                        <?php
                        $tabFilters = ['all' => 'Tất cả'] + array_map(fn($s) => $s['label'], $statusMap);
                        foreach ($tabFilters as $val => $label):
                            $isActive = ($filterStatus === $val);
                            $tabClass = $isActive ? 'btn-dark' : 'btn-outline-secondary';
                            $cnt = ($val === 'all') ? $customer['total_bookings'] : ($statByStatus[$val]['cnt'] ?? 0);
                        ?>
                        <a href="customer-detail.php?id=<?php echo $customerId; ?>&status=<?php echo $val; ?>"
                           class="btn btn-sm <?php echo $tabClass; ?> rounded-pill" style="font-size:.75rem;">
                            <?php echo $label; ?>
                            <span class="badge bg-white text-dark ms-1" style="font-size:.65rem;"><?php echo $cnt; ?></span>
                        </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <div class="card-body p-4">
                <?php if (empty($bookings)): ?>
                    <div class="text-center text-muted py-5">
                        <i class="fa-solid fa-calendar-xmark fs-2 d-block mb-2 opacity-25"></i>
                        <?php echo $filterStatus === 'all' ? 'Khách hàng chưa có đơn đặt phòng nào.' : 'Không có đơn nào ở trạng thái này.'; ?>
                    </div>
                <?php else: ?>
                    <div class="d-flex flex-column gap-3">
                        <?php foreach ($bookings as $b):
                            $s = $statusMap[$b['status']] ?? ['label' => $b['status'], 'class' => 'secondary', 'text' => '', 'icon' => 'fa-circle'];
                        ?>
                            <div class="cust-booking-card position-relative">
                                <div class="position-absolute top-0 start-0 h-100 bg-<?php echo $s['class']; ?>" style="width:4px;"></div>
                                <div class="d-flex align-items-stretch">
                                    <div class="cust-room-thumb flex-shrink-0">
                                        <?php
                                        $roomImg = $b['room_image'] ?? '';
                                        $roomImgOk = $roomImg && file_exists(__DIR__ . '/../' . $roomImg);
                                        if ($roomImgOk): ?>
                                            <img src="../<?php echo htmlspecialchars($roomImg); ?>" alt="">
                                        <?php else: ?>
                                            <i class="fa-solid fa-door-open fs-5 opacity-75"></i>
                                            <span>P.<?php echo htmlspecialchars($b['room_number']); ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="flex-grow-1 p-3">
                                        <div class="d-flex justify-content-between align-items-start flex-wrap gap-1 mb-2">
                                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                                <span class="font-monospace fw-bold text-primary"><?php echo htmlspecialchars($b['booking_code']); ?></span>
                                                <span class="badge bg-dark rounded-pill">Phòng <?php echo htmlspecialchars($b['room_number']); ?></span>
                                                <span class="badge bg-<?php echo $s['class']; ?> <?php echo $s['text']; ?> rounded-pill">
                                                    <i class="fa-solid <?php echo $s['icon']; ?> me-1"></i><?php echo $s['label']; ?>
                                                </span>
                                            </div>
                                            <span class="text-muted small">
                                                <i class="fa-regular fa-clock me-1"></i>
                                                <?php echo $b['created_at'] ? date('H:i d/m/Y', strtotime($b['created_at'])) : '—'; ?>
                                            </span>
                                        </div>
                                        <div class="small text-muted mb-2">
                                            <i class="fa-solid fa-bed text-primary me-1"></i><?php echo htmlspecialchars($b['room_type_name']); ?>
                                            &bull; Tối đa <?php echo $b['max_guests']; ?> khách
                                        </div>
                                        <div class="row g-2 align-items-center">
                                            <div class="col-md-7">
                                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                                    <span class="badge bg-success bg-opacity-10 text-success px-2 py-2">
                                                        Nhận: <?php echo date('d/m/Y', strtotime($b['check_in'])); ?>
                                                    </span>
                                                    <i class="fa-solid fa-arrow-right text-muted small"></i>
                                                    <span class="badge bg-danger bg-opacity-10 text-danger px-2 py-2">
                                                        Trả: <?php echo date('d/m/Y', strtotime($b['check_out'])); ?>
                                                    </span>
                                                    <span class="badge bg-dark bg-opacity-10 text-dark px-2 py-2">
                                                        <?php echo $b['total_nights']; ?> đêm
                                                    </span>
                                                </div>
                                            </div>
                                            <div class="col-md-5 text-md-end">
                                                <span class="fs-6 fw-bold text-success"><?php echo formatVND($b['total_amount']); ?></span>
                                                <div class="small text-muted"><?php echo formatVND($b['price_per_night']); ?>/đêm</div>
                                            </div>
                                        </div>
                                        <?php if (!empty($b['notes'])): ?>
                                        <div class="mt-2 p-2 bg-light rounded-3 small text-muted">
                                            <i class="fa-solid fa-note-sticky me-1 text-warning"></i><?php echo htmlspecialchars($b['notes']); ?>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="mt-4 pt-3 border-top d-flex justify-content-between align-items-center text-muted small">
                        <span>Hiển thị <strong><?php echo count($bookings); ?></strong> đơn<?php echo $filterStatus !== 'all' ? ' (đang lọc)' : ''; ?>.</span>
                        <?php if ($filterStatus !== 'all'): ?>
                            <a href="customer-detail.php?id=<?php echo $customerId; ?>" class="text-decoration-none">
                                <i class="fa-solid fa-xmark me-1"></i>Xem tất cả
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="editModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-user-pen me-2 text-primary"></i>Sửa thông tin khách hàng</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="customers.php" method="POST">
                <div class="modal-body pt-3">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="customer_id" value="<?php echo $customer['id']; ?>">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Họ và tên <span class="text-danger">*</span></label>
                        <input type="text" class="form-control rounded-3" name="fullname" value="<?php echo htmlspecialchars($customer['fullname']); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Số điện thoại <span class="text-danger">*</span></label>
                        <input type="text" class="form-control rounded-3" name="phone" value="<?php echo htmlspecialchars($customer['phone']); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Email</label>
                        <input type="email" class="form-control rounded-3" name="email" value="<?php echo htmlspecialchars($customer['email']); ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Số CCCD / CMND</label>
                        <input type="text" class="form-control rounded-3" name="identity_card" value="<?php echo htmlspecialchars($customer['identity_card']); ?>">
                    </div>
                    <div class="mb-0">
                        <label class="form-label fw-bold">Địa chỉ thường trú</label>
                        <input type="text" class="form-control rounded-3" name="address" value="<?php echo htmlspecialchars($customer['address']); ?>">
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light rounded-pill" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-accent rounded-pill">
                        <i class="fa-solid fa-floppy-disk me-1"></i>Lưu thay đổi
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

</main>
</div>

<div class="modal fade" id="deleteDetailModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold text-danger"><i class="fa-solid fa-triangle-exclamation me-2"></i>Xác nhận xóa khách hàng</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="customer-detail.php?id=<?php echo $customerId; ?>" method="POST">
                <div class="modal-body pt-3">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="customer_id" value="<?php echo $customerId; ?>">
                    
                    <p class="mb-2">Bạn có chắc chắn muốn xóa hồ sơ khách hàng <strong><?php echo htmlspecialchars($customer['fullname']); ?></strong> (<?php echo htmlspecialchars($customer['phone']); ?>)?</p>
                    
                    <?php if ((int)$customer['total_bookings'] > 0): ?>
                        <div class="alert alert-warning border-0 rounded-3 small mb-2">
                            <i class="fa-solid fa-circle-exclamation me-1"></i>
                            Khách hàng này hiện có <strong><?php echo (int)$customer['total_bookings']; ?></strong> đơn đặt phòng. Khi xóa, toàn bộ đơn đặt phòng và thanh toán liên quan sẽ được xóa, các phòng đang ở (nếu có) sẽ tự động chuyển về trạng thái phòng Trống (Available).
                        </div>
                    <?php endif; ?>

                    <div class="alert alert-danger bg-danger bg-opacity-10 border-0 rounded-3 small mb-0 text-danger">
                        <i class="fa-solid fa-info-circle me-1"></i> Hành động này sẽ xóa vĩnh viễn hồ sơ và <strong>không thể hoàn tác</strong>!
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light rounded-pill" data-bs-dismiss="modal">Hủy bỏ</button>
                    <button type="submit" class="btn btn-danger rounded-pill px-4">
                        <i class="fa-solid fa-trash me-1"></i>Xác nhận xóa vĩnh viễn
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

</body>
</html>
