<?php
require_once __DIR__ . '/functions.php';

// Check Admin/Staff authentication
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$currentUser = $_SESSION['fullname'] ?? 'Quản trị viên';
$currentRole = $_SESSION['role'] ?? 'staff';

$activePage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hệ Thống Quản Trị Khách Sạn - Sài Gòn Star Hotel</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../assets/css/style.css?v=<?php echo filemtime(__DIR__ . '/../assets/css/style.css'); ?>">
    <!-- Chart.js CDN -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</head>
<body class="bg-light">

    <!-- Admin Navbar (Đồng bộ Twilight Navy & Gold với Trang Chủ) -->
    <nav class="navbar navbar-expand-lg navbar-dark modern-navbar sticky-top py-2 shadow-sm">
        <div class="container-fluid px-4">
            <a class="navbar-brand d-flex align-items-center gap-2 text-nowrap" href="index.php">
                <i class="fa-solid fa-star text-warning fs-4"></i>
                <div class="d-flex flex-column lh-1">
                    <span class="fw-extrabold text-white fs-5" style="letter-spacing: -0.2px;">Sài Gòn Star</span>
                    <span class="text-warning text-uppercase mt-1" style="font-size: 0.6rem; letter-spacing: 2.5px; font-weight: 700;">PORTAL QUẢN TRỊ</span>
                </div>
            </a>
            
            <div class="d-flex align-items-center gap-3 ms-auto">
                <span class="text-light small d-none d-md-inline">
                    <i class="fa-solid fa-circle-user text-warning me-1"></i> Xin chào, <strong><?php echo htmlspecialchars($currentUser); ?></strong> <span class="badge bg-warning text-dark ms-1"><?php echo strtoupper($currentRole); ?></span>
                </span>
                <a href="../index.php" class="btn btn-outline-warning btn-sm rounded-pill fw-semibold" target="_blank">
                    <i class="fa-solid fa-globe me-1"></i> Xem Website Khách
                </a>
                <a href="logout.php" class="btn btn-danger btn-sm rounded-pill">
                    <i class="fa-solid fa-right-from-bracket me-1"></i> Đăng xuất
                </a>
            </div>
        </div>
    </nav>

    <!-- Admin Sidebar & Main Content Wrapper -->
    <div class="admin-wrapper">
        <aside class="admin-sidebar shadow-sm">
            <div class="nav flex-column nav-pills">
                <a class="nav-link <?php echo $activePage == 'index.php' ? 'active' : ''; ?>" href="index.php">
                    <i class="fa-solid fa-chart-line"></i> Dashboard Tổng Quan
                </a>
                <a class="nav-link <?php echo $activePage == 'rooms.php' ? 'active' : ''; ?>" href="rooms.php">
                    <i class="fa-solid fa-door-open"></i> Quản Lý Phòng
                </a>
                <a class="nav-link <?php echo $activePage == 'bookings.php' ? 'active' : ''; ?>" href="bookings.php">
                    <i class="fa-solid fa-calendar-check"></i> Quản Lý Đặt Phòng
                </a>
                <a class="nav-link <?php echo $activePage == 'customers.php' ? 'active' : ''; ?>" href="customers.php">
                    <i class="fa-solid fa-users"></i> Quản Lý Khách Hàng
                </a>
                <a class="nav-link <?php echo $activePage == 'revenue.php' ? 'active' : ''; ?>" href="revenue.php">
                    <i class="fa-solid fa-chart-pie"></i> Thống Kê Doanh Thu
                </a>
                <?php if ($currentRole === 'admin'): ?>
                <!--
                <a class="nav-link <?php echo $activePage == 'finance.php' ? 'active' : ''; ?>" href="finance.php">
                    <i class="fa-solid fa-wallet text-warning"></i> Quản Lý Thu Chi
                </a>
                -->

                <a class="nav-link <?php echo $activePage == 'mail-settings.php' ? 'active' : ''; ?>" href="mail-settings.php">
                    <i class="fa-solid fa-envelope"></i> Cấu Hình Email
                </a>
                <?php endif; ?>
            </div>
        </aside>

        <main class="admin-content">

<?php require_once __DIR__ . '/ai_chat_widget.php'; ?>
