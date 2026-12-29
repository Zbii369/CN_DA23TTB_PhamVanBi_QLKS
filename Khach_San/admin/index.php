<?php
require_once __DIR__ . '/../includes/admin_header.php';

$pdo = getDBConnection();

// Fetch summary metrics
$totalRevenue = $pdo->query("SELECT SUM(total_amount) FROM bookings WHERE status = 'checked_out'")->fetchColumn() ?: 0;
$totalBookings = $pdo->query("SELECT COUNT(*) FROM bookings")->fetchColumn() ?: 0;
$occupiedRooms = $pdo->query("SELECT COUNT(*) FROM rooms WHERE status = 'occupied'")->fetchColumn() ?: 0;
$pendingBookings = $pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'pending'")->fetchColumn() ?: 0;
$checkedInBookings = $pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'checked_in'")->fetchColumn() ?: 0;

// Fetch 5 most recent bookings
$stmtRecent = $pdo->query("SELECT b.*, c.fullname, c.phone, r.room_number, rt.name as room_type 
                           FROM bookings b 
                           JOIN customers c ON b.customer_id = c.id 
                           JOIN rooms r ON b.room_id = r.id 
                           JOIN room_types rt ON r.room_type_id = rt.id 
                           ORDER BY b.created_at DESC LIMIT 5");
$recentBookings = $stmtRecent->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-1"><i class="fa-solid fa-gauge text-primary me-2"></i>Dashboard Tổng Quan</h3>
        <p class="text-muted mb-0">Theo dõi đơn đặt phòng, khách hàng và doanh thu — danh mục phòng cập nhật qua website khách & cơ sở dữ liệu.</p>
    </div>
    <a href="bookings.php?status=pending" class="btn btn-accent rounded-pill">
        <i class="fa-solid fa-list-check me-1"></i> Xử lý đơn chờ xác nhận
    </a>
</div>

<div class="row g-2 mb-4">
    <div class="col-auto"><a href="rooms.php" class="btn btn-sm btn-outline-dark rounded-pill"><i class="fa-solid fa-door-open me-1"></i>Quản lý phòng</a></div>
    <div class="col-auto"><a href="bookings.php" class="btn btn-sm btn-outline-dark rounded-pill"><i class="fa-solid fa-calendar-check me-1"></i>Đặt phòng</a></div>
    <div class="col-auto"><a href="customers.php" class="btn btn-sm btn-outline-dark rounded-pill"><i class="fa-solid fa-users me-1"></i>Khách hàng</a></div>
    <div class="col-auto"><a href="revenue.php" class="btn btn-sm btn-outline-dark rounded-pill"><i class="fa-solid fa-chart-pie me-1"></i>Doanh thu</a></div>
    <?php if (($_SESSION['role'] ?? 'staff') === 'admin'): ?>
    <div class="col-auto"><a href="finance.php" class="btn btn-sm btn-outline-dark rounded-pill"><i class="fa-solid fa-wallet me-1"></i>Thu chi</a></div>
    <div class="col-auto"><a href="mail-settings.php" class="btn btn-sm btn-outline-dark rounded-pill"><i class="fa-solid fa-envelope me-1"></i>Email</a></div>
    <?php endif; ?>
</div>

<!-- Stat Cards -->
<div class="row g-4 mb-4">
    <div class="col-xl-3 col-sm-6">
        <a href="revenue.php" class="text-decoration-none d-block h-100">
        <div class="stat-card border-start border-4 border-success h-100">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small fw-bold">TỔNG DOANH THU</div>
                    <div class="fs-4 fw-extrabold text-success mt-1"><?php echo formatVND($totalRevenue); ?></div>
                </div>
                <div class="bg-success bg-opacity-10 text-success p-3 rounded-circle">
                    <i class="fa-solid fa-money-bill-wave fs-3"></i>
                </div>
            </div>
        </div>
        </a>
    </div>

    <div class="col-xl-3 col-sm-6">
        <a href="bookings.php" class="text-decoration-none d-block h-100">
        <div class="stat-card border-start border-4 border-primary h-100">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small fw-bold">TỔNG ĐƠN ĐẶT PHÒNG</div>
                    <div class="fs-3 fw-bold text-dark mt-1"><?php echo number_format($totalBookings); ?> đơn</div>
                </div>
                <div class="bg-primary bg-opacity-10 text-primary p-3 rounded-circle">
                    <i class="fa-solid fa-receipt fs-3"></i>
                </div>
            </div>
        </div>
        </a>
    </div>

    <div class="col-xl-3 col-sm-6">
        <a href="bookings.php?status=checked_in" class="text-decoration-none d-block h-100">
        <div class="stat-card border-start border-4 border-info h-100">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small fw-bold">KHÁCH ĐANG LƯU TRÚ</div>
                    <div class="fs-3 fw-bold text-dark mt-1"><?php echo number_format($checkedInBookings); ?> đơn</div>
                    <div class="small text-muted"><?php echo number_format($occupiedRooms); ?> phòng có khách</div>
                </div>
                <div class="bg-info bg-opacity-10 text-info p-3 rounded-circle">
                    <i class="fa-solid fa-key fs-3"></i>
                </div>
            </div>
        </div>
        </a>
    </div>

    <div class="col-xl-3 col-sm-6">
        <a href="bookings.php?status=pending" class="text-decoration-none d-block h-100">
        <div class="stat-card border-start border-4 border-warning h-100">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small fw-bold">ĐƠN CHỜ XÁC NHẬN</div>
                    <div class="fs-3 fw-bold text-warning mt-1"><?php echo number_format($pendingBookings); ?> đơn</div>
                </div>
                <div class="bg-warning bg-opacity-10 text-warning p-3 rounded-circle">
                    <i class="fa-solid fa-hourglass-half fs-3"></i>
                </div>
            </div>
        </div>
        </a>
    </div>
</div>

<!-- Recent Bookings Table -->
<div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0"><i class="fa-solid fa-clock-history me-2 text-primary"></i>Đơn Đặt Phòng Mới Nhất</h5>
        <a href="bookings.php" class="small text-decoration-none fw-bold">Xem tất cả &rarr;</a>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Mã Đơn</th>
                    <th>Khách Hàng</th>
                    <th>SĐT</th>
                    <th>Số Phòng</th>
                    <th>Thời Gian Lưu Trú</th>
                    <th>Tổng Tiền</th>
                    <th>Trạng Thái</th>
                    <th class="text-end">Thao Tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($recentBookings)): ?>
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">Chưa có đơn đặt phòng nào.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($recentBookings as $b): ?>
                        <tr>
                            <td><strong class="text-primary font-monospace"><?php echo htmlspecialchars($b['booking_code']); ?></strong></td>
                            <td><strong class="text-dark"><?php echo htmlspecialchars($b['fullname']); ?></strong></td>
                            <td><?php echo htmlspecialchars($b['phone']); ?></td>
                            <td><span class="badge bg-dark">Phòng <?php echo htmlspecialchars($b['room_number']); ?></span></td>
                            <td class="small">
                                <?php echo date('d/m/Y', strtotime($b['check_in'])); ?> &rarr; <?php echo date('d/m/Y', strtotime($b['check_out'])); ?>
                                (<strong><?php echo $b['total_nights']; ?> đêm</strong>)
                            </td>
                            <td class="fw-bold text-success"><?php echo formatVND($b['total_amount']); ?></td>
                            <td><?php echo getBookingStatusBadge($b['status']); ?></td>
                            <td class="text-end">
                                <a href="bookings.php" class="btn btn-sm btn-outline-primary rounded-pill">Xử lý</a>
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

