<?php
require_once __DIR__ . '/../includes/admin_header.php';

$pdo = getDBConnection();
$message = '';
$error = '';

// Xử lý Thêm / Sửa / Xóa / Đổi trạng thái phòng
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = cleanInput($_POST['action']);

    if ($action === 'add') {
        $roomNumber = cleanInput($_POST['room_number'] ?? '');
        $roomTypeId = intval($_POST['room_type_id'] ?? 0);
        $price = floatval($_POST['price_per_night'] ?? 0);
        $maxOccupancy = intval($_POST['max_occupancy'] ?? 2);
        $status = cleanInput($_POST['status'] ?? 'available');
        $imageUrl = cleanInput($_POST['image_url'] ?? 'assets/images/room-default.jpg');
        $amenities = cleanInput($_POST['amenities'] ?? '');
        $description = cleanInput($_POST['description'] ?? '');

        if (empty($roomNumber) || $roomTypeId <= 0 || $price <= 0) {
            $error = "Vui lòng nhập đầy đủ Số phòng, Loại phòng và Giá phòng hợp lệ!";
        } else {
            // Kiểm tra số phòng đã tồn tại chưa
            $stmtChk = $pdo->prepare("SELECT COUNT(*) FROM rooms WHERE room_number = ?");
            $stmtChk->execute([$roomNumber]);
            if ($stmtChk->fetchColumn() > 0) {
                $error = "Số phòng \"{$roomNumber}\" đã tồn tại trong hệ thống!";
            } else {
                $stmtIns = $pdo->prepare("INSERT INTO rooms (room_number, room_type_id, price_per_night, max_occupancy, status, image_url, amenities, description, city) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'TP. Hồ Chí Minh')");
                $stmtIns->execute([$roomNumber, $roomTypeId, $price, $maxOccupancy, $status, $imageUrl, $amenities, $description]);
                $message = "Thêm mới phòng \"{$roomNumber}\" thành công!";
            }
        }
    } elseif ($action === 'edit') {
        $id = intval($_POST['room_id'] ?? 0);
        $roomNumber = cleanInput($_POST['room_number'] ?? '');
        $roomTypeId = intval($_POST['room_type_id'] ?? 0);
        $price = floatval($_POST['price_per_night'] ?? 0);
        $maxOccupancy = intval($_POST['max_occupancy'] ?? 2);
        $status = cleanInput($_POST['status'] ?? 'available');
        $imageUrl = cleanInput($_POST['image_url'] ?? 'assets/images/room-default.jpg');
        $amenities = cleanInput($_POST['amenities'] ?? '');
        $description = cleanInput($_POST['description'] ?? '');

        if ($id <= 0 || empty($roomNumber) || $roomTypeId <= 0 || $price <= 0) {
            $error = "Thông tin chỉnh sửa phòng không hợp lệ!";
        } else {
            // Kiểm tra trùng số phòng với phòng khác
            $stmtChk = $pdo->prepare("SELECT COUNT(*) FROM rooms WHERE room_number = ? AND id != ?");
            $stmtChk->execute([$roomNumber, $id]);
            if ($stmtChk->fetchColumn() > 0) {
                $error = "Số phòng \"{$roomNumber}\" đã được sử dụng bởi phòng khác!";
            } else {
                $stmtUpd = $pdo->prepare("UPDATE rooms SET room_number = ?, room_type_id = ?, price_per_night = ?, max_occupancy = ?, status = ?, image_url = ?, amenities = ?, description = ? WHERE id = ?");
                $stmtUpd->execute([$roomNumber, $roomTypeId, $price, $maxOccupancy, $status, $imageUrl, $amenities, $description, $id]);
                $message = "Cập nhật thông tin phòng \"{$roomNumber}\" thành công!";
            }
        }
    } elseif ($action === 'toggle_maintenance') {
        $id = intval($_POST['room_id'] ?? 0);
        $currentStatus = cleanInput($_POST['current_status'] ?? 'available');
        $newStatus = ($currentStatus === 'maintenance') ? 'available' : 'maintenance';
        $stmtToggle = $pdo->prepare("UPDATE rooms SET status = ? WHERE id = ?");
        $stmtToggle->execute([$newStatus, $id]);
        $message = "Đã cập nhật trạng thái phòng ID #{$id} sang: " . ($newStatus === 'maintenance' ? 'Bảo trì' : 'Trống (Sẵn sàng)');
    } elseif ($action === 'delete') {
        $id = intval($_POST['room_id'] ?? 0);
        // Kiểm tra xem phòng có đang có đơn đặt phòng đang lưu trú hoặc chờ không
        $stmtCheckBookings = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE room_id = ? AND status IN ('pending', 'confirmed', 'checked_in')");
        $stmtCheckBookings->execute([$id]);
        $activeCount = $stmtCheckBookings->fetchColumn();

        if ($activeCount > 0) {
            $error = "Không thể xóa phòng này vì đang có {$activeCount} đơn đặt phòng đang hoạt động hoặc lưu trú!";
        } else {
            $stmtDel = $pdo->prepare("DELETE FROM rooms WHERE id = ?");
            $stmtDel->execute([$id]);
            $message = "Đã xóa phòng thành công!";
        }
    }
}

