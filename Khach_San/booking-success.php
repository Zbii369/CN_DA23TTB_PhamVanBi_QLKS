<?php
require_once __DIR__ . '/includes/header.php';

$pdo = getDBConnection();
ensureCityColumnExists($pdo);

$bookingCode = isset($_GET['code']) ? cleanInput($_GET['code']) : '';
$groupCode = isset($_GET['group']) ? cleanInput($_GET['group']) : '';

$bookings = [];
if ($groupCode !== '') {
    $stmt = $pdo->prepare("SELECT b.*, c.fullname, c.phone, c.email, r.room_number, rt.name as room_type 
                           FROM bookings b 
                           JOIN customers c ON b.customer_id = c.id 
                           JOIN rooms r ON b.room_id = r.id 
                           JOIN room_types rt ON r.room_type_id = rt.id 
                           WHERE b.group_code = ?
                           ORDER BY r.room_number ASC");
    $stmt->execute([$groupCode]);
    $bookings = $stmt->fetchAll();
}

if (empty($bookings) && $bookingCode !== '') {
    $stmt = $pdo->prepare("SELECT b.*, c.fullname, c.phone, c.email, r.room_number, rt.name as room_type 
                           FROM bookings b 
                           JOIN customers c ON b.customer_id = c.id 
                           JOIN rooms r ON b.room_id = r.id 
                           JOIN room_types rt ON r.room_type_id = rt.id 
                           WHERE b.booking_code = ? OR b.group_code = ?");
    $stmt->execute([$bookingCode, $bookingCode]);
    $bookings = $stmt->fetchAll();
}

if (empty($bookings)) {
    echo '<div class="container py-5 text-center">
            <h3>Đơn đặt phòng không hợp lệ.</h3>
            <a href="index.php" class="btn btn-accent mt-3">Quay về Trang chủ</a>
          </div>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$first = $bookings[0];
$grandTotal = 0;
$totalDiscount = 0;
$codes = [];
foreach ($bookings as $b) {
    $grandTotal += (float) $b['total_amount'];
    $totalDiscount += (float) ($b['discount_amount'] ?? 0);
    $codes[] = $b['booking_code'];
}
$lookupCode = $first['group_code'] ?: $first['booking_code'];
$mailStatus = $_SESSION['booking_mail'] ?? null;
unset($_SESSION['booking_mail']);
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-7">
            <div class="card border-0 shadow-lg rounded-4 overflow-hidden text-center p-4 p-md-5">
                <div class="mb-4">
                    <div class="d-inline-flex align-items-center justify-content-center bg-success bg-opacity-10 text-success rounded-circle" style="width: 80px; height: 80px;">
                        <i class="fa-solid fa-circle-check display-4"></i>
                    </div>
                </div>

                <h2 class="fw-bold mb-2">Đặt Phòng Thành Công!</h2>
                <p class="text-muted mb-3">Cảm ơn bạn đã lựa chọn dịch vụ của Sài Gòn Star Hotel.</p>
                <div class="alert alert-light border rounded-4 text-start small mb-4">
                    <i class="fa-solid fa-envelope text-primary me-1"></i>
                    <?php echo $mailStatus ? htmlspecialchars(describeMailResults($mailStatus)) : 'Email xác nhận được gửi tới khách hàng và tài khoản khách sạn (nếu SMTP đã cấu hình).'; ?>
                    <div class="mt-1 text-muted">Hộp thư khách: <strong><?php echo htmlspecialchars($first['email']); ?></strong></div>
                </div>

                <?php if (!empty($first['group_code'])): ?>
                    <div class="bg-light p-3 rounded-4 mb-3 d-inline-block mx-auto border" style="min-width: 250px;">
                        <span class="text-uppercase tracking-wider text-muted small d-block mb-1">Mã nhóm đơn</span>
                        <strong class="fs-2 text-primary font-monospace"><?php echo htmlspecialchars($first['group_code']); ?></strong>
                    </div>
                <?php endif; ?>

                <div class="card border-0 bg-light rounded-4 text-start p-4 mb-4">
                    <h5 class="fw-bold border-bottom pb-2 mb-3"><i class="fa-solid fa-ticket text-primary me-2"></i>Chi Tiết Phiếu Xác Nhận</h5>
                    
                    <div class="row g-2 small mb-3">
                        <div class="col-6 text-muted">Khách hàng:</div>
                        <div class="col-6 text-end fw-bold text-dark"><?php echo htmlspecialchars($first['fullname']); ?></div>

                        <div class="col-6 text-muted">Số điện thoại:</div>
                        <div class="col-6 text-end fw-bold text-dark"><?php echo htmlspecialchars($first['phone']); ?></div>

                        <div class="col-6 text-muted">Email:</div>
                        <div class="col-6 text-end fw-bold text-dark"><?php echo htmlspecialchars($first['email']); ?></div>

                        <div class="col-6 text-muted">Ngày nhận phòng:</div>
                        <div class="col-6 text-end fw-bold text-dark"><?php echo date('d/m/Y', strtotime($first['check_in'])); ?></div>

                        <div class="col-6 text-muted">Ngày trả phòng:</div>
                        <div class="col-6 text-end fw-bold text-dark"><?php echo date('d/m/Y', strtotime($first['check_out'])); ?></div>

                        <div class="col-6 text-muted">Số đêm lưu trú:</div>
                        <div class="col-6 text-end fw-bold text-dark"><?php echo (int) $first['total_nights']; ?> đêm</div>
                    </div>

                    <div class="border-top pt-3">
                        <div class="fw-bold mb-2">Phòng đã đặt (<?php echo count($bookings); ?>):</div>
                        <?php foreach ($bookings as $b): ?>
                            <div class="d-flex justify-content-between small py-1">
                                <span>Phòng <?php echo htmlspecialchars($b['room_number']); ?> (<?php echo htmlspecialchars($b['room_type']); ?>) · <?php echo htmlspecialchars($b['booking_code']); ?></span>
                                <strong><?php echo formatVND($b['total_amount']); ?></strong>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="row g-2 small mt-3 pt-2 border-top">
                        <?php if (!empty($first['voucher_code'])): ?>
                            <div class="col-6 text-muted">Voucher áp dụng:</div>
                            <div class="col-6 text-end fw-bold text-primary"><?php echo htmlspecialchars($first['voucher_code']); ?></div>
                            <?php if ($totalDiscount > 0): ?>
                                <div class="col-6 text-muted">Tạm tính:</div>
                                <div class="col-6 text-end"><?php echo formatVND($grandTotal + $totalDiscount); ?></div>
                                <div class="col-6 text-muted">Tiền giảm:</div>
                                <div class="col-6 text-end fw-bold text-success">-<?php echo formatVND($totalDiscount); ?></div>
                            <?php endif; ?>
                        <?php endif; ?>
                        <div class="col-6 text-muted">Tổng tiền thanh toán:</div>
                        <div class="col-6 text-end fw-bold text-success fs-6"><?php echo formatVND($grandTotal); ?></div>

                        <div class="col-6 text-muted">Trạng thái đơn:</div>
                        <div class="col-6 text-end"><?php echo getBookingStatusBadge($first['status']); ?></div>
                    </div>
                </div>

                <div class="d-flex gap-3 justify-content-center flex-wrap">
                    <button onclick="window.print()" class="btn btn-outline-dark rounded-pill px-4">
                        <i class="fa-solid fa-print me-1"></i> In phiếu đặt phòng
                    </button>
                    <a href="lookup.php?search=<?php echo urlencode($lookupCode); ?>" class="btn btn-accent rounded-pill px-4">
                        <i class="fa-solid fa-magnifying-glass me-1"></i> Tra cứu đơn hàng
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
