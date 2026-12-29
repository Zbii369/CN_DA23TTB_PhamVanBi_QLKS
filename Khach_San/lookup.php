<?php
require_once __DIR__ . '/includes/functions.php';

$pdo = getDBConnection();
ensureBookingVoucherColumnsExist($pdo);
$searchQuery = isset($_GET['search']) ? cleanInput($_GET['search']) : (isset($_POST['search']) ? cleanInput($_POST['search']) : '');
$bookings = [];
$checkoutMessage = '';
$checkoutError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = cleanInput($_POST['action']);
    if ($action === 'customer_check_out' || $action === 'customer_check_in') {
        $bookingId = intval($_POST['booking_id'] ?? 0);
        $verifyPhone = cleanInput($_POST['verify_phone'] ?? '');
        $searchQuery = cleanInput($_POST['search'] ?? $searchQuery);

        $stmtB = $pdo->prepare("SELECT b.*, c.phone, c.fullname, c.id as customer_id, r.room_number, r.price_per_night, rt.name as room_type
                               FROM bookings b
                               JOIN customers c ON b.customer_id = c.id
                               JOIN rooms r ON b.room_id = r.id
                               JOIN room_types rt ON r.room_type_id = rt.id
                               WHERE b.id = ?");
        $stmtB->execute([$bookingId]);
        $bookingRow = $stmtB->fetch();

        if (!$bookingRow) {
            $checkoutError = 'Không tìm thấy đơn đặt phòng.';
        } elseif (!customerCanActOnBooking($bookingRow, $verifyPhone)) {
            $checkoutError = 'Xác minh không thành công. Vui lòng nhập đúng số điện thoại đã đăng ký trên đơn.';
        } elseif ($action === 'customer_check_in') {
            $result = performBookingCheckIn($pdo, $bookingId);
            if ($result['ok']) {
                $checkoutMessage = $result['message'] . ' Mã đơn: ' . htmlspecialchars($result['booking_code'] ?? '');
            } else {
                $checkoutError = $result['message'];
            }
        } else {
            $paymentMethod = cleanInput($_POST['payment_method'] ?? 'Cash');
            $actualCheckOut = cleanInput($_POST['actual_check_out'] ?? date('Y-m-d'));
            $result = performBookingCheckout(
                $pdo,
                $bookingId,
                $paymentMethod,
                'Khách tự check-out trực tuyến qua tra cứu đơn',
                $actualCheckOut
            );
            if ($result['ok']) {
                $checkoutMessage = $result['message'] . ' Mã đơn: ' . htmlspecialchars($result['booking_code'] ?? '');
            } else {
                $checkoutError = $result['message'];
            }
        }
    }
}

