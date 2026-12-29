<?php
require_once __DIR__ . '/../includes/admin_header.php';

$pdo = getDBConnection();
$isSqlite = ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite');

// Overall Metrics
$totalRevenue = $pdo->query("SELECT SUM(total_amount) FROM bookings WHERE status = 'checked_out'")->fetchColumn() ?: 0;
$completedCount = $pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'checked_out'")->fetchColumn() ?: 0;

if ($isSqlite) {
    $currentMonthRevenue = $pdo->query("SELECT SUM(total_amount) FROM bookings WHERE status = 'checked_out' AND strftime('%Y-%m', check_out) = strftime('%Y-%m', 'now')")->fetchColumn() ?: 0;
    $currentYearRevenue = $pdo->query("SELECT SUM(total_amount) FROM bookings WHERE status = 'checked_out' AND strftime('%Y', check_out) = strftime('%Y', 'now')")->fetchColumn() ?: 0;
} else {
    $currentMonthRevenue = $pdo->query("SELECT SUM(total_amount) FROM bookings WHERE status = 'checked_out' AND DATE_FORMAT(check_out, '%Y-%m') = DATE_FORMAT(NOW(), '%Y-%m')")->fetchColumn() ?: 0;
    $currentYearRevenue = $pdo->query("SELECT SUM(total_amount) FROM bookings WHERE status = 'checked_out' AND YEAR(check_out) = YEAR(NOW())")->fetchColumn() ?: 0;
}

// Selected Year Filter
$selectedYear = isset($_GET['year']) ? intval($_GET['year']) : date('Y');
if ($selectedYear < 2020 || $selectedYear > 2030) {
    $selectedYear = date('Y');
}

// Revenue data by Month for chart
$monthlyData = [];
$yearStr = (string)$selectedYear;

for ($m = 1; $m <= 12; $m++) {
    $monthStr = sprintf("%02d", $m);
    $ym = "$yearStr-$monthStr";
    
    if ($isSqlite) {
        $stmtM = $pdo->prepare("SELECT SUM(total_amount) FROM bookings WHERE status = 'checked_out' AND strftime('%Y-%m', check_out) = ?");
        $stmtM->execute([$ym]);
        $monthRev = $stmtM->fetchColumn() ?: 0;
    } else {
        $stmtM = $pdo->prepare("SELECT SUM(total_amount) FROM bookings WHERE status = 'checked_out' AND DATE_FORMAT(check_out, '%Y-%m') = ?");
        $stmtM->execute([$ym]);
        $monthRev = $stmtM->fetchColumn() ?: 0;
    }
    $monthlyData[] = floatval($monthRev);
}

// Status Breakdown Data for Doughnut Chart
$statusCounts = [
    'pending' => $pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'pending'")->fetchColumn() ?: 0,
    'confirmed' => $pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'confirmed'")->fetchColumn() ?: 0,
    'checked_in' => $pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'checked_in'")->fetchColumn() ?: 0,
    'checked_out' => $pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'checked_out'")->fetchColumn() ?: 0,
    'cancelled' => $pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'cancelled'")->fetchColumn() ?: 0,
];