// Lọc dữ liệu danh sách phòng
$typeFilter = isset($_GET['type_id']) ? intval($_GET['type_id']) : 0;
$statusFilter = isset($_GET['status']) ? cleanInput($_GET['status']) : '';
$searchFilter = isset($_GET['search']) ? cleanInput($_GET['search']) : '';

$sql = "SELECT r.*, rt.name as room_type_name 
        FROM rooms r 
        JOIN room_types rt ON r.room_type_id = rt.id 
        WHERE 1=1";
$params = [];

if ($typeFilter > 0) {
    $sql .= " AND r.room_type_id = ?";
    $params[] = $typeFilter;
}
if (!empty($statusFilter)) {
    $sql .= " AND r.status = ?";
    $params[] = $statusFilter;
}
if (!empty($searchFilter)) {
    $sql .= " AND r.room_number LIKE ?";
    $params[] = "%{$searchFilter}%";
}

$sql .= " ORDER BY r.room_number ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rooms = $stmt->fetchAll();

// Thống kê số lượng phòng
$totalRooms = $pdo->query("SELECT COUNT(*) FROM rooms")->fetchColumn() ?: 0;
$availableRooms = $pdo->query("SELECT COUNT(*) FROM rooms WHERE status = 'available'")->fetchColumn() ?: 0;
$occupiedRooms = $pdo->query("SELECT COUNT(*) FROM rooms WHERE status = 'occupied'")->fetchColumn() ?: 0;
$maintenanceRooms = $pdo->query("SELECT COUNT(*) FROM rooms WHERE status = 'maintenance'")->fetchColumn() ?: 0;

$roomTypesList = $pdo->query("SELECT * FROM room_types ORDER BY id ASC")->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h3 class="fw-bold mb-1"><i class="fa-solid fa-door-open text-primary me-2"></i>Quản Lý Danh Sách Phòng</h3>
        <p class="text-muted mb-0">Hệ thống <?php echo $totalRooms; ?> phòng nghỉ chuẩn khách sạn — Quản lý phòng, tạo thêm phòng mới và cập nhật trạng thái</p>
    </div>
    <button class="btn btn-primary rounded-pill px-4 shadow-sm" data-bs-toggle="modal" data-bs-target="#addRoomModal">
        <i class="fa-solid fa-plus me-1"></i> Thêm Phòng Mới
    </button>
</div>

