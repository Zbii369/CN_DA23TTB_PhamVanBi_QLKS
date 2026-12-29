<?php
require_once __DIR__ . '/includes/header.php';

$pdo = getDBConnection();

$today = date('Y-m-d');
$tomorrow = date('Y-m-d', strtotime('+1 day'));
$priceRange = $_GET['price_range'] ?? 'all';
$guests = isset($_GET['guests']) ? intval($_GET['guests']) : 0;

// Fetch room types ordered by capacity & base price
$sqlTypes = "SELECT * FROM room_types WHERE 1=1";
if ($priceRange === 'under_500') {
    $sqlTypes .= " AND base_price < 500000";
} elseif ($priceRange === '500_1000') {
    $sqlTypes .= " AND base_price >= 500000 AND base_price <= 1000000";
} elseif ($priceRange === '1000_2000') {
    $sqlTypes .= " AND base_price > 1000000 AND base_price <= 2000000";
} elseif ($priceRange === 'over_2000') {
    $sqlTypes .= " AND base_price > 2000000";
}

if ($guests > 0) {
    $sqlTypes .= " AND max_guests >= " . $guests;
}

$sqlTypes .= " ORDER BY max_guests ASC, base_price ASC";
$stmtTypes = $pdo->query($sqlTypes);
$roomTypes = $stmtTypes->fetchAll();
?>

