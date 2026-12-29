<?php
require_once __DIR__ . '/../includes/admin_header.php';

$pdo = getDBConnection();
ensureBookingVoucherColumnsExist($pdo);
$message = '';
$error = '';

// Handle Status Updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $bookingId = intval($_POST['booking_id']);
    $action = cleanInput($_POST['action']);

    // Fetch booking details
    $stmtB = $pdo->prepare("SELECT * FROM bookings WHERE id = ?");
    $stmtB->execute([$bookingId]);
    $booking = $stmtB->fetch();

    if ($booking) {
        if ($action === 'confirm') {
            $stmt = $pdo->prepare("UPDATE bookings SET status = 'confirmed' WHERE id = ?");
            $stmt->execute([$bookingId]);
            $message = "Đã xác nhận đơn đặt phòng #" . htmlspecialchars($booking['booking_code']);
        } elseif ($action === 'check_in') {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("UPDATE bookings SET status = 'checked_in' WHERE id = ?");
            $stmt->execute([$bookingId]);
            $stmtRoom = $pdo->prepare("UPDATE rooms SET status = 'occupied' WHERE id = ?");
            $stmtRoom->execute([$booking['room_id']]);
            $pdo->commit();
            $message = "Đã thực hiện Check-in cho đơn #" . htmlspecialchars($booking['booking_code']);
        } elseif ($action === 'check_out') {
            $paymentMethod = cleanInput($_POST['payment_method'] ?? 'Cash');
            $actualCheckOut = cleanInput($_POST['actual_check_out'] ?? date('Y-m-d'));
            $result = performBookingCheckout($pdo, $bookingId, $paymentMethod, 'Thanh toán hoàn tất khi check-out', $actualCheckOut);
            if ($result['ok']) {
                $message = "Đã thực hiện Check-out và ghi nhận thanh toán cho đơn #" . htmlspecialchars($booking['booking_code']);
            } else {
                $error = $result['message'];
            }
        } elseif ($action === 'cancel') {
            $stmt = $pdo->prepare("UPDATE bookings SET status = 'cancelled' WHERE id = ?");
            $stmt->execute([$bookingId]);
            $message = "Đã hủy đơn đặt phòng #" . htmlspecialchars($booking['booking_code']);
        }
    }
}

// Filter by Status
$statusFilter = isset($_GET['status']) ? cleanInput($_GET['status']) : '';
$sql = "SELECT b.*, c.fullname, c.phone, c.email, r.room_number, r.price_per_night, rt.name as room_type 
        FROM bookings b 
        JOIN customers c ON b.customer_id = c.id 
        JOIN rooms r ON b.room_id = r.id 
        JOIN room_types rt ON r.room_type_id = rt.id";

if (!empty($statusFilter)) {
    $sql .= " WHERE b.status = " . $pdo->quote($statusFilter);
}

$sql .= " ORDER BY b.created_at DESC";
$bookings = $pdo->query($sql)->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-1"><i class="fa-solid fa-list-check text-primary me-2"></i>Quản Lý Đơn Đặt Phòng</h3>
        <p class="text-muted mb-0">Xác nhận, tiếp nhận check-in, check-out và thu tiền khách hàng</p>
    </div>
</div>

