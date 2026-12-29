<?php
require_once __DIR__ . '/../includes/admin_header.php';
require_once __DIR__ . '/../includes/seed_helper.php';

$pdo = getDBConnection();
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = cleanInput($_POST['action']);

    if ($action === 'quick_seed') {
        $count = intval($_POST['count'] ?? 10);
        $count = max(1, min(50, $count));
        $res = seedSampleData($pdo, $count, false);
        if ($res['ok']) {
            $message = "Đã thêm thành công {$res['customers_count']} khách hàng và {$res['bookings_count']} đơn đặt phòng mới!";
        } else {
            $error = $res['message'];
        }
    } elseif ($action === 'reset_seed') {
        $res = seedSampleData($pdo, 15, true);
        if ($res['ok']) {
            $message = "Đã dọn dẹp và nạp mới {$res['customers_count']} khách hàng cùng {$res['bookings_count']} đơn đặt phòng chuẩn!";
        } else {
            $error = $res['message'];
        }
    }
}

// Lấy thống kê hiện tại
$totalCust = (int)$pdo->query("SELECT COUNT(*) FROM customers")->fetchColumn();
$regCust   = (int)$pdo->query("SELECT COUNT(*) FROM customers WHERE password IS NOT NULL AND password != ''")->fetchColumn();
$guestCust = (int)$pdo->query("SELECT COUNT(*) FROM customers WHERE password IS NULL OR password = ''")->fetchColumn();

$totalBookings   = (int)$pdo->query("SELECT COUNT(*) FROM bookings")->fetchColumn();
$pendingBookings = (int)$pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'pending'")->fetchColumn();
$checkInBookings = (int)$pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'checked_in'")->fetchColumn();
$doneBookings    = (int)$pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'checked_out'")->fetchColumn();

$occupiedRooms = (int)$pdo->query("SELECT COUNT(*) FROM rooms WHERE status = 'occupied'")->fetchColumn();
$totalRooms    = (int)$pdo->query("SELECT COUNT(*) FROM rooms")->fetchColumn();

$totalRev = (float)$pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM bookings WHERE status = 'checked_out'")->fetchColumn();
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
    <div>
        <h3 class="fw-bold mb-1"><i class="fa-solid fa-database text-info me-2"></i>Tạo & Quản Lý Dữ Liệu Mẫu</h3>
        <p class="text-muted mb-0">Công cụ sinh tự động hồ sơ khách hàng, khách vãng lai và các đơn đặt phòng thử nghiệm</p>
    </div>
    <div class="d-flex gap-2">
        <a href="customers.php" class="btn btn-outline-primary rounded-pill">
            <i class="fa-solid fa-users me-1"></i>Xem danh sách khách
        </a>
        <a href="bookings.php" class="btn btn-outline-dark rounded-pill">
            <i class="fa-solid fa-calendar-check me-1"></i>Xem danh sách đơn
        </a>
    </div>
</div>

<?php if ($message): ?>
    <div class="alert alert-success border-0 shadow-sm rounded-4 mb-4">
        <i class="fa-solid fa-circle-check me-2"></i><?php echo $message; ?>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-danger border-0 shadow-sm rounded-4 mb-4">
        <i class="fa-solid fa-triangle-exclamation me-2"></i><?php echo $error; ?>
    </div>
<?php endif; ?>

<!-- Thống kê hiện trạng -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
            <div class="d-flex align-items-center gap-3">
                <div class="bg-primary bg-opacity-10 text-primary p-3 rounded-circle fs-4">
                    <i class="fa-solid fa-users"></i>
                </div>
                <div>
                    <div class="small text-muted">Tổng Khách Hàng</div>
                    <div class="fs-4 fw-bold text-dark"><?php echo $totalCust; ?></div>
                    <div class="small text-muted mt-1">
                        <span class="badge bg-success bg-opacity-10 text-success me-1"><?php echo $regCust; ?> có TK</span>
                        <span class="badge bg-secondary bg-opacity-10 text-secondary"><?php echo $guestCust; ?> vãng lai</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
            <div class="d-flex align-items-center gap-3">
                <div class="bg-success bg-opacity-10 text-success p-3 rounded-circle fs-4">
                    <i class="fa-solid fa-calendar-days"></i>
                </div>
                <div>
                    <div class="small text-muted">Tổng Đơn Đặt Phòng</div>
                    <div class="fs-4 fw-bold text-dark"><?php echo $totalBookings; ?></div>
                    <div class="small text-muted mt-1">
                        <span class="badge bg-warning text-dark me-1"><?php echo $pendingBookings; ?> chờ</span>
                        <span class="badge bg-primary me-1"><?php echo $checkInBookings; ?> đang ở</span>
                        <span class="badge bg-success"><?php echo $doneBookings; ?> xong</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
            <div class="d-flex align-items-center gap-3">
                <div class="bg-warning bg-opacity-10 text-warning p-3 rounded-circle fs-4">
                    <i class="fa-solid fa-door-open"></i>
                </div>
                <div>
                    <div class="small text-muted">Phòng Đang Có Khách</div>
                    <div class="fs-4 fw-bold text-dark"><?php echo $occupiedRooms; ?> <small class="fs-6 text-muted">/ <?php echo $totalRooms; ?> phòng</small></div>
                    <div class="small text-muted mt-1">Trạng thái: Occupied</div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
            <div class="d-flex align-items-center gap-3">
                <div class="bg-info bg-opacity-10 text-info p-3 rounded-circle fs-4">
                    <i class="fa-solid fa-money-bill-wave"></i>
                </div>
                <div>
                    <div class="small text-muted">Doanh Thu Tích Lũy</div>
                    <div class="fs-5 fw-bold text-success"><?php echo formatVND($totalRev); ?></div>
                    <div class="small text-muted mt-1">Từ các đơn hoàn tất</div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Các tùy chọn nạp dữ liệu -->