<!-- 1. HERO BANNER THEO MOCKUP SÀI GÒN STAR -->
<div class="container hero-saigon-container mb-4">
    <div class="hero-saigon-card">
        <div class="row align-items-center g-4 position-relative" style="z-index: 2;">
            
            <!-- Left Hero Content -->
            <div class="col-lg-7">
                <h1 class="hero-title mb-3">
                    Đặt phòng khách sạn<br>
                    Dễ dàng hơn bao giờ hết
                </h1>
                <p class="hero-subtitle mb-4">
                    Trải nghiệm dịch vụ đẳng cấp và tận hưởng kỳ nghỉ trọn vẹn
                </p>
                <div>
                    <a href="#phong" class="btn btn-hero-gold">
                        <span>Đặt ngay</span>
                        <i class="fa-solid fa-arrow-right"></i>
                    </a>
                </div>
            </div>

            <!-- Right 3 Glassmorphism Badges -->
            <div class="col-lg-5">
                <div class="hero-feature-pills d-flex flex-column gap-3 align-items-lg-end">
                    <div class="hero-feature-pill">
                        <span class="pill-icon">
                            <i class="fa-solid fa-bed"></i>
                        </span>
                        <span class="pill-text">Phòng hiện đại</span>
                    </div>

                    <div class="hero-feature-pill">
                        <span class="pill-icon">
                            <i class="fa-solid fa-award"></i>
                        </span>
                        <span class="pill-text">Giá tốt nhất</span>
                    </div>

                    <div class="hero-feature-pill">
                        <span class="pill-icon">
                            <i class="fa-solid fa-life-ring"></i>
                        </span>
                        <span class="pill-text">Hỗ trợ 24/7</span>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <!-- 2. THANH TÌM KIẾM NGANG (THEO MOCKUP RESORT MỚI) -->
    <div class="horizontal-search-wrap">
        <div class="horizontal-search-card">
            <form action="search.php" method="GET" class="row g-3 align-items-end">
                
                <!-- 1. Khách Sạn / Hạng Phòng -->
                <div class="col-lg-3 col-md-6">
                    <label class="horiz-search-label">LOẠI PHÒNG</label>
                    <select class="form-select horiz-search-control" name="room_type_id">
                        <option value="0">Tất cả loại phòng</option>
                        <?php foreach ($roomTypes as $rt): ?>
                            <option value="<?php echo $rt['id']; ?>">
                                <?php echo htmlspecialchars($rt['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- 2. Nhận Phòng -->
                <div class="col-lg-3 col-md-6">
                    <label class="horiz-search-label">NHẬN PHÒNG</label>
                    <input type="date" class="form-control horiz-search-control" name="check_in" value="<?php echo $today; ?>" min="<?php echo $today; ?>" required>
                </div>

                <!-- 3. Trả Phòng -->
                <div class="col-lg-3 col-md-6">
                    <label class="horiz-search-label">TRẢ PHÒNG</label>
                    <input type="date" class="form-control horiz-search-control" name="check_out" value="<?php echo $tomorrow; ?>" min="<?php echo $tomorrow; ?>" required>
                </div>

                <!-- 4. Nút Kiểm Tra Phòng Trống -->
                <div class="col-lg-3 col-md-6">
                    <button type="submit" class="btn btn-check-availability">
                        <span>KIỂM TRA PHÒNG TRỐNG</span>
                        <i class="fa-solid fa-arrow-right"></i>
                    </button>
                </div>

            </form>
        </div>
    </div>
</div>

<!-- 3. DANH SÁCH CÁC HẠNG PHÒNG -->
<div class="container my-5 pt-3" id="phong">
    <div class="d-flex justify-content-between align-items-end mb-4 flex-wrap gap-2">
        <div>
            <div class="badge bg-primary bg-opacity-10 text-primary px-3 py-1-5 rounded-pill fw-bold mb-2">HẠNG PHÒNG NGHỈ DƯỠNG</div>
            <h3 class="fw-bold mb-1 text-dark">
                <i class="fa-solid fa-door-open text-warning me-2"></i>Danh Sách Các Loại Phòng
            </h3>
            <p class="text-muted mb-0 small">
                Không gian lưu trú sang trọng, sạch sẽ và đầy đủ tiện nghi tiêu chuẩn
            </p>
        </div>
        <div>
            <span class="badge bg-white text-secondary border px-3 py-2 rounded-pill shadow-sm">
                Tổng cộng: <strong class="text-dark"><?php echo count($roomTypes); ?></strong> hạng phòng
            </span>
        </div>
    </div>

    <!-- Room Cards Grid -->
    <div class="row g-4">
        <?php foreach ($roomTypes as $type): ?>
            <div class="col-lg-4 col-md-6">
                <div class="card room-card-saigon h-100 d-flex flex-column">
                    <div class="room-img-wrap">
                        <img src="<?php echo htmlspecialchars($type['image_url'] ?? 'assets/images/room-default.jpg'); ?>" 
                             alt="<?php echo htmlspecialchars($type['name']); ?>"
                             loading="lazy">
                        
                        <div class="position-absolute top-0 start-0 m-3">
                            <span class="badge bg-dark bg-opacity-75 text-white px-3 py-1-5 rounded-pill shadow-sm small">
                                <i class="fa-solid fa-user-group me-1 text-warning"></i><?php echo $type['max_guests']; ?> khách
                            </span>
                        </div>
                    </div>

                    <div class="card-body p-4 d-flex flex-column flex-grow-1">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <h5 class="card-title fw-bold mb-0 text-dark">
                                <a href="room-detail.php?type_id=<?php echo $type['id']; ?>" class="text-dark text-decoration-none">
                                    <?php echo htmlspecialchars($type['name']); ?>
                                </a>
                            </h5>
                        </div>

                        <div class="mb-2">
                            <span class="price-saigon"><?php echo formatVND($type['base_price']); ?></span>
                            <small class="text-muted fw-normal"> / đêm</small>
                        </div>

                        <p class="card-text text-secondary small flex-grow-1 mb-3">
                            <?php echo htmlspecialchars(mb_strimwidth($type['description'], 0, 110, "...")); ?>
                        </p>

                        <div class="mb-3 small">
                            <div class="fw-semibold text-dark mb-1">Tiện nghi:</div>
                            <div>
                                <?php 
                                $amenities = !empty($type['amenities']) ? explode(',', $type['amenities']) : ['Wifi', 'Điều hòa', 'TV', 'Minibar'];
                                foreach (array_slice($amenities, 0, 3) as $amenity): 
                                ?>
                                    <span class="badge bg-light text-secondary border me-1 mb-1 fw-normal">
                                        <i class="fa-solid fa-check text-success me-1"></i><?php echo htmlspecialchars(trim($amenity)); ?>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="d-flex gap-2 mt-auto pt-2 border-top">
                            <a href="room-detail.php?type_id=<?php echo $type['id']; ?>" class="btn btn-outline-secondary flex-fill rounded-pill py-2 small fw-semibold">
                                Chi tiết
                            </a>
                            <a href="booking.php?room_type_id=<?php echo $type['id']; ?>" class="btn btn-gold-card flex-fill rounded-pill py-2 small shadow-sm">
                                Đặt ngay
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