<!-- Filter Tabs -->
<div class="card border-0 shadow-sm rounded-4 p-3 mb-4">
    <div class="d-flex flex-wrap gap-2">
        <a href="bookings.php" class="btn btn-sm rounded-pill <?php echo empty($statusFilter) ? 'btn-dark' : 'btn-outline-secondary'; ?>">Tất cả đơn</a>
        <a href="bookings.php?status=pending" class="btn btn-sm rounded-pill <?php echo $statusFilter == 'pending' ? 'btn-warning text-dark' : 'btn-outline-warning text-dark'; ?>">Chờ xác nhận</a>
        <a href="bookings.php?status=confirmed" class="btn btn-sm rounded-pill <?php echo $statusFilter == 'confirmed' ? 'btn-info text-dark' : 'btn-outline-info text-dark'; ?>">Đã xác nhận</a>
        <a href="bookings.php?status=checked_in" class="btn btn-sm rounded-pill <?php echo $statusFilter == 'checked_in' ? 'btn-primary' : 'btn-outline-primary'; ?>">Đang ở (Check-in)</a>
        <a href="bookings.php?status=checked_out" class="btn btn-sm rounded-pill <?php echo $statusFilter == 'checked_out' ? 'btn-success' : 'btn-outline-success'; ?>">Đã trả phòng</a>
        <a href="bookings.php?status=cancelled" class="btn btn-sm rounded-pill <?php echo $statusFilter == 'cancelled' ? 'btn-danger' : 'btn-outline-danger'; ?>">Đã hủy</a>
    </div>
</div>

<?php if ($message): ?>
    <div class="alert alert-success border-0 shadow-sm rounded-4 mb-4"><i class="fa-solid fa-circle-check me-2"></i><?php echo $message; ?></div>
<?php endif; ?>