<!-- Stat Cards -->
<div class="row g-3 mb-4">
    <div class="col-xl-3 col-sm-6">
        <div class="stat-card border-start border-4 border-primary h-100">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small fw-bold">TỔNG SỐ PHÒNG</div>
                    <div class="fs-3 fw-bold text-dark mt-1"><?php echo $totalRooms; ?> phòng</div>
                </div>
                <div class="bg-primary bg-opacity-10 text-primary p-3 rounded-circle">
                    <i class="fa-solid fa-hotel fs-3"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6">
        <div class="stat-card border-start border-4 border-success h-100">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small fw-bold">PHÒNG TRỐNG (SẴN SÀNG)</div>
                    <div class="fs-3 fw-bold text-success mt-1"><?php echo $availableRooms; ?> phòng</div>
                </div>
                <div class="bg-success bg-opacity-10 text-success p-3 rounded-circle">
                    <i class="fa-solid fa-door-open fs-3"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6">
        <div class="stat-card border-start border-4 border-info h-100">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small fw-bold">ĐANG CÓ KHÁCH</div>
                    <div class="fs-3 fw-bold text-info mt-1"><?php echo $occupiedRooms; ?> phòng</div>
                </div>
                <div class="bg-info bg-opacity-10 text-info p-3 rounded-circle">
                    <i class="fa-solid fa-user-check fs-3"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-sm-6">
        <div class="stat-card border-start border-4 border-danger h-100">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small fw-bold">ĐANG BẢO TRÌ</div>
                    <div class="fs-3 fw-bold text-danger mt-1"><?php echo $maintenanceRooms; ?> phòng</div>
                </div>
                <div class="bg-danger bg-opacity-10 text-danger p-3 rounded-circle">
                    <i class="fa-solid fa-screwdriver-wrench fs-3"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if ($message): ?>
    <div class="alert alert-success border-0 shadow-sm rounded-4 mb-4">
        <i class="fa-solid fa-circle-check me-2"></i><?php echo $message; ?>
    </div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert alert-danger border-0 shadow-sm rounded-4 mb-4">
        <i class="fa-solid fa-triangle-exclamation me-2"></i><?php echo $error; ?>
    </div>
<?php endif; ?>