if (!empty($searchQuery)) {
    $stmt = $pdo->prepare("SELECT b.*, c.fullname, c.phone, c.email, c.id as customer_id, r.room_number, r.price_per_night, rt.name as room_type
                           FROM bookings b
                           JOIN customers c ON b.customer_id = c.id
                           JOIN rooms r ON b.room_id = r.id
                           JOIN room_types rt ON r.room_type_id = rt.id
                           WHERE b.booking_code = ? OR c.phone = ? OR b.group_code = ?
                           ORDER BY b.created_at DESC");
    $stmt->execute([$searchQuery, $searchQuery, $searchQuery]);
    $bookings = $stmt->fetchAll();
}

$loggedInCustomer = isset($_SESSION['customer_id']);

require_once __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <h2 class="fw-bold mb-2 text-center"><i class="fa-solid fa-magnifying-glass-location text-primary me-2"></i>Tra Cứu & Check-out Trực Tuyến</h2>
            <p class="text-muted text-center mb-4 small">Tra cứu đơn bằng mã hoặc số điện thoại. Đơn đang lưu trú có thể tự check-out và chọn phương thức thanh toán.</p>

            <?php if ($checkoutMessage): ?>
                <div class="alert alert-success border-0 shadow-sm rounded-4 mb-4">
                    <i class="fa-solid fa-circle-check me-2"></i><?php echo $checkoutMessage; ?>
                </div>
            <?php endif; ?>
            <?php if ($checkoutError): ?>
                <div class="alert alert-danger border-0 shadow-sm rounded-4 mb-4">
                    <i class="fa-solid fa-circle-exclamation me-2"></i><?php echo htmlspecialchars($checkoutError); ?>
                </div>
            <?php endif; ?>

            <div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
                <form action="lookup.php" method="GET" class="row g-3">
                    <div class="col-md-9">
                        <label for="search" class="form-label fw-bold">Mã Đặt Phòng hoặc Số Điện Thoại</label>
                        <input type="text" class="form-control form-control-lg" id="search" name="search" value="<?php echo htmlspecialchars($searchQuery); ?>" placeholder="Ví dụ: BK-1001 hoặc 0912345678" required>
                    </div>
                    <div class="col-md-3 d-flex align-items-end">
                        <button type="submit" class="btn btn-accent btn-lg w-100 fw-bold">
                            <i class="fa-solid fa-search me-1"></i> Tra Cứu
                        </button>
                    </div>
                </form>
            </div>

            <?php if (!empty($searchQuery)): ?>
                <?php if (empty($bookings)): ?>
                    <div class="alert alert-warning border-0 shadow-sm rounded-4 text-center py-4">
                        <i class="fa-solid fa-circle-exclamation fs-3 mb-2 text-warning d-block"></i>
                        Không tìm thấy thông tin đơn đặt phòng khớp với mã hoặc số điện thoại "<strong><?php echo htmlspecialchars($searchQuery); ?></strong>".
                    </div>
                <?php else: ?>
                    <h5 class="fw-bold mb-3">Kết Quả Tra Cứu (<?php echo count($bookings); ?> đơn)</h5>
                    <div class="d-flex flex-column gap-3">
                        <?php foreach ($bookings as $b): ?>
                            <div class="card border-0 shadow-sm rounded-4 p-4">
                                <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2">
                                    <div>
                                        <span class="text-muted small">Mã đơn:</span>
                                        <strong class="fs-5 text-primary ms-1"><?php echo htmlspecialchars($b['booking_code']); ?></strong>
                                    </div>
                                    <div>
                                        <?php echo getBookingStatusBadge($b['status']); ?>
                                    </div>
                                </div>

                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <div class="text-muted small">Khách hàng:</div>
                                        <div class="fw-bold text-dark"><?php echo htmlspecialchars($b['fullname']); ?> (<?php echo htmlspecialchars($b['phone']); ?>)</div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="text-muted small">Phòng:</div>
                                        <div class="fw-bold text-dark">Phòng <?php echo htmlspecialchars($b['room_number']); ?> - <?php echo htmlspecialchars($b['room_type']); ?></div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="text-muted small">Thời gian lưu trú:</div>
                                        <div><?php echo date('d/m/Y', strtotime($b['check_in'])); ?> &rarr; <?php echo date('d/m/Y', strtotime($b['check_out'])); ?> (<strong><?php echo $b['total_nights']; ?> đêm</strong>)</div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="text-muted small">Tổng tiền thanh toán:</div>
                                        <div class="price-tag text-success fs-5"><?php echo formatVND($b['total_amount']); ?></div>
                                        <?php if (!empty($b['voucher_code'])): ?>
                                            <div class="small text-primary">Voucher <?php echo htmlspecialchars($b['voucher_code']); ?>
                                                <?php if ((float) ($b['discount_amount'] ?? 0) > 0): ?>
                                                    · giảm <?php echo formatVND($b['discount_amount']); ?>
                                                <?php else: ?>
                                                    · ưu đãi quà tặng
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <?php
                                $todayYmd = date('Y-m-d');
                                $canGuestCheckIn = ($b['status'] === 'confirmed' && $todayYmd >= $b['check_in']);
                                $checkoutPreview = null;
                                if ($b['status'] === 'checked_in') {
                                    $checkoutPreview = calculateCheckoutBilling($b['check_in'], $b['check_out'], $todayYmd, $b['price_per_night'], $b['discount_amount'] ?? 0);
                                }
                                $maxCheckoutDate = min($b['check_out'], $todayYmd);
                                ?>

                                <?php if ($canGuestCheckIn): ?>
                                    <div class="mt-4 pt-3 border-top">
                                        <div class="alert alert-info border-0 small mb-3">
                                            <i class="fa-solid fa-circle-info me-1"></i>
                                            Đơn đã xác nhận. Vui lòng <strong>check-in</strong> khi nhận phòng, sau đó có thể <strong>trả phòng trước hạn</strong> nếu rời sớm hơn ngày <?php echo date('d/m/Y', strtotime($b['check_out'])); ?>.
                                        </div>
                                        <button type="button" class="btn btn-primary rounded-pill fw-bold" data-bs-toggle="modal" data-bs-target="#guestCheckinModal<?php echo (int) $b['id']; ?>">
                                            <i class="fa-solid fa-key me-1"></i> Check-in nhận phòng
                                        </button>
                                        <div class="modal fade" id="guestCheckinModal<?php echo (int) $b['id']; ?>" tabindex="-1" aria-hidden="true">
                                            <div class="modal-dialog modal-dialog-centered">
                                                <div class="modal-content rounded-4 border-0">
                                                    <div class="modal-header border-0 pb-0">
                                                        <h5 class="modal-title fw-bold">Check-in đơn <?php echo htmlspecialchars($b['booking_code']); ?></h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
                                                    </div>
                                                    <form action="lookup.php" method="POST">
                                                        <div class="modal-body">
                                                            <input type="hidden" name="action" value="customer_check_in">
                                                            <input type="hidden" name="booking_id" value="<?php echo (int) $b['id']; ?>">
                                                            <input type="hidden" name="search" value="<?php echo htmlspecialchars($searchQuery); ?>">
                                                            <?php if (!$loggedInCustomer || (int) $_SESSION['customer_id'] !== (int) $b['customer_id']): ?>
                                                                <div class="mb-3">
                                                                    <label class="form-label fw-bold">Xác minh số điện thoại <span class="text-danger">*</span></label>
                                                                    <input type="tel" class="form-control" name="verify_phone" required autocomplete="tel">
                                                                </div>
                                                            <?php else: ?>
                                                                <input type="hidden" name="verify_phone" value="<?php echo htmlspecialchars($b['phone']); ?>">
                                                            <?php endif; ?>
                                                            <p class="small text-muted mb-0">Xác nhận quý khách đã nhận phòng và bắt đầu lưu trú.</p>
                                                        </div>
                                                        <div class="modal-footer border-0 pt-0">
                                                            <button type="button" class="btn btn-secondary rounded-pill" data-bs-dismiss="modal">Hủy</button>
                                                            <button type="submit" class="btn btn-primary rounded-pill fw-bold">Xác nhận check-in</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php elseif ($b['status'] === 'confirmed' && $todayYmd < $b['check_in']): ?>
                                    <div class="mt-3 small text-muted">
                                        <i class="fa-regular fa-calendar me-1"></i>
                                        Chưa đến ngày nhận phòng (<?php echo date('d/m/Y', strtotime($b['check_in'])); ?>). Check-in và trả phòng sẽ khả dụng đúng ngày.
                                    </div>
                                <?php endif; ?>

                                <?php if ($b['status'] === 'checked_in'): ?>
                                    <div class="mt-4 pt-3 border-top">
                                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                                            <div class="small text-muted">
                                                <i class="fa-solid fa-door-open text-success me-1"></i>
                                                Đang lưu trú — có thể <strong>trả phòng trước hạn</strong> (chọn ngày rời thực tế, hệ thống tính lại số đêm và tiền).
                                            </div>
                                            <button type="button" class="btn btn-success rounded-pill fw-bold" data-bs-toggle="modal" data-bs-target="#guestCheckoutModal<?php echo (int) $b['id']; ?>">
                                                <i class="fa-solid fa-flag-checkered me-1"></i> Check-out & Thanh toán
                                            </button>
                                        </div>

                                        <div class="modal fade" id="guestCheckoutModal<?php echo (int) $b['id']; ?>" tabindex="-1" aria-hidden="true">
                                            <div class="modal-dialog modal-dialog-centered">
                                                <div class="modal-content rounded-4 border-0">
                                                    <div class="modal-header border-0 pb-0">
                                                        <h5 class="modal-title fw-bold">Check-out đơn <?php echo htmlspecialchars($b['booking_code']); ?></h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
                                                    </div>
                                                    <form action="lookup.php" method="POST">
                                                        <div class="modal-body">
                                                            <input type="hidden" name="action" value="customer_check_out">
                                                            <input type="hidden" name="booking_id" value="<?php echo (int) $b['id']; ?>">
                                                            <input type="hidden" name="search" value="<?php echo htmlspecialchars($searchQuery); ?>">

                                                            <p class="small text-muted">Chọn ngày trả phòng thực tế (không muộn hơn ngày đã đặt). Nếu rời sớm, tiền được tính theo số đêm thực tế.</p>

                                                            <div class="mb-3">
                                                                <label class="form-label fw-bold">Ngày trả phòng thực tế <span class="text-danger">*</span></label>
                                                                <input type="date" class="form-control" name="actual_check_out"
                                                                    value="<?php echo htmlspecialchars($maxCheckoutDate); ?>"
                                                                    min="<?php echo htmlspecialchars($b['check_in']); ?>"
                                                                    max="<?php echo htmlspecialchars($maxCheckoutDate); ?>" required>
                                                                <div class="form-text">Dự kiến ban đầu: <?php echo date('d/m/Y', strtotime($b['check_out'])); ?> · Giá/đêm: <?php echo formatVND($b['price_per_night']); ?></div>
                                                            </div>

                                                            <?php if ($checkoutPreview && $checkoutPreview['ok'] && !empty($checkoutPreview['is_early'])): ?>
                                                                <div class="alert alert-warning border-0 small">
                                                                    Trả trước hạn hôm nay: <strong><?php echo $checkoutPreview['total_nights']; ?> đêm</strong>,
                                                                    tạm tính <strong class="text-success"><?php echo formatVND($checkoutPreview['total_amount']); ?></strong>
                                                                    (thay vì <?php echo formatVND($b['total_amount']); ?>).
                                                                </div>
                                                            <?php elseif ($checkoutPreview && $checkoutPreview['ok']): ?>
                                                                <div class="alert alert-light border small">
                                                                    Thanh toán theo lịch: <strong><?php echo formatVND($checkoutPreview['total_amount']); ?></strong>
                                                                    (<?php echo $checkoutPreview['total_nights']; ?> đêm).
                                                                </div>
                                                            <?php endif; ?>

                                                            <?php if (!$loggedInCustomer || (int) $_SESSION['customer_id'] !== (int) $b['customer_id']): ?>
                                                                <div class="mb-3">
                                                                    <label class="form-label fw-bold">Xác minh số điện thoại trên đơn <span class="text-danger">*</span></label>
                                                                    <input type="tel" class="form-control" name="verify_phone" placeholder="Nhập số điện thoại đã đặt phòng" required autocomplete="tel">
                                                                </div>
                                                            <?php else: ?>
                                                                <input type="hidden" name="verify_phone" value="<?php echo htmlspecialchars($b['phone']); ?>">
                                                                <div class="alert alert-light border small mb-3">
                                                                    <i class="fa-solid fa-user-check text-primary me-1"></i> Đã xác minh qua tài khoản đăng nhập.
                                                                </div>
                                                            <?php endif; ?>

                                                            <div class="mb-3">
                                                                <label class="form-label fw-bold">Phương thức thanh toán</label>
                                                                <select class="form-select" name="payment_method" required>
                                                                    <option value="Cash">Tiền mặt tại quầy</option>
                                                                    <option value="Bank Transfer">Chuyển khoản ngân hàng</option>
                                                                    <option value="Credit Card">Thẻ tín dụng / POS</option>
                                                                    <option value="Momo">Ví MoMo</option>
                                                                </select>
                                                            </div>

                                                            <div class="bg-light rounded-3 p-3">
                                                                <div class="text-muted small">Tổng thanh toán (ước tính nếu trả hôm nay)</div>
                                                                <div class="fs-4 fw-bold text-success"><?php echo formatVND($checkoutPreview && $checkoutPreview['ok'] ? $checkoutPreview['total_amount'] : $b['total_amount']); ?></div>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer border-0 pt-0">
                                                            <button type="button" class="btn btn-secondary rounded-pill" data-bs-dismiss="modal">Hủy</button>
                                                            <button type="submit" class="btn btn-success rounded-pill fw-bold" onclick="return confirm('Xác nhận check-out và thanh toán cho đơn này?');">
                                                                Xác nhận check-out
                                                            </button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php elseif ($b['status'] === 'checked_out'): ?>
                                    <div class="mt-3 small text-success">
                                        <i class="fa-solid fa-circle-check me-1"></i> Đơn đã check-out. Cảm ơn quý khách!
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