<div class="card border-0 shadow-sm rounded-4 p-4">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Mã Đơn</th>
                    <th>Khách Hàng</th>
                    <th>SĐT</th>
                    <th>Số Phòng</th>
                    <th>Ngày Nhận / Trả</th>
                    <th>Số Đêm</th>
                    <th>Tổng Tiền</th>
                    <th>Trạng Thái</th>
                    <th class="text-end">Xử Lý Đơn</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($bookings)): ?>
                    <tr>
                        <td colspan="9" class="text-center text-muted py-4">Không tìm thấy đơn đặt phòng nào.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($bookings as $b): ?>
                        <tr>
                            <td>
                                <strong class="text-primary font-monospace"><?php echo htmlspecialchars($b['booking_code']); ?></strong>
                                <?php if (!empty($b['group_code'])): ?>
                                    <div class="text-muted small">Nhóm <?php echo htmlspecialchars($b['group_code']); ?></div>
                                <?php endif; ?>
                            </td>
                            <td><strong class="text-dark"><?php echo htmlspecialchars($b['fullname']); ?></strong></td>
                            <td><?php echo htmlspecialchars($b['phone']); ?></td>
                            <td><span class="badge bg-dark">Phòng <?php echo htmlspecialchars($b['room_number']); ?></span></td>
                            <td class="small">
                                <?php echo date('d/m/Y', strtotime($b['check_in'])); ?> &rarr; <?php echo date('d/m/Y', strtotime($b['check_out'])); ?>
                            </td>
                            <td><strong><?php echo $b['total_nights']; ?> đêm</strong></td>
                            <td>
                                <strong class="text-success"><?php echo formatVND($b['total_amount']); ?></strong>
                                <?php if (!empty($b['voucher_code'])): ?>
                                    <div class="small text-primary">Voucher <?php echo htmlspecialchars($b['voucher_code']); ?></div>
                                    <?php if ((float) ($b['discount_amount'] ?? 0) > 0): ?>
                                        <div class="small text-success">Giảm <?php echo formatVND($b['discount_amount']); ?></div>
                                    <?php else: ?>
                                        <div class="small text-muted">Ưu đãi quà tặng</div>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                            <td><?php echo getBookingStatusBadge($b['status']); ?></td>
                            <td class="text-end">
                                <?php if ($b['status'] === 'pending'): ?>
                                    <form action="bookings.php" method="POST" class="d-inline">
                                        <input type="hidden" name="action" value="confirm">
                                        <input type="hidden" name="booking_id" value="<?php echo $b['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-info rounded-pill">Xác nhận</button>
                                    </form>
                                <?php endif; ?>

                                <?php if ($b['status'] === 'confirmed'): ?>
                                    <form action="bookings.php" method="POST" class="d-inline">
                                        <input type="hidden" name="action" value="check_in">
                                        <input type="hidden" name="booking_id" value="<?php echo $b['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-primary rounded-pill">Check-in</button>
                                    </form>
                                <?php endif; ?>

                                <?php if ($b['status'] === 'checked_in'): ?>
                                    <button class="btn btn-sm btn-success rounded-pill" data-bs-toggle="modal" data-bs-target="#checkoutModal<?php echo $b['id']; ?>">
                                        Check-out & Thu tiền
                                    </button>

                                    <!-- Modal Checkout -->
                                    <div class="modal fade text-start" id="checkoutModal<?php echo $b['id']; ?>" tabindex="-1">
                                        <div class="modal-dialog">
                                            <div class="modal-content rounded-4 border-0">
                                                <div class="modal-header">
                                                    <h5 class="modal-title fw-bold">Check-out Đơn <?php echo htmlspecialchars($b['booking_code']); ?></h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <form action="bookings.php" method="POST">
                                                    <div class="modal-body">
                                                        <input type="hidden" name="action" value="check_out">
                                                        <input type="hidden" name="booking_id" value="<?php echo $b['id']; ?>">

                                                        <div class="mb-3">
                                                            <div class="text-muted small">Khách hàng:</div>
                                                            <div class="fw-bold"><?php echo htmlspecialchars($b['fullname']); ?> (<?php echo htmlspecialchars($b['phone']); ?>)</div>
                                                        </div>

                                                        <?php
                                                        $adminMaxCo = min($b['check_out'], date('Y-m-d'));
                                                        $adminCoPreview = calculateCheckoutBilling($b['check_in'], $b['check_out'], $adminMaxCo, $b['price_per_night'], $b['discount_amount'] ?? 0);
                                                        ?>
                                                        <div class="mb-3">
                                                            <label class="form-label fw-bold">Ngày trả phòng thực tế (trả trước hạn)</label>
                                                            <input type="date" class="form-control" name="actual_check_out"
                                                                value="<?php echo htmlspecialchars($adminMaxCo); ?>"
                                                                min="<?php echo htmlspecialchars($b['check_in']); ?>"
                                                                max="<?php echo htmlspecialchars($adminMaxCo); ?>" required>
                                                            <div class="form-text">Dự kiến: <?php echo date('d/m/Y', strtotime($b['check_out'])); ?> — hệ thống tính lại tiền nếu rời sớm.</div>
                                                        </div>

                                                        <div class="mb-3">
                                                            <div class="text-muted small">Tổng tiền (ước tính nếu trả hôm nay):</div>
                                                            <div class="fs-4 fw-extrabold text-success"><?php echo formatVND($adminCoPreview['ok'] ? $adminCoPreview['total_amount'] : $b['total_amount']); ?></div>
                                                        </div>

                                                        <div class="mb-3">
                                                            <label for="payment_method" class="form-label fw-bold">Phương Thức Thanh Toán</label>
                                                            <select class="form-select" name="payment_method" required>
                                                                <option value="Cash">Tiền mặt</option>
                                                                <option value="Bank Transfer">Chuyển khoản ngân hàng</option>
                                                                <option value="Credit Card">Thẻ tín dụng (POS)</option>
                                                                <option value="Momo">Ví điện tử MoMo</option>
                                                            </select>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary rounded-pill" data-bs-dismiss="modal">Đóng</button>
                                                        <button type="submit" class="btn btn-success rounded-pill">Xác Nhận Check-out & Thanh Toán</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <?php if ($b['status'] !== 'checked_out' && $b['status'] !== 'cancelled'): ?>
                                    <form action="bookings.php" method="POST" class="d-inline" onsubmit="return confirm('Bạn có chắc muốn hủy đơn này?');">
                                        <input type="hidden" name="action" value="cancel">
                                        <input type="hidden" name="booking_id" value="<?php echo $b['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill">Hủy</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

</main>
</div>
</body>
</html>