<!-- Filter Bar -->
<div class="card border-0 shadow-sm rounded-4 p-3 mb-4">
    <form action="rooms.php" method="GET" class="row g-2 align-items-center">
        <div class="col-md-3">
            <div class="input-group">
                <span class="input-group-text bg-white border-end-0"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                <input type="text" class="form-control border-start-0" name="search" value="<?php echo htmlspecialchars($searchFilter); ?>" placeholder="Tìm số phòng (ví dụ: 101, 201...)">
            </div>
        </div>
        <div class="col-md-3">
            <select class="form-select" name="type_id" onchange="this.form.submit()">
                <option value="0">Tất cả loại phòng (6 hạng phòng)</option>
                <?php foreach ($roomTypesList as $t): ?>
                    <option value="<?php echo $t['id']; ?>" <?php echo $typeFilter == $t['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($t['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <select class="form-select" name="status" onchange="this.form.submit()">
                <option value="">Tất cả trạng thái</option>
                <option value="available" <?php echo $statusFilter === 'available' ? 'selected' : ''; ?>>Phòng Trống (Sẵn sàng)</option>
                <option value="occupied" <?php echo $statusFilter === 'occupied' ? 'selected' : ''; ?>>Đang có khách lưu trú</option>
                <option value="maintenance" <?php echo $statusFilter === 'maintenance' ? 'selected' : ''; ?>>Bảo trì</option>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-dark flex-fill rounded-pill">Lọc</button>
            <a href="rooms.php" class="btn btn-outline-secondary rounded-pill">Đặt lại</a>
        </div>
    </form>
</div>

<!-- Table Rooms -->
<div class="card border-0 shadow-sm rounded-4 p-4">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Số Phòng</th>
                    <th>Hình Ảnh</th>
                    <th>Loại Phòng</th>
                    <th>Đơn Giá / Đêm</th>
                    <th>Sức Chứa</th>
                    <th>Trạng Thái</th>
                    <th class="text-end">Thao Tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($rooms)): ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">Không tìm thấy phòng nào phù hợp.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($rooms as $r): ?>
                        <tr>
                            <td>
                                <strong class="badge bg-dark fs-6 px-3 py-2 rounded-pill">
                                    Phòng <?php echo htmlspecialchars($r['room_number']); ?>
                                </strong>
                            </td>
                            <td>
                                <img src="<?php echo htmlspecialchars($r['image_url']); ?>" alt="Room" class="rounded-3" style="width: 55px; height: 45px; object-fit: cover;">
                            </td>
                            <td>
                                <strong class="text-dark"><?php echo htmlspecialchars($r['room_type_name']); ?></strong>
                                <div class="text-muted small text-truncate" style="max-width: 250px;">
                                    <?php echo htmlspecialchars($r['amenities']); ?>
                                </div>
                            </td>
                            <td><strong class="text-success"><?php echo formatVND($r['price_per_night']); ?></strong></td>
                            <td><span class="badge bg-light text-dark border"><?php echo $r['max_occupancy']; ?> khách</span></td>
                            <td><?php echo getRoomStatusBadge($r['status']); ?></td>
                            <td class="text-end">
                                <!-- Nút Sửa -->
                                <button class="btn btn-sm btn-outline-primary rounded-pill me-1" data-bs-toggle="modal" data-bs-target="#editModal<?php echo $r['id']; ?>">
                                    <i class="fa-solid fa-pen-to-square"></i> Sửa
                                </button>

                                <!-- Nút Bảo trì nhanh -->
                                <form action="rooms.php" method="POST" class="d-inline">
                                    <input type="hidden" name="action" value="toggle_maintenance">
                                    <input type="hidden" name="room_id" value="<?php echo $r['id']; ?>">
                                    <input type="hidden" name="current_status" value="<?php echo $r['status']; ?>">
                                    <?php if ($r['status'] === 'maintenance'): ?>
                                        <button type="submit" class="btn btn-sm btn-outline-success rounded-pill me-1" title="Mở phòng lại hoạt động">
                                            <i class="fa-solid fa-check"></i> Mở phòng
                                        </button>
                                    <?php else: ?>
                                        <button type="submit" class="btn btn-sm btn-outline-warning rounded-pill me-1" title="Chuyển bảo trì">
                                            <i class="fa-solid fa-wrench"></i> Bảo trì
                                        </button>
                                    <?php endif; ?>
                                </form>

                                <!-- Nút Xóa -->
                                <form action="rooms.php" method="POST" class="d-inline" onsubmit="return confirm('Bạn có chắc chắn muốn xóa phòng <?php echo htmlspecialchars($r['room_number']); ?>?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="room_id" value="<?php echo $r['id']; ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </form>

                                <!-- Modal Sửa Phòng -->
                                <div class="modal fade text-start" id="editModal<?php echo $r['id']; ?>" tabindex="-1">
                                    <div class="modal-dialog modal-lg">
                                        <div class="modal-content rounded-4 border-0">
                                            <div class="modal-header">
                                                <h5 class="modal-title fw-bold"><i class="fa-solid fa-pen-to-square me-2 text-primary"></i>Chỉnh Sửa Phòng <?php echo htmlspecialchars($r['room_number']); ?></h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <form action="rooms.php" method="POST">
                                                <div class="modal-body">
                                                    <input type="hidden" name="action" value="edit">
                                                    <input type="hidden" name="room_id" value="<?php echo $r['id']; ?>">

                                                    <div class="row g-3">
                                                        <div class="col-md-6">
                                                            <label class="form-label fw-bold">Số Phòng <span class="text-danger">*</span></label>
                                                            <input type="text" class="form-control" name="room_number" value="<?php echo htmlspecialchars($r['room_number']); ?>" required>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <label class="form-label fw-bold">Loại Phòng <span class="text-danger">*</span></label>
                                                            <select class="form-select" name="room_type_id" required>
                                                                <?php foreach ($roomTypesList as $t): ?>
                                                                    <option value="<?php echo $t['id']; ?>" <?php echo $r['room_type_id'] == $t['id'] ? 'selected' : ''; ?>>
                                                                        <?php echo htmlspecialchars($t['name']); ?>
                                                                    </option>
                                                                <?php endforeach; ?>
                                                            </select>
                                                        </div>
                                                        <div class="col-md-6">
                                                            <label class="form-label fw-bold">Đơn Giá / Đêm (VNĐ) <span class="text-danger">*</span></label>
                                                            <input type="number" class="form-control" name="price_per_night" value="<?php echo $r['price_per_night']; ?>" required>
                                                        </div>
                                                        <div class="col-md-3">
                                                            <label class="form-label fw-bold">Sức Chứa Tối Đa</label>
                                                            <input type="number" class="form-control" name="max_occupancy" value="<?php echo $r['max_occupancy']; ?>" min="1" max="10" required>
                                                        </div>
                                                        <div class="col-md-3">
                                                            <label class="form-label fw-bold">Trạng Thái</label>
                                                            <select class="form-select" name="status">
                                                                <option value="available" <?php echo $r['status'] === 'available' ? 'selected' : ''; ?>>Trống (Sẵn sàng)</option>
                                                                <option value="occupied" <?php echo $r['status'] === 'occupied' ? 'selected' : ''; ?>>Đang có khách</option>
                                                                <option value="maintenance" <?php echo $r['status'] === 'maintenance' ? 'selected' : ''; ?>>Bảo trì</option>
                                                            </select>
                                                        </div>
                                                        <div class="col-12">
                                                            <label class="form-label fw-bold">Đường Dẫn Hình Ảnh</label>
                                                            <input type="text" class="form-control" name="image_url" value="<?php echo htmlspecialchars($r['image_url']); ?>">
                                                        </div>
                                                        <div class="col-12">
                                                            <label class="form-label fw-bold">Tiện Nghi (Cách nhau bởi dấu phẩy)</label>
                                                            <input type="text" class="form-control" name="amenities" value="<?php echo htmlspecialchars($r['amenities']); ?>">
                                                        </div>
                                                        <div class="col-12">
                                                            <label class="form-label fw-bold">Mô Tả Chi Tiết</label>
                                                            <textarea class="form-control" name="description" rows="3"><?php echo htmlspecialchars($r['description']); ?></textarea>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary rounded-pill" data-bs-dismiss="modal">Đóng</button>
                                                    <button type="submit" class="btn btn-primary rounded-pill">Lưu Thay Đổi</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Thêm Phòng Mới -->