// Fetch list of checked-out bookings for detailed revenue table
$stmtList = $pdo->query("SELECT b.*, c.fullname, c.phone, r.room_number, rt.name as room_type, p.payment_method 
                         FROM bookings b 
                         JOIN customers c ON b.customer_id = c.id 
                         JOIN rooms r ON b.room_id = r.id 
                         JOIN room_types rt ON r.room_type_id = rt.id 
                         LEFT JOIN payments p ON b.id = p.booking_id 
                         WHERE b.status = 'checked_out' 
                         ORDER BY b.check_out DESC, b.id DESC");
$revenueBookings = $stmtList->fetchAll();

$topRoomTypes = $pdo->query("SELECT rt.name AS room_type, rt.max_guests, COUNT(b.id) AS stay_count,
                                    COALESCE(SUM(b.total_nights), 0) AS occupied_nights,
                                    COALESCE(SUM(b.total_amount), 0) AS room_revenue
                             FROM room_types rt
                             LEFT JOIN rooms r ON r.room_type_id = rt.id
                             LEFT JOIN bookings b ON b.room_id = r.id AND b.status = 'checked_out'
                             WHERE rt.max_guests BETWEEN 1 AND 6
                             GROUP BY rt.id, rt.name, rt.max_guests
                             ORDER BY occupied_nights DESC, stay_count DESC, rt.max_guests ASC, rt.name ASC")->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h3 class="fw-bold mb-1"><i class="fa-solid fa-chart-pie text-primary me-2"></i>Thống Kê Doanh Thu & Báo Cáo</h3>
        <p class="text-muted mb-0">Biểu đồ trực quan và báo cáo tình hình doanh thu khách sạn theo thời gian</p>
    </div>
    <form method="GET" class="d-flex align-items-center gap-2">
        <label class="fw-bold small text-muted text-nowrap">Chọn Năm:</label>
        <select name="year" class="form-select form-select-sm rounded-pill px-3 shadow-sm" onchange="this.form.submit()">
            <?php for ($y = 2026; $y >= 2024; $y--): ?>
                <option value="<?php echo $y; ?>" <?php echo $selectedYear == $y ? 'selected' : ''; ?>>Năm <?php echo $y; ?></option>
            <?php endfor; ?>
        </select>
    </form>
</div>

<!-- Stat Summary Cards -->
<div class="row g-4 mb-4">
    <div class="col-xl-3 col-sm-6">
        <div class="stat-card border-start border-4 border-success">
            <div class="text-muted small fw-bold">TỔNG DOANH THU NĂM <?php echo date('Y'); ?></div>
            <div class="fs-4 fw-extrabold text-success mt-2"><?php echo formatVND($currentYearRevenue); ?></div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6">
        <div class="stat-card border-start border-4 border-primary">
            <div class="text-muted small fw-bold">DOANH THU THÁNG <?php echo date('m/Y'); ?></div>
            <div class="fs-4 fw-extrabold text-primary mt-2"><?php echo formatVND($currentMonthRevenue); ?></div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6">
        <div class="stat-card border-start border-4 border-info">
            <div class="text-muted small fw-bold">TỔNG CỘNG DOANH THU LŨY KẾ</div>
            <div class="fs-4 fw-extrabold text-info mt-2"><?php echo formatVND($totalRevenue); ?></div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6">
        <div class="stat-card border-start border-4 border-warning">
            <div class="text-muted small fw-bold">ĐƠN ĐÃ HOÀN TẤT THANH TOÁN</div>
            <div class="fs-3 fw-bold text-dark mt-2"><?php echo number_format($completedCount); ?> đơn</div>
        </div>
    </div>
</div>

<!-- Charts Row -->
<div class="row g-4 mb-4">
    <!-- Monthly Revenue Bar Chart -->
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm rounded-4 p-4 h-100">
            <h5 class="fw-bold mb-3"><i class="fa-solid fa-chart-column me-2 text-primary"></i>Biểu Đồ Doanh Thu Theo Tháng (Năm <?php echo $selectedYear; ?>)</h5>
            <div class="chart-container" style="position: relative; height: 320px;">
                <canvas id="monthlyRevenueChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Booking Status Breakdown Doughnut Chart -->
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm rounded-4 p-4 h-100">
            <h5 class="fw-bold mb-3"><i class="fa-solid fa-chart-doughnut me-2 text-primary"></i>Tỷ Lệ Trạng Thái Đơn</h5>
            <div class="chart-container" style="position: relative; height: 320px;">
                <canvas id="statusChart"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Most Occupied Room Types -->
<div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
        <div>
            <h5 class="fw-bold mb-1"><i class="fa-solid fa-bed me-2 text-primary"></i>Loại phòng được lưu trú nhiều nhất</h5>
            <p class="small text-muted mb-0">Thống kê các loại phòng sức chứa từ 1 đến 6 khách, xếp theo tổng số đêm đã lưu trú.</p>
        </div>
        <span class="badge bg-primary rounded-pill">Sức chứa 1–6 khách</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Hạng</th>
                    <th>Loại phòng</th>
                    <th>Sức chứa</th>
                    <th>Lượt lưu trú</th>
                    <th>Tổng số đêm</th>
                    <th>Doanh thu</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($topRoomTypes)): ?>
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">Chưa có loại phòng sức chứa từ 1 đến 6 khách.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($topRoomTypes as $index => $roomType): ?>
                        <tr>
                            <td><span class="badge <?php echo $index === 0 ? 'bg-warning text-dark' : 'bg-light text-dark'; ?>">#<?php echo $index + 1; ?></span></td>
                            <td><strong><?php echo htmlspecialchars($roomType['room_type']); ?></strong></td>
                            <td><?php echo number_format((int) $roomType['max_guests']); ?> khách</td>
                            <td><?php echo number_format((int) $roomType['stay_count']); ?> lượt</td>
                            <td><strong><?php echo number_format((int) $roomType['occupied_nights']); ?> đêm</strong></td>
                            <td class="text-success fw-bold"><?php echo formatVND($roomType['room_revenue']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Detailed Revenue Table -->
<div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0"><i class="fa-solid fa-receipt me-2 text-success"></i>Chi Tiết Các Đơn Đã Hoàn Tất Thu Tiền (Check-out)</h5>
        <span class="badge bg-success fs-6 px-3 py-2 rounded-pill"><?php echo count($revenueBookings); ?> đơn hoàn tất</span>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Mã Đơn</th>
                    <th>Khách Hàng</th>
                    <th>SĐT</th>
                    <th>Phòng</th>
                    <th>Ngày Nhận / Trả</th>
                    <th>Số Đêm</th>
                    <th>Doanh Thu Thu Được</th>
                    <th>Hình Thức Thanh Toán</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($revenueBookings)): ?>
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">Chưa có đơn nào hoàn tất trả phòng.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($revenueBookings as $b): ?>
                        <tr>
                            <td><strong class="text-primary font-monospace"><?php echo htmlspecialchars($b['booking_code']); ?></strong></td>
                            <td><strong class="text-dark"><?php echo htmlspecialchars($b['fullname']); ?></strong></td>
                            <td><?php echo htmlspecialchars($b['phone']); ?></td>
                            <td>
                                <span class="badge bg-dark">Phòng <?php echo htmlspecialchars($b['room_number']); ?></span>
                                <span class="small text-muted ms-1">(<?php echo htmlspecialchars($b['room_type']); ?>)</span>
                            </td>
                            <td class="small">
                                <?php echo date('d/m/Y', strtotime($b['check_in'])); ?> &rarr; <?php echo date('d/m/Y', strtotime($b['check_out'])); ?>
                            </td>
                            <td><strong><?php echo $b['total_nights']; ?> đêm</strong></td>
                            <td><strong class="text-success fs-6"><?php echo formatVND($b['total_amount']); ?></strong></td>
                            <td>
                                <span class="badge bg-light text-dark border">
                                    <i class="fa-solid fa-money-bill-transfer me-1 text-primary"></i>
                                    <?php echo htmlspecialchars($b['payment_method'] ?: 'Tiền mặt'); ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // 1. Monthly Revenue Chart
    const ctxBar = document.getElementById('monthlyRevenueChart').getContext('2d');
    new Chart(ctxBar, {
        type: 'bar',
        data: {
            labels: ['Thg 1', 'Thg 2', 'Thg 3', 'Thg 4', 'Thg 5', 'Thg 6', 'Thg 7', 'Thg 8', 'Thg 9', 'Thg 10', 'Thg 11', 'Thg 12'],
            datasets: [{
                label: 'Doanh thu (VNĐ)',
                data: <?php echo json_encode($monthlyData); ?>,
                backgroundColor: 'rgba(37, 99, 235, 0.85)',
                borderColor: '#2563eb',
                borderWidth: 1,
                borderRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return new Intl.NumberFormat('vi-VN', { notation: "compact", compactDisplay: "short" }).format(value) + 'đ';
                        }
                    }
                }
            }
        }
    });

    // 2. Status Doughnut Chart
    const ctxDoughnut = document.getElementById('statusChart').getContext('2d');
    new Chart(ctxDoughnut, {
        type: 'doughnut',
        data: {
            labels: ['Chờ xác nhận', 'Đã xác nhận', 'Đang ở (Check-in)', 'Đã trả phòng', 'Đã hủy'],
            datasets: [{
                data: [
                    <?php echo $statusCounts['pending']; ?>,
                    <?php echo $statusCounts['confirmed']; ?>,
                    <?php echo $statusCounts['checked_in']; ?>,
                    <?php echo $statusCounts['checked_out']; ?>,
                    <?php echo $statusCounts['cancelled']; ?>
                ],
                backgroundColor: ['#ffc107', '#0dcaf0', '#0d6efd', '#198754', '#dc3545']
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom' }
            }
        }
    });
});
</script>

</main>
</div>
</body>
</html>
