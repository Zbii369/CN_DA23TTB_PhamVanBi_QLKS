<?php
require_once __DIR__ . '/includes/header.php';

$checkIn = isset($_GET['check_in']) ? cleanInput($_GET['check_in']) : date('Y-m-d');
$checkOut = isset($_GET['check_out']) ? cleanInput($_GET['check_out']) : date('Y-m-d', strtotime('+1 day'));
$guests = isset($_GET['guests']) ? intval($_GET['guests']) : 0;
$roomTypeId = isset($_GET['room_type_id']) ? intval($_GET['room_type_id']) : null;
$priceRange = isset($_GET['price_range']) ? cleanInput($_GET['price_range']) : 'all';
$voucherCode = strtoupper(trim($_GET['voucher_code'] ?? $_GET['voucher'] ?? ''));

$nights = calculateNights($checkIn, $checkOut);
$availableRooms = getAvailableRooms($checkIn, $checkOut, $guests, $roomTypeId, 'all', $priceRange);

$pdo = getDBConnection();
$roomTypes = $pdo->query("SELECT * FROM room_types ORDER BY base_price ASC")->fetchAll();
?>

<div class="container py-5">
    <div class="card shadow-sm border-0 mb-4 p-4 rounded-4">
        <h4 class="fw-bold mb-3"><i class="fa-solid fa-filter text-primary me-2"></i>Tìm Kiếm & Lọc Phòng Khả Dụng</h4>
        <form action="search.php" method="GET" class="row g-3 align-items-end">
            <?php if ($voucherCode !== ''): ?>
                <input type="hidden" name="voucher_code" value="<?php echo htmlspecialchars($voucherCode); ?>">
            <?php endif; ?>
            <!-- 1. Ngày Nhận Phòng -->
            <div class="col-lg-3 col-md-6">
                <label for="check_in" class="form-label fw-bold small text-truncate d-block mb-1"><i class="fa-regular fa-calendar-check text-primary me-1"></i>Ngày Nhận Phòng</label>
                <input type="date" class="form-control px-2" id="check_in" name="check_in" value="<?php echo $checkIn; ?>" min="<?php echo date('Y-m-d'); ?>" style="font-size: 0.95rem;" required>
            </div>
            <!-- 2. Ngày Trả Phòng -->
            <div class="col-lg-3 col-md-6">
                <label for="check_out" class="form-label fw-bold small text-truncate d-block mb-1"><i class="fa-regular fa-calendar-xmark text-primary me-1"></i>Ngày Trả Phòng</label>
                <input type="date" class="form-control px-2" id="check_out" name="check_out" value="<?php echo $checkOut; ?>" style="font-size: 0.95rem;" required>
            </div>
            <!-- 3. Bộ Lọc Giá -->
            <div class="col-lg-2 col-md-4">
                <label for="price_range" class="form-label fw-bold small text-truncate d-block mb-1"><i class="fa-solid fa-coins text-warning me-1"></i>Khoảng Giá / Đêm</label>
                <select class="form-select px-2" id="price_range" name="price_range" style="font-size: 0.95rem;">
                    <option value="all" <?php echo $priceRange === 'all' ? 'selected' : ''; ?>>💰 Tất cả mức giá</option>
                    <option value="under_500" <?php echo $priceRange === 'under_500' ? 'selected' : ''; ?>>Dưới 500.000đ</option>
                    <option value="500_1000" <?php echo $priceRange === '500_1000' ? 'selected' : ''; ?>>500.000đ - 1 Triệu</option>
                    <option value="1000_2000" <?php echo $priceRange === '1000_2000' ? 'selected' : ''; ?>>1 Triệu - 2 Triệu</option>
                    <option value="over_2000" <?php echo $priceRange === 'over_2000' ? 'selected' : ''; ?>>Trên 2 Triệu</option>
                </select>
            </div>
            <!-- 4. Số Khách -->
            <div class="col-lg-2 col-md-4">
                <label for="guests" class="form-label fw-bold small text-truncate d-block mb-1"><i class="fa-solid fa-users text-primary me-1"></i>Số Khách</label>
                <select class="form-select px-2" id="guests" name="guests" style="font-size: 0.95rem;">
                    <option value="0" <?php echo $guests == 0 ? 'selected' : ''; ?>>Tất cả sức chứa</option>
                    <option value="1" <?php echo $guests == 1 ? 'selected' : ''; ?>>1 khách (P. 1 Người)</option>
                    <option value="2" <?php echo $guests == 2 ? 'selected' : ''; ?>>2 khách (P. 2 Người)</option>
                    <option value="3" <?php echo $guests == 3 ? 'selected' : ''; ?>>3 khách (P. 3 Người)</option>
                    <option value="4" <?php echo $guests == 4 ? 'selected' : ''; ?>>4 khách (P. Gia Đình)</option>
                    <option value="6" <?php echo $guests == 6 ? 'selected' : ''; ?>>6 khách (P. Tập Thể)</option>
                </select>
            </div>
            <!-- 5. Nút Tìm Phòng -->
            <div class="col-lg-2 col-md-4">
                <button type="submit" class="btn btn-accent w-100 fw-bold text-nowrap">
                    <i class="fa-solid fa-magnifying-glass me-1"></i> Lọc Phòng
                </button>
            </div>
        </form>
    </div>

    <!-- Search Header Information -->
    <div class="alert alert-info border-0 shadow-sm rounded-4 mb-4 d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div>
            <i class="fa-solid fa-circle-info fs-4 me-2"></i>
            Kết quả tìm kiếm từ <strong><?php echo date('d/m/Y', strtotime($checkIn)); ?></strong> đến <strong><?php echo date('d/m/Y', strtotime($checkOut)); ?></strong>
            (Tổng cộng: <strong><?php echo $nights; ?> đêm</strong>). Có thể chọn <strong>nhiều phòng</strong> rồi đặt cùng lúc.
        </div>
        <span class="badge bg-primary fs-6 px-3 py-2 rounded-pill">Tìm thấy <?php echo count($availableRooms); ?> phòng còn trống</span>
    </div>

    <!-- Available Rooms List -->
    <?php if (empty($availableRooms)): ?>
        <div class="text-center py-5 bg-white rounded-4 shadow-sm p-4">
            <div class="mb-3 text-muted">
                <i class="fa-solid fa-bed-pulse display-1 text-warning"></i>
            </div>
            <h4 class="fw-bold">Rất tiếc, không tìm thấy phòng còn trống!</h4>
            <p class="text-muted">Vui lòng chọn loại phòng khác hoặc thử lại với ngày nhận/trả phòng khác.</p>
            <a href="search.php" class="btn btn-accent rounded-pill px-4 mt-2">Xem Tất Cả Phòng</a>
        </div>
    <?php else: ?>
        <form action="booking.php" method="GET" id="multiBookForm">
            <input type="hidden" name="check_in" value="<?php echo htmlspecialchars($checkIn); ?>">
            <input type="hidden" name="check_out" value="<?php echo htmlspecialchars($checkOut); ?>">
            <?php if ($voucherCode !== ''): ?>
                <input type="hidden" name="voucher_code" value="<?php echo htmlspecialchars($voucherCode); ?>">
            <?php endif; ?>
        <div class="row g-4">
            <?php foreach ($availableRooms as $room): 
                $totalEstimated = $room['price_per_night'] * $nights;
            ?>
                <div class="col-lg-6">
                    <div class="card border-0 shadow-sm rounded-4 overflow-hidden h-100">
                        <div class="row g-0 h-100">
                            <div class="col-md-5 position-relative">
                                <img src="<?php echo htmlspecialchars($room['image_url']); ?>" class="img-fluid h-100 w-100 object-fit-cover" alt="Room Image" style="min-height: 220px;">
                                <div class="position-absolute top-0 start-0 m-2">
                                    <span class="badge bg-dark bg-opacity-75 text-white me-1"><i class="fa-solid fa-door-closed me-1"></i>Phòng <?php echo htmlspecialchars($room['room_number']); ?></span>
                                    <span class="badge bg-primary text-white shadow-sm"><i class="fa-solid fa-users me-1"></i><?php echo $room['max_occupancy']; ?> khách</span>
                                </div>
                            </div>
                            <div class="col-md-7">
                                <div class="card-body p-4 d-flex flex-column h-100">
                                    <h5 class="fw-bold text-dark mb-1"><?php echo htmlspecialchars($room['room_type_name']); ?></h5>
                                    <p class="text-secondary small mb-2"><i class="fa-solid fa-users me-1 text-primary"></i> Sức chứa: <strong><?php echo $room['max_occupancy']; ?> khách</strong></p>

                                    <p class="card-text text-muted small mb-2 flex-grow-1">
                                        <?php echo htmlspecialchars(mb_strimwidth($room['description'], 0, 90, '...')); ?>
                                    </p>

                                    <div class="mb-3 small">
                                        <div class="text-secondary small">
                                            <?php 
                                            $amenities = explode(',', $room['amenities']);
                                            foreach (array_slice($amenities, 0, 3) as $amenity): 
                                                $trimmed = trim($amenity);
                                                $isView = (mb_strpos(mb_strtolower($trimmed, 'UTF-8'), 'view') !== false || mb_strpos(mb_strtolower($trimmed, 'UTF-8'), 'săn mây') !== false);
                                            ?>
                                                <span class="badge <?php echo $isView ? 'bg-warning text-dark fw-bold' : 'bg-light text-dark border'; ?> me-1 mb-1">
                                                    <i class="fa-solid <?php echo $isView ? 'fa-eye text-danger' : 'fa-check text-success'; ?> me-1"></i><?php echo $trimmed; ?>
                                                </span>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>

                                    <div class="bg-light p-3 rounded-3 mb-3">
                                        <div class="d-flex justify-content-between text-secondary small">
                                            <span>Đơn giá theo đêm:</span>
                                            <strong><?php echo formatVND($room['price_per_night']); ?></strong>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center mt-1">
                                            <span class="fw-bold text-dark">Tổng tiền (<?php echo $nights; ?> đêm):</span>
                                            <span class="price-tag text-success fs-5"><?php echo formatVND($totalEstimated); ?></span>
                                        </div>
                                    </div>

                                    <label class="form-check d-flex align-items-center gap-2 mb-2 p-2 rounded-3 bg-light">
                                        <input class="form-check-input search-room-pick" type="checkbox" name="room_ids[]" value="<?php echo (int) $room['id']; ?>">
                                        <span class="small fw-medium">Chọn phòng này để đặt cùng lúc</span>
                                    </label>
                                    <a href="booking.php?room_id=<?php echo $room['id']; ?>&check_in=<?php echo $checkIn; ?>&check_out=<?php echo $checkOut; ?>" class="btn btn-accent w-100 fw-bold">
                                        <i class="fa-solid fa-calendar-check me-1"></i> Đặt riêng phòng <?php echo htmlspecialchars($room['room_number']); ?>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="multi-book-bar position-sticky bottom-0 py-3 mt-4">
            <div class="card border-0 shadow-lg rounded-4 p-3 d-flex flex-row align-items-center justify-content-between gap-3 flex-wrap">
                <div class="fw-bold"><span id="search_selected_count">0</span> phòng đã chọn</div>
                <button type="submit" class="btn btn-accent fw-bold px-4" id="search_multi_submit" disabled>
                    <i class="fa-solid fa-layer-group me-1"></i> Đặt các phòng đã chọn
                </button>
            </div>
        </div>
        </form>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