<div class="modal fade" id="addRoomModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content rounded-4 border-0">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-plus-circle me-2 text-primary"></i>Thêm Phòng Mới Vào Hệ Thống</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="rooms.php" method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="add">

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Số Phòng <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="room_number" placeholder="Ví dụ: 109, 209, 701..." required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Loại Phòng <span class="text-danger">*</span></label>
                            <select class="form-select" name="room_type_id" id="add_room_type_id" required>
                                <option value="">-- Chọn Loại Phòng --</option>
                                <?php foreach ($roomTypesList as $t): ?>
                                    <option value="<?php echo $t['id']; ?>" data-price="<?php echo $t['base_price']; ?>" data-guests="<?php echo $t['max_guests']; ?>" data-img="<?php echo htmlspecialchars($t['image_url']); ?>" data-amenities="<?php echo htmlspecialchars($t['amenities']); ?>">
                                        <?php echo htmlspecialchars($t['name']); ?> (<?php echo formatVND($t['base_price']); ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Đơn Giá / Đêm (VNĐ) <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" name="price_per_night" id="add_price_per_night" placeholder="450000" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold">Sức Chứa Tối Đa</label>
                            <input type="number" class="form-control" name="max_occupancy" id="add_max_occupancy" value="2" min="1" max="10" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold">Trạng Thái Ban Đầu</label>
                            <select class="form-select" name="status">
                                <option value="available" selected>Trống (Sẵn sàng)</option>
                                <option value="occupied">Đang có khách</option>
                                <option value="maintenance">Bảo trì</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold">Đường Dẫn Hình Ảnh</label>
                            <input type="text" class="form-control" name="image_url" id="add_image_url" value="https://images.unsplash.com/photo-1631049307264-da0ec9d70304?w=600">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold">Tiện Nghi (Phân cách bằng dấu phẩy)</label>
                            <input type="text" class="form-control" name="amenities" id="add_amenities" value="Wifi tốc độ cao, Điều hòa 2 chiều, Smart TV, Minibar, Bình siêu tốc">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold">Mô Tả Nét Đặc Trưng Phòng</label>
                            <textarea class="form-control" name="description" rows="3" placeholder="Nhập mô tả đặc trưng về vị trí phòng, ban công, tầm nhìn..."></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary rounded-pill" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-primary rounded-pill">Tạo Phòng Mới</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const typeSelect = document.getElementById('add_room_type_id');
    const priceInput = document.getElementById('add_price_per_night');
    const guestInput = document.getElementById('add_max_occupancy');
    const imgInput = document.getElementById('add_image_url');
    const amenInput = document.getElementById('add_amenities');

    if (typeSelect) {
        typeSelect.addEventListener('change', function() {
            const opt = typeSelect.options[typeSelect.selectedIndex];
            if (opt && opt.dataset.price) {
                if (priceInput) priceInput.value = opt.dataset.price;
                if (guestInput) guestInput.value = opt.dataset.guests;
                if (imgInput && opt.dataset.img) imgInput.value = opt.dataset.img;
                if (amenInput && opt.dataset.amenities) amenInput.value = opt.dataset.amenities;
            }
        });
    }
});
</script>

</main>
</div>
</body>
</html>

