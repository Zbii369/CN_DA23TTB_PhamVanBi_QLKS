<?php
require_once __DIR__ . '/functions.php';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hệ Thống Đặt Phòng Khách Sạn Trực Tuyến - Sài Gòn Star Hotel</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css?v=<?php echo filemtime(__DIR__ . '/../assets/css/style.css'); ?>">
</head>
<body>

    <!-- Header Navigation Bar -->
    <nav class="navbar navbar-expand-xl navbar-dark modern-navbar sticky-top shadow-sm py-2">
        <div class="container-fluid px-lg-4 px-xl-5">
            <a class="navbar-brand d-flex align-items-center gap-2 me-xl-4 text-nowrap" href="index.php">
                <i class="fa-solid fa-star text-warning fs-3"></i>
                <div class="d-flex flex-column lh-1">
                    <span class="fw-extrabold text-white fs-5" style="letter-spacing: -0.2px;">Sài Gòn Star</span>
                    <span class="text-white-50 text-uppercase mt-1" style="font-size: 0.62rem; letter-spacing: 3px; font-weight: 700;">HOTEL</span>
                </div>
            </a>
            <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#navbarContent" aria-controls="navbarContent" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarContent">
                <ul class="navbar-nav mx-auto mb-2 mb-xl-0 align-items-xl-center gap-xl-3">
                    <li class="nav-item">
                        <a class="nav-link nav-link-saigon text-nowrap px-3 <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>" href="index.php">
                            Trang chủ
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link nav-link-saigon text-nowrap px-3 <?php echo basename($_SERVER['PHP_SELF']) == 'search.php' ? 'active' : ''; ?>" href="search.php">
                            Phòng
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link nav-link-saigon text-nowrap px-3 <?php echo basename($_SERVER['PHP_SELF']) == 'promotions.php' ? 'active' : ''; ?>" href="promotions.php">
                            Ưu đãi
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link nav-link-saigon text-nowrap px-3 <?php echo basename($_SERVER['PHP_SELF']) == 'about.php' ? 'active' : ''; ?>" href="about.php">
                            Giới thiệu
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link nav-link-saigon text-nowrap px-3 <?php echo basename($_SERVER['PHP_SELF']) == 'lookup.php' ? 'active' : ''; ?>" href="lookup.php">
                            Tra cứu
                        </a>
                    </li>
                </ul>

                <div class="d-flex align-items-center gap-2 flex-nowrap mt-2 mt-xl-0">
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <a href="admin/index.php" class="btn btn-outline-warning btn-sm rounded-pill px-3 py-1-5 text-nowrap d-inline-flex align-items-center gap-1 fw-semibold">
                            <i class="fa-solid fa-user-gear me-1"></i> Quản Trị
                        </a>
                    <?php endif; ?>

                    <?php if (isset($_SESSION['customer_id'])): ?>
                        <div class="dropdown">
                            <a class="btn btn-outline-light btn-sm rounded-pill px-3 py-1-5 dropdown-toggle fw-bold d-flex align-items-center gap-2 text-nowrap" href="#" id="customerMenu" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="fa-solid fa-circle-user text-warning fs-5"></i>
                                <span><?php echo htmlspecialchars($_SESSION['customer_name']); ?></span>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 rounded-4 mt-2" aria-labelledby="customerMenu">
                                <li>
                                    <a class="dropdown-item py-2 fw-medium <?php echo basename($_SERVER['PHP_SELF']) == 'profile.php' ? 'active' : ''; ?>" href="profile.php">
                                        <i class="fa-solid fa-circle-user text-primary me-2"></i>Hồ sơ của tôi
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item py-2 fw-medium" href="lookup.php">
                                        <i class="fa-solid fa-receipt text-primary me-2"></i>Tra cứu & check-out đơn
                                    </a>
                                </li>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <a class="dropdown-item py-2 text-danger fw-bold" href="logout.php">
                                        <i class="fa-solid fa-right-from-bracket me-2"></i>Đăng xuất
                                    </a>
                                </li>
                            </ul>
                        </div>
                    <?php else: ?>
                        <a href="login.php" class="btn btn-outline-light btn-sm rounded-pill px-3 py-1-5 fw-medium text-nowrap d-inline-flex align-items-center gap-1">
                            <i class="fa-regular fa-user me-1"></i> Đăng nhập
                        </a>
                        <a href="register.php" class="btn btn-warning btn-sm rounded-pill px-3 py-1-5 fw-bold text-dark text-nowrap d-inline-flex align-items-center gap-1">
                            Đăng ký
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>