<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm rounded-4 p-4 h-100">
            <h5 class="fw-bold mb-3 text-primary">
                <i class="fa-solid fa-plus-circle me-2"></i>Thêm Dữ Liệu Mẫu Bổ Sung
            </h5>
            <p class="text-muted small">
                Thêm thêm khách hàng mới và đơn đặt phòng mới vào hệ thống mà <strong>không làm mất dữ liệu hiện có</strong>.
                Hệ thống sẽ tự động cân bằng giữa <strong>Khách vãng lai</strong> và <strong>Khách có tài khoản</strong>.
            </p>

            <form action="sample-data.php" method="POST" class="mt-4">
                <input type="hidden" name="action" value="quick_seed">
                <div class="mb-3">
                    <label class="form-label fw-bold small">Chọn số lượng khách muốn sinh thêm:</label>
                    <div class="row g-2">
                        <div class="col-4">
                            <label class="btn btn-outline-primary w-100 rounded-3 py-2 text-center">
                                <input type="radio" name="count" value="10" checked class="d-none">
                                <div class="fw-bold fs-5">10</div>
                                <small>Khách hàng</small>
                            </label>
                        </div>
                        <div class="col-4">
                            <label class="btn btn-outline-primary w-100 rounded-3 py-2 text-center">
                                <input type="radio" name="count" value="20" class="d-none">
                                <div class="fw-bold fs-5">20</div>
                                <small>Khách hàng</small>
                            </label>
                        </div>
                        <div class="col-4">
                            <label class="btn btn-outline-primary w-100 rounded-3 py-2 text-center">
                                <input type="radio" name="count" value="30" class="d-none">
                                <div class="fw-bold fs-5">30</div>
                                <small>Khách hàng</small>
                            </label>
                        </div>
                    </div>
                </div>

                <div class="alert alert-light border small text-muted mb-4">
                    <i class="fa-solid fa-circle-info text-primary me-1"></i>
                    Mỗi khách hàng sẽ được tự động tạo từ 1 đến 3 đơn đặt phòng với đủ các trạng thái (Chờ xác nhận, Đang ở, Đã trả phòng, Đã hủy).
                </div>

                <button type="submit" class="btn btn-primary rounded-pill px-4">
                    <i class="fa-solid fa-wand-magic-sparkles me-2"></i>Sinh Thêm Dữ Liệu Ngay
                </button>
            </form>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card border-0 shadow-sm rounded-4 p-4 h-100 border-start border-4 border-danger">
            <h5 class="fw-bold mb-3 text-danger">
                <i class="fa-solid fa-rotate me-2"></i>Làm Mới & Nạp Lại Chuẩn (Reset & Seed)
            </h5>
            <p class="text-muted small">
                Xóa toàn bộ khách hàng và đơn đặt phòng thử nghiệm hiện tại, sau đó khởi tạo lại bộ dữ liệu mẫu chuẩn gồm <strong>15 khách hàng</strong> (gồm cả khách vãng lai) và <strong>~30 đơn đặt phòng</strong>.
            </p>

            <div class="alert alert-warning border-0 small mb-4">
                <i class="fa-solid fa-triangle-exclamation me-1"></i>
                <strong>Lưu ý:</strong> Hành động này sẽ dọn sạch các đơn đặt phòng, thanh toán và khách hàng cũ để hệ thống trở về trạng thái mẫu ban đầu sạch sẽ.
            </div>

            <form action="sample-data.php" method="POST" onsubmit="return confirm('Bạn có chắc chắn muốn xóa toàn bộ khách và đơn hiện tại để nạp lại dữ liệu mẫu mới?');" class="mt-auto">
                <input type="hidden" name="action" value="reset_seed">
                <button type="submit" class="btn btn-danger rounded-pill px-4">
                    <i class="fa-solid fa-arrows-rotate me-2"></i>Reset & Nạp Lại Dữ Liệu Mẫu
                </button>
            </form>
        </div>
    </div>
</div>

</main>
</div>
</body>
</html>

