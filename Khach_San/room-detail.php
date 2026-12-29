<?php
require_once __DIR__ . '/includes/header.php';

$pdo = getDBConnection();
ensureCityColumnExists($pdo);

$roomId = isset($_GET['id']) ? intval($_GET['id']) : 0;
$typeId = isset($_GET['type_id']) ? intval($_GET['type_id']) : 0;

$room = null;
$roomType = null;
$isTypeView = false;

if ($typeId > 0) {
    $isTypeView = true;
    $stmt = $pdo->prepare("SELECT * FROM room_types WHERE id = ?");
    $stmt->execute([$typeId]);
    $roomType = $stmt->fetch();
} elseif ($roomId > 0) {
    $stmt = $pdo->prepare("SELECT r.*, rt.name as type_name, rt.description as type_desc 
                           FROM rooms r 
                           JOIN room_types rt ON r.room_type_id = rt.id 
                           WHERE r.id = ?");
    $stmt->execute([$roomId]);
    $room = $stmt->fetch();
}

if (!$room && !$roomType) {
    echo '<div class="container py-5 text-center">
            <h3 class="fw-bold">Phòng hoặc Loại phòng không tồn tại.</h3>
            <a href="index.php" class="btn btn-accent mt-3 rounded-pill px-4">Quay lại trang chủ</a>
          </div>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$today = date('Y-m-d');
$tomorrow = date('Y-m-d', strtotime('+1 day'));

// Variables for view
$title = $isTypeView ? $roomType['name'] : ($room['type_name'] . ' - Phòng ' . $room['room_number']);
$imageUrl = $isTypeView ? ($roomType['image_url'] ?? 'assets/images/room-default.jpg') : $room['image_url'];
$maxGuests = $isTypeView ? $roomType['max_guests'] : $room['max_occupancy'];
$pricePerNight = $isTypeView ? $roomType['base_price'] : $room['price_per_night'];
$description = $isTypeView ? $roomType['description'] : $room['description'];
$amenitiesRaw = $isTypeView ? ($roomType['amenities'] ?? 'Wifi, Điều hòa, TV, Minibar') : $room['amenities'];
?>

<div class="container py-5">
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="index.php">Trang chủ</a></li>
            <li class="breadcrumb-item"><a href="index.php">Các loại phòng</a></li>
            <li class="breadcrumb-item active" aria-current="page"><?php echo htmlspecialchars($title); ?></li>
        </ol>
    </nav>

    <div class="row g-4">
        <!-- Room Detail Main Column -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
                <img src="<?php echo htmlspecialchars($imageUrl); ?>" class="img-fluid w-100" style="max-height: 450px; object-fit: cover;" alt="Room Image">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="fw-bold mb-0"><?php echo htmlspecialchars($title); ?></h2>
                        <?php if (!$isTypeView): ?>
                            <?php echo getRoomStatusBadge($room['status']); ?>
                        <?php else: ?>
                            <span class="badge bg-success px-3 py-2 rounded-pill"><i class="fa-solid fa-layer-group me-1"></i>Loại Phòng Áp Dụng Toàn Hệ Thống</span>
                        <?php endif; ?>
                    </div>

                    <div class="d-flex gap-4 mb-4 text-muted border-bottom pb-3 flex-wrap">
                        <div><i class="fa-solid fa-users text-primary me-2"></i>Sức chứa tiêu chuẩn: <strong><?php echo $maxGuests; ?> khách</strong></div>
                        <div><i class="fa-solid fa-tag text-primary me-2"></i>Đơn giá niêm yết: <strong class="text-accent fs-5"><?php echo formatVND($pricePerNight); ?></strong> / đêm</div>
                    </div>

                    <h5 class="fw-bold mb-3">Mô Tả Chi Tiết</h5>
                    <p class="text-secondary leading-relaxed mb-4">
                        <?php echo nl2br(htmlspecialchars($description)); ?>
                    </p>

                    <h5 class="fw-bold mb-3">Trang Thiết Bị & Tiện Nghi Nổi Bật</h5>
                    <div class="row g-3 mb-4">
                        <?php 
                        $amenities = explode(',', $amenitiesRaw);
                        foreach ($amenities as $item): 
                            $trimmed = trim($item);
                            if (empty($trimmed)) continue;
                        ?>
                            <div class="col-md-6">
                                <div class="d-flex align-items-center p-3 bg-light rounded-3">
                                    <i class="fa-solid fa-circle-check text-success fs-5 me-3"></i>
                                    <span class="fw-medium text-dark"><?php echo htmlspecialchars($trimmed); ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Booking Widget Sidebar Column -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-4 p-4 sticky-top" style="top: 90px;">
                <h4 class="fw-bold mb-3"><i class="fa-solid fa-calendar-plus text-primary me-2"></i>Đặt Loại Phòng Này</h4>
                <div class="bg-light p-3 rounded-3 mb-4">
                    <div class="text-muted small">Giá lưu trú tính theo đêm:</div>
                    <div class="price-tag fs-3 text-primary"><?php echo formatVND($pricePerNight); ?> <small class="fs-6 text-muted">/ đêm</small></div>
                </div>

                <form action="booking.php" method="GET" autocomplete="off">
                    <?php if ($isTypeView): ?>
                        <input type="hidden" name="room_type_id" value="<?php echo $roomType['id']; ?>">
                    <?php else: ?>
                        <input type="hidden" name="room_id" value="<?php echo $room['id']; ?>">
                    <?php endif; ?>
                    
                    <div class="mb-3">
                        <label for="check_in" class="form-label fw-bold">Ngày Nhận Phòng</label>
                        <input type="date" class="form-control" id="check_in" name="check_in" value="<?php echo $today; ?>" min="<?php echo $today; ?>" autocomplete="off" required>
                    </div>

                    <div class="mb-3">
                        <label for="check_out" class="form-label fw-bold">Ngày Trả Phòng</label>
                        <input type="date" class="form-control" id="check_out" name="check_out" value="<?php echo $tomorrow; ?>" min="<?php echo $tomorrow; ?>" autocomplete="off" required>
                    </div>

                    <div class="mb-4">
                        <label for="quantity" class="form-label fw-bold">Số lượng phòng</label>
                        <input type="number" class="form-control" id="quantity" name="quantity" min="1" max="10" value="1" required>
                        <small class="text-muted">Đặt nhiều phòng cùng lúc (cùng loại hoặc chọn thêm phòng khác ở bước sau).</small>
                    </div>

                    <button type="submit" class="btn btn-accent btn-lg w-100 fw-bold shadow-sm py-3">
                        <i class="fa-solid fa-arrow-right me-2"></i>Tiến Hành Đặt Phòng
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
