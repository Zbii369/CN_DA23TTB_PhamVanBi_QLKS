<?php
// Core Helper Functions for Hotel Booking System

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/mail.php';

function cleanInput($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

/** Chỉ tài khoản admin (dùng cho trang cấu hình / thu chi). */
function requireAdminRole() {
    if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? 'staff') !== 'admin') {
        header('Location: index.php');
        exit;
    }
}

function formatVND($amount) {
    return number_format($amount, 0, ',', '.') . ' VNĐ';
}

function calculateNights($checkIn, $checkOut) {
    $date1 = new DateTime($checkIn);
    $date2 = new DateTime($checkOut);
    $diff = $date1->diff($date2);
    $nights = $diff->days;
    return $nights > 0 ? $nights : 1;
}

function generateBookingCode() {
    return 'BK-' . strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 6));
}

function generateBookingGroupCode() {
    return 'GR-' . strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 6));
}

function ensureBookingGroupColumnExists($pdo) {
    try {
        $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        if ($driver === 'sqlite') {
            $stmt = $pdo->query("PRAGMA table_info(bookings)");
            $cols = array_column($stmt->fetchAll(), 'name');
            if (!in_array('group_code', $cols, true)) {
                $pdo->exec("ALTER TABLE bookings ADD COLUMN group_code TEXT");
            }
        } else {
            $chk = $pdo->query("SHOW COLUMNS FROM bookings LIKE 'group_code'")->fetchAll();
            if (empty($chk)) {
                $pdo->exec("ALTER TABLE bookings ADD COLUMN group_code VARCHAR(20) NULL");
            }
        }
    } catch (Exception $e) {
        // Silent fail
    }
}

function ensureBookingVoucherColumnsExist($pdo) {
    try {
        $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        if ($driver === 'sqlite') {
            $stmt = $pdo->query("PRAGMA table_info(bookings)");
            $cols = array_column($stmt->fetchAll(), 'name');
            if (!in_array('voucher_code', $cols, true)) {
                $pdo->exec("ALTER TABLE bookings ADD COLUMN voucher_code TEXT");
            }
            if (!in_array('discount_amount', $cols, true)) {
                $pdo->exec("ALTER TABLE bookings ADD COLUMN discount_amount REAL NOT NULL DEFAULT 0");
            }
        } else {
            $chk = $pdo->query("SHOW COLUMNS FROM bookings LIKE 'voucher_code'")->fetchAll();
            if (empty($chk)) {
                $pdo->exec("ALTER TABLE bookings ADD COLUMN voucher_code VARCHAR(40) NULL");
            }
            $chk = $pdo->query("SHOW COLUMNS FROM bookings LIKE 'discount_amount'")->fetchAll();
            if (empty($chk)) {
                $pdo->exec("ALTER TABLE bookings ADD COLUMN discount_amount DECIMAL(12, 2) NOT NULL DEFAULT 0");
            }
        }
    } catch (Exception $e) {
        // Silent fail
    }
}

function isValidDateOfBirth($dateOfBirth) {
    if (!is_string($dateOfBirth) || $dateOfBirth === '') {
        return false;
    }
    $date = DateTime::createFromFormat('!Y-m-d', $dateOfBirth);
    $errors = DateTime::getLastErrors();
    return $date instanceof DateTime
        && (!$errors || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))
        && $date->format('Y-m-d') === $dateOfBirth
        && $date <= new DateTime('today');
}

function stayIncludesMonth($checkIn, $checkOut, $month) {
    $monthStart = new DateTime($checkIn);
    $monthStart->modify('first day of this month')->setTime(0, 0);
    $stayEnd = new DateTime($checkOut);
    while ($monthStart < $stayEnd) {
        if ((int) $monthStart->format('n') === (int) $month) {
            return true;
        }
        $monthStart->modify('+1 month');
    }
    return false;
}

function evaluateBookingVoucher($voucherCode, $checkIn, $checkOut, array $rooms, $dateOfBirth = '') {
    $code = strtoupper(trim((string) $voucherCode));
    $result = [
        'valid' => true,
        'code' => $code,
        'discount_rate' => 0,
        'benefit' => '',
        'error' => '',
    ];
    if ($code === '') {
        return $result;
    }

    $nights = calculateNights($checkIn, $checkOut);
    switch ($code) {
        case 'EARLY15':
            if ($checkIn < date('Y-m-d', strtotime('+7 days'))) {
                $result['valid'] = false;
                $result['error'] = 'Mã EARLY15 chỉ áp dụng khi ngày nhận phòng còn ít nhất 7 ngày.';
            } else {
                $result['discount_rate'] = 15;
                $result['benefit'] = 'Giảm 15% tổng tiền phòng.';
            }
            break;
        case 'LONGSTAY20':
            if ($nights < 4) {
                $result['valid'] = false;
                $result['error'] = 'Mã LONGSTAY20 chỉ áp dụng cho kỳ nghỉ từ 4 đêm.';
            } else {
                $result['discount_rate'] = 20;
                $result['benefit'] = 'Giảm 20% tổng tiền phòng.';
            }
            break;
        case 'BIRTHDAYSTAR':
            if (!isValidDateOfBirth($dateOfBirth)) {
                $result['valid'] = false;
                $result['error'] = 'Vui lòng nhập ngày sinh hợp lệ trong hồ sơ để dùng BIRTHDAYSTAR.';
            } elseif (!stayIncludesMonth($checkIn, $checkOut, (int) date('n', strtotime($dateOfBirth)))) {
                $result['valid'] = false;
                $result['error'] = 'Mã BIRTHDAYSTAR chỉ áp dụng khi kỳ lưu trú có tháng sinh nhật của khách.';
            } else {
                $result['discount_rate'] = 10;
                $result['benefit'] = 'Giảm 10% tổng tiền phòng trong tháng sinh nhật.';
            }
            break;
        case 'FAMILYSTAR':
            $eligible = false;
            foreach ($rooms as $room) {
                if (in_array((int) ($room['max_occupancy'] ?? 0), [4, 6], true)) {
                    $eligible = true;
                    break;
                }
            }
            if (!$eligible) {
                $result['valid'] = false;
                $result['error'] = 'Mã FAMILYSTAR chỉ áp dụng khi đặt phòng Deluxe 4 khách hoặc Executive 6 khách.';
            } else {
                $result['benefit'] = 'Tặng buffet sáng cho bé dưới 6 tuổi; vui lòng báo lễ tân số lượng trẻ.';
            }
            break;
        case 'ROMANTIC26':
            $eligible = false;
            foreach ($rooms as $room) {
                $typeName = $room['type_name'] ?? $room['room_type_name'] ?? '';
                if (stripos($typeName, 'VIP Suite') !== false) {
                    $eligible = true;
                    break;
                }
            }
            if (!$eligible || $nights < 2) {
                $result['valid'] = false;
                $result['error'] = 'Mã ROMANTIC26 chỉ áp dụng cho phòng VIP Suite từ 2 đêm.';
            } else {
                $result['benefit'] = 'Tặng rượu vang, hoa hồng và nến thơm.';
            }
            break;
        default:
            $result['valid'] = false;
            $result['error'] = 'Mã voucher không hợp lệ hoặc đã ngừng áp dụng.';
    }

    return $result;
}

/**
 * @return array<int>
 */
function parseRequestedRoomIds($source) {
    $ids = [];
    if (isset($source['room_ids']) && is_array($source['room_ids'])) {
        foreach ($source['room_ids'] as $id) {
            $ids[] = (int) $id;
        }
    }
    if (!empty($source['room_id'])) {
        $ids[] = (int) $source['room_id'];
    }
    $ids = array_values(array_unique(array_filter($ids, function ($id) {
        return $id > 0;
    })));
    return $ids;
}

/**
 * Tìm nhiều phòng trống theo loại phòng (bỏ qua các phòng đã chọn).
 */
function findAvailableRoomsForType($roomTypeId, $checkIn, $checkOut, $limit = 1, array $excludeRoomIds = []) {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("SELECT r.*, rt.name as type_name, rt.name as room_type_name FROM rooms r JOIN room_types rt ON r.room_type_id = rt.id WHERE r.room_type_id = ? AND r.status != 'maintenance' ORDER BY r.room_number ASC");
    $stmt->execute([$roomTypeId]);
    $candidateRooms = $stmt->fetchAll();
    $found = [];
    $exclude = array_map('intval', $excludeRoomIds);

    foreach ($candidateRooms as $cand) {
        if (in_array((int) $cand['id'], $exclude, true)) {
            continue;
        }
        if (isRoomAvailable($cand['id'], $checkIn, $checkOut)) {
            $found[] = $cand;
            $exclude[] = (int) $cand['id'];
            if (count($found) >= $limit) {
                break;
            }
        }
    }
    return $found;
}

/**
 * Check if a room is available for specified check-in and check-out dates
 */
function isRoomAvailable($roomId, $checkIn, $checkOut, $excludeBookingId = null) {
    $pdo = getDBConnection();

    // Check if room is in maintenance
    $stmtR = $pdo->prepare("SELECT status FROM rooms WHERE id = ?");
    $stmtR->execute([$roomId]);
    $roomStatus = $stmtR->fetchColumn();
    if ($roomStatus === 'maintenance') {
        return false;
    }
    
    $sql = "SELECT COUNT(*) FROM bookings 
            WHERE room_id = :room_id 
            AND status IN ('pending', 'confirmed', 'checked_in')
            AND (check_in < :check_out AND check_out > :check_in)";
            
    if ($excludeBookingId) {
        $sql .= " AND id != :exclude_id";
    }
    
    $stmt = $pdo->prepare($sql);
    $params = [
        ':room_id' => $roomId,
        ':check_in' => $checkIn,
        ':check_out' => $checkOut
    ];
    
    if ($excludeBookingId) {
        $params[':exclude_id'] = $excludeBookingId;
    }
    
    $stmt->execute($params);
    return $stmt->fetchColumn() == 0;
}

/**
 * Tìm phòng vật lý khả dụng đầu tiên theo Loại phòng và khoảng ngày lưu trú
 */
function findAvailableRoomForType($roomTypeId, $checkIn, $checkOut, $excludeBookingId = null) {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("SELECT r.*, rt.name as room_type_name FROM rooms r JOIN room_types rt ON r.room_type_id = rt.id WHERE r.room_type_id = ? AND r.status != 'maintenance' ORDER BY r.room_number ASC");
    $stmt->execute([$roomTypeId]);
    $candidateRooms = $stmt->fetchAll();

    foreach ($candidateRooms as $cand) {
        if (isRoomAvailable($cand['id'], $checkIn, $checkOut, $excludeBookingId)) {
            return $cand;
        }
    }
    return null;
}

function getCityList() {
    return [
        'Hà Nội',
        'TP. Hồ Chí Minh',
        'Đà Nẵng',
        'Hải Phòng',
        'TP. Cần Thơ',
        'An Giang',
        'Bà Rịa - Vũng Tàu',
        'Bắc Ninh',
        'Bình Dương',
        'Bình Định',
        'Bình Thuận',
        'Cà Mau',
        'Đắc Lắk',
        'Đồng Nai',
        'Đồng Tháp',
        'Gia Lai',
        'Hà Giang',
        'Hà Tĩnh',
        'Hải Dương',
        'Khánh Hòa',
        'Kiên Giang',
        'Lâm Đồng',
        'Lạng Sơn',
        'Lào Cai',
        'Nam Định',
        'Nghệ An',
        'Ninh Bình',
        'Ninh Thuận',
        'Phú Thọ',
        'Quảng Nam',
        'Quảng Ninh',
        'Quảng Trị',
        'Thanh Hóa',
        'Thừa Thiên Huế'
    ];
}

function ensureCityColumnExists($pdo) {
    try {
        $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        $hasCity = false;

        if ($driver === 'sqlite') {
            $stmt = $pdo->query("PRAGMA table_info(rooms)");
            $columns = $stmt->fetchAll();
            foreach ($columns as $col) {
                if ($col['name'] === 'city') {
                    $hasCity = true;
                    break;
                }
            }
            if (!$hasCity) {
                $pdo->exec("ALTER TABLE rooms ADD COLUMN city TEXT DEFAULT 'TP. Hồ Chí Minh'");
            }
        } else {
            $chk = $pdo->query("SHOW COLUMNS FROM rooms LIKE 'city'")->fetchAll();
            if (empty($chk)) {
                $pdo->exec("ALTER TABLE rooms ADD COLUMN city VARCHAR(100) DEFAULT 'TP. Hồ Chí Minh'");
            }
        }

        ensureRoomTypesExist($pdo);
        ensureCustomerColumnsExist($pdo);
        ensureBookingGroupColumnExists($pdo);
        ensureBookingVoucherColumnsExist($pdo);
    } catch (Exception $e) {
        // Silent fail
    }
}

function ensureCustomerColumnsExist($pdo) {
    try {
        $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        if ($driver === 'sqlite') {
            $stmt = $pdo->query("PRAGMA table_info(customers)");
            $cols = array_column($stmt->fetchAll(), 'name');
            if (!in_array('password', $cols)) {
                $pdo->exec("ALTER TABLE customers ADD COLUMN password TEXT");
            }
            if (!in_array('date_of_birth', $cols, true)) {
                $pdo->exec("ALTER TABLE customers ADD COLUMN date_of_birth DATE");
            }
        } else {
            $chk = $pdo->query("SHOW COLUMNS FROM customers LIKE 'password'")->fetchAll();
            if (empty($chk)) {
                $pdo->exec("ALTER TABLE customers ADD COLUMN password VARCHAR(255)");
            }
            $chk = $pdo->query("SHOW COLUMNS FROM customers LIKE 'date_of_birth'")->fetchAll();
            if (empty($chk)) {
                $pdo->exec("ALTER TABLE customers ADD COLUMN date_of_birth DATE NULL");
            }
        }
    } catch (Exception $e) {
        // Silent fail
    }
}

function ensureCustomerEmailTableExists($pdo) {
    $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    if ($driver === 'sqlite') {
        $pdo->exec("CREATE TABLE IF NOT EXISTS customer_emails (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            customer_id INTEGER NULL,
            recipient_email TEXT NOT NULL,
            subject TEXT NOT NULL,
            body_html TEXT NOT NULL,
            booking_code TEXT NULL,
            sent_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE
        )");
        $pdo->exec("CREATE INDEX IF NOT EXISTS idx_customer_emails_customer_sent ON customer_emails (customer_id, sent_at)");
        return;
    }

    $pdo->exec("CREATE TABLE IF NOT EXISTS customer_emails (
        id INT AUTO_INCREMENT PRIMARY KEY,
        customer_id INT NULL,
        recipient_email VARCHAR(255) NOT NULL,
        subject VARCHAR(255) NOT NULL,
        body_html MEDIUMTEXT NOT NULL,
        booking_code VARCHAR(40) NULL,
        sent_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_customer_emails_customer_sent (customer_id, sent_at),
        CONSTRAINT fk_customer_emails_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE
    )");
}

function ensureCccdImageColumnExists($pdo) {
    try {
        $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        if ($driver === 'sqlite') {
            $stmt = $pdo->query("PRAGMA table_info(customers)");
            $cols = array_column($stmt->fetchAll(), 'name');
            if (!in_array('cccd_image', $cols)) {
                $pdo->exec("ALTER TABLE customers ADD COLUMN cccd_image TEXT");
            }
        } else {
            $chk = $pdo->query("SHOW COLUMNS FROM customers LIKE 'cccd_image'")->fetchAll();
            if (empty($chk)) {
                $pdo->exec("ALTER TABLE customers ADD COLUMN cccd_image VARCHAR(255)");
            }
        }
    } catch (Exception $e) {
        // Silent fail
    }
}

function ensureRoomTypesExist($pdo) {
    try {
        $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        if ($driver === 'sqlite') {
            $stmt = $pdo->query("PRAGMA table_info(room_types)");
            $cols = array_column($stmt->fetchAll(), 'name');
            if (!in_array('image_url', $cols)) {
                $pdo->exec("ALTER TABLE room_types ADD COLUMN image_url TEXT");
            }
            if (!in_array('amenities', $cols)) {
                $pdo->exec("ALTER TABLE room_types ADD COLUMN amenities TEXT");
            }
        } else {
            $chk = $pdo->query("SHOW COLUMNS FROM room_types LIKE 'image_url'")->fetchAll();
            if (empty($chk)) {
                $pdo->exec("ALTER TABLE room_types ADD COLUMN image_url VARCHAR(255)");
            }
            $chk2 = $pdo->query("SHOW COLUMNS FROM room_types LIKE 'amenities'")->fetchAll();
            if (empty($chk2)) {
                $pdo->exec("ALTER TABLE room_types ADD COLUMN amenities TEXT");
            }
        }

        $expectedTypes = [
            1 => [
                'name' => 'Phòng 1 Người (Phòng Đơn Standard)',
                'description' => 'Phòng đơn 1 người tiêu chuẩn thoáng mát, trang bị giường đơn 1.4m, TV 43 inch, điều hòa 2 chiều, minibar và phòng tắm riêng sạch sẽ.',
                'base_price' => 450000,
                'max_guests' => 1,
                'image_url' => 'https://images.unsplash.com/photo-1631049307264-da0ec9d70304?w=600',
                'amenities' => 'Wifi tốc độ cao, Điều hòa 2 chiều, TV 43 inch, Minibar, Máy sấy tóc, Khăn tắm & Đồ cá nhân'
            ],
            2 => [
                'name' => 'Phòng 2 Người (Phòng Đôi Superior)',
                'description' => 'Phòng đôi 2 người sang trọng với 1 giường đôi 1.8m hoặc 2 giường đơn 1.2m, ban công thoáng mát ngắm cảnh, đầy đủ tiện nghi.',
                'base_price' => 750000,
                'max_guests' => 2,
                'image_url' => 'https://images.unsplash.com/photo-1590490360182-c33d57733427?w=600',
                'amenities' => 'Ban công lớn, Giường đôi 1.8m, TV 50 inch, Điều hòa, Minibar, Cà phê & Trà miễn phí'
            ],
            3 => [
                'name' => 'Phòng 3 Người (Phòng Triple Sang Trọng)',
                'description' => 'Phòng 3 người thoáng đãng gồm 1 giường đôi lớn và 1 giường đơn, thích hợp cho nhóm 3 bạn thân hoặc gia đình nhỏ.',
                'base_price' => 950000,
                'max_guests' => 3,
                'image_url' => 'https://images.unsplash.com/photo-1566665797739-1674de7a421a?w=600',
                'amenities' => '1 Giường đôi + 1 Giường đơn, TV 50 inch, Điều hòa 2 chiều, Minibar, Bình siêu tốc'
            ],
            4 => [
                'name' => 'Phòng 4 Người (Phòng Deluxe Gia Đình)',
                'description' => 'Phòng gia đình 4 người rộng rãi gồm 2 giường đôi lớn (1.6m x 2m), trang thiết bị sinh hoạt hiện đại, ban công rộng.',
                'base_price' => 1200000,
                'max_guests' => 4,
                'image_url' => 'https://images.unsplash.com/photo-1582719478250-c89cae4dc85b?w=600',
                'amenities' => '2 Giường đôi lớn, Sofa tiếp khách, TV 55 inch Smart, Tủ lạnh lớn, Phòng tắm rộng'
            ],
            5 => [
                'name' => 'Phòng 6 Người (Phòng Executive Tập Thể)',
                'description' => 'Phòng tập thể cho 6 người rộng rãi với 3 giường đôi hoặc hệ thống giường tầng cao cấp, không gian sinh hoạt chung thoải mái.',
                'base_price' => 1800000,
                'max_guests' => 6,
                'image_url' => 'https://images.unsplash.com/photo-1598928506311-c55ded91a20c?w=600',
                'amenities' => '3 Giường đôi rộng rãi, Bàn sinh hoạt chung, Smart TV 65 inch, 2 Phòng tắm riêng, Tủ lạnh'
            ],
            6 => [
                'name' => 'Phòng VIP Suite Thượng Hạng',
                'description' => 'Phòng VIP Suite đẳng cấp thượng hạng với góc nhìn Panorama 180 độ, phòng khách riêng biệt, bồn tắm Jacuzzi ngâm thư giãn.',
                'base_price' => 2500000,
                'max_guests' => 2,
                'image_url' => 'https://images.unsplash.com/photo-1578683010236-d716f9a3f461?w=600',
                'amenities' => 'Kính Panorama 180°, Bồn tắm Jacuzzi, Phòng khách riêng, Trái cây tươi & Rượu Vang, TV 65 inch'
            ]
        ];

        foreach ($expectedTypes as $id => $type) {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM room_types WHERE id = ?");
            $stmt->execute([$id]);
            if ($stmt->fetchColumn() > 0) {
                $upd = $pdo->prepare("UPDATE room_types SET name = ?, description = ?, base_price = ?, max_guests = ?, image_url = ?, amenities = ? WHERE id = ?");
                $upd->execute([$type['name'], $type['description'], $type['base_price'], $type['max_guests'], $type['image_url'], $type['amenities'], $id]);
            } else {
                $ins = $pdo->prepare("INSERT INTO room_types (id, name, description, base_price, max_guests, image_url, amenities) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $ins->execute([$id, $type['name'], $type['description'], $type['base_price'], $type['max_guests'], $type['image_url'], $type['amenities']]);
            }
        }
    } catch (Exception $e) {
        // Silent fail
    }
}

/**
 * Get all available rooms for date range and capacity filter
 */
function getAvailableRooms($checkIn, $checkOut, $guests = 1, $roomTypeId = null, $city = null, $priceRange = 'all') {
    $pdo = getDBConnection();
    ensureCityColumnExists($pdo);
    
    $sql = "SELECT r.*, rt.name as room_type_name, rt.description as room_type_desc 
            FROM rooms r 
            JOIN room_types rt ON r.room_type_id = rt.id 
            WHERE 1=1 
            AND r.status != 'maintenance'";
            
    $params = [];
    if ($guests > 0) {
        $sql .= " AND r.max_occupancy >= :guests";
        $params[':guests'] = $guests;
    }

    if ($roomTypeId) {
        $sql .= " AND r.room_type_id = :room_type_id";
        $params[':room_type_id'] = $roomTypeId;
    }

    if (!empty($city) && $city !== 'all' && $city !== 'Tất cả chi nhánh') {
        $sql .= " AND r.city = :city";
        $params[':city'] = $city;
    }

    if ($priceRange === 'under_500') {
        $sql .= " AND r.price_per_night < 500000";
    } elseif ($priceRange === '500_1000') {
        $sql .= " AND r.price_per_night >= 500000 AND r.price_per_night <= 1000000";
    } elseif ($priceRange === '1000_2000') {
        $sql .= " AND r.price_per_night > 1000000 AND r.price_per_night <= 2000000";
    } elseif ($priceRange === 'over_2000') {
        $sql .= " AND r.price_per_night > 2000000";
    }

    $sql .= " ORDER BY r.room_number ASC";
    
    $stmt = $pdo->prepare($sql);
    
    $stmt->execute($params);
    $allRooms = $stmt->fetchAll();
    
    $availableRooms = [];
    foreach ($allRooms as $room) {
        if (isRoomAvailable($room['id'], $checkIn, $checkOut)) {
            $availableRooms[] = $room;
        }
    }
    
    return $availableRooms;
}

/**
 * Tính số đêm và tiền khi trả phòng (hỗ trợ trả trước ngày dự kiến).
 * @return array{ok: bool, message?: string, check_out?: string, total_nights?: int, total_amount?: float, is_early?: bool, price_per_night?: float}
 */
function calculateCheckoutBilling($checkIn, $scheduledCheckOut, $actualCheckOut, $pricePerNight, $bookedDiscountAmount = 0) {
    $checkInTs = strtotime($checkIn);
    $scheduledTs = strtotime($scheduledCheckOut);
    $actualTs = strtotime($actualCheckOut);

    if ($actualTs === false || $checkInTs === false || $scheduledTs === false) {
        return ['ok' => false, 'message' => 'Ngày trả phòng không hợp lệ.'];
    }
    if ($actualTs < $checkInTs) {
        return ['ok' => false, 'message' => 'Ngày trả phòng không thể trước ngày nhận phòng.'];
    }
    if ($actualTs > $scheduledTs) {
        return ['ok' => false, 'message' => 'Ngày trả phòng thực tế không thể sau ngày trả đã đặt. Liên hệ lễ tân để gia hạn.'];
    }

    $todayTs = strtotime(date('Y-m-d'));
    if ($actualTs > $todayTs) {
        return ['ok' => false, 'message' => 'Không thể check-out cho ngày trong tương lai.'];
    }

    $actualDate = date('Y-m-d', $actualTs);
    $nights = calculateNights($checkIn, $actualDate);
    $pricePerNight = (float) $pricePerNight;
    $grossAmount = $nights * $pricePerNight;
    $scheduledNights = calculateNights($checkIn, $scheduledCheckOut);
    $scheduledGrossAmount = $scheduledNights * $pricePerNight;
    $discountRate = $scheduledGrossAmount > 0
        ? max(0, min(1, (float) $bookedDiscountAmount / $scheduledGrossAmount))
        : 0;
    $discountAmount = round($grossAmount * $discountRate, 2);
    $totalAmount = $grossAmount - $discountAmount;

    return [
        'ok' => true,
        'check_out' => $actualDate,
        'total_nights' => $nights,
        'total_amount' => $totalAmount,
        'discount_amount' => $discountAmount,
        'is_early' => $actualTs < $scheduledTs,
        'price_per_night' => $pricePerNight,
    ];
}

/**
 * Khách check-in trực tuyến (confirmed -> checked_in).
 * @return array{ok: bool, message: string, booking_code?: string}
 */
function performBookingCheckIn($pdo, $bookingId) {
    $stmtB = $pdo->prepare("SELECT * FROM bookings WHERE id = ?");
    $stmtB->execute([$bookingId]);
    $booking = $stmtB->fetch();

    if (!$booking) {
        return ['ok' => false, 'message' => 'Không tìm thấy đơn đặt phòng.'];
    }
    if ($booking['status'] !== 'confirmed') {
        return ['ok' => false, 'message' => 'Chỉ có thể check-in khi đơn đã được xác nhận.'];
    }

    $today = date('Y-m-d');
    if ($today < $booking['check_in']) {
        return ['ok' => false, 'message' => 'Chưa đến ngày nhận phòng (' . date('d/m/Y', strtotime($booking['check_in'])) . ').'];
    }

    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("UPDATE bookings SET status = 'checked_in' WHERE id = ? AND status = 'confirmed'");
        $stmt->execute([$bookingId]);
        if ($stmt->rowCount() === 0) {
            $pdo->rollBack();
            return ['ok' => false, 'message' => 'Không thể check-in. Trạng thái đơn đã thay đổi.'];
        }
        $stmtRoom = $pdo->prepare("UPDATE rooms SET status = 'occupied' WHERE id = ?");
        $stmtRoom->execute([$booking['room_id']]);
        $pdo->commit();
        return [
            'ok' => true,
            'message' => 'Check-in thành công. Quý khách có thể trả phòng trước hạn khi rời đi.',
            'booking_code' => $booking['booking_code'],
        ];
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['ok' => false, 'message' => 'Không thể hoàn tất check-in. Vui lòng liên hệ lễ tân.'];
    }
}

/**
 * Execute check-out: booking -> checked_out, room -> available, record payment.
 * @param string|null $actualCheckOutDate Ngày trả phòng thực tế (Y-m-d); mặc định hôm nay — dùng cho trả trước hạn.
 * @return array{ok: bool, message: string, booking_code?: string, is_early?: bool, total_amount?: float}
 */
function performBookingCheckout($pdo, $bookingId, $paymentMethod, $paymentNotes = 'Thanh toán hoàn tất khi check-out', $actualCheckOutDate = null) {
    $stmtB = $pdo->prepare("
        SELECT b.*, r.price_per_night, r.room_number, rt.name AS room_type,
               c.fullname AS customer_name, c.email AS customer_email
        FROM bookings b
        JOIN rooms r ON b.room_id = r.id
        JOIN room_types rt ON r.room_type_id = rt.id
        JOIN customers c ON b.customer_id = c.id
        WHERE b.id = ?
    ");
    $stmtB->execute([$bookingId]);
    $booking = $stmtB->fetch();

    if (!$booking) {
        return ['ok' => false, 'message' => 'Không tìm thấy đơn đặt phòng.'];
    }
    if ($booking['status'] !== 'checked_in') {
        return ['ok' => false, 'message' => 'Chỉ có thể check-out khi đơn đang ở trạng thái "Đang ở (Checked-in)". Hãy check-in trước.'];
    }

    $actualCheckOutDate = $actualCheckOutDate ?: date('Y-m-d');
    $billing = calculateCheckoutBilling(
        $booking['check_in'],
        $booking['check_out'],
        $actualCheckOutDate,
        $booking['price_per_night'],
        $booking['discount_amount'] ?? 0
    );
    if (!$billing['ok']) {
        return ['ok' => false, 'message' => $billing['message']];
    }

    $paymentMethod = trim($paymentMethod) !== '' ? $paymentMethod : 'Cash';
    $payAmount = $billing['total_amount'];
    if ($billing['is_early']) {
        $paymentNotes .= ' | Trả phòng trước hạn (dự kiến ' . date('d/m/Y', strtotime($booking['check_out'])) . ')';
    }

    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("UPDATE bookings SET status = 'checked_out', check_out = ?, total_nights = ?, total_amount = ?, discount_amount = ? WHERE id = ? AND status = 'checked_in'");
        $stmt->execute([
            $billing['check_out'],
            $billing['total_nights'],
            $payAmount,
            $billing['discount_amount'],
            $bookingId,
        ]);
        if ($stmt->rowCount() === 0) {
            $pdo->rollBack();
            return ['ok' => false, 'message' => 'Đơn đặt phòng đã được xử lý hoặc không còn hợp lệ để check-out.'];
        }
        $stmtRoom = $pdo->prepare("UPDATE rooms SET status = 'available' WHERE id = ?");
        $stmtRoom->execute([$booking['room_id']]);
        $stmtPay = $pdo->prepare("INSERT INTO payments (booking_id, amount, payment_method, notes) VALUES (?, ?, ?, ?)");
        $stmtPay->execute([$bookingId, $payAmount, $paymentMethod, $paymentNotes]);
        $pdo->commit();
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['ok' => false, 'message' => 'Không thể hoàn tất check-out. Vui lòng thử lại hoặc liên hệ lễ tân.'];
    }

    $emailSent = notifyCheckoutThankYouEmail([
        'customer_name' => $booking['customer_name'],
        'customer_email' => $booking['customer_email'],
        'booking_code' => $booking['booking_code'],
        'room_number' => $booking['room_number'],
        'room_type' => $booking['room_type'],
        'check_in' => $booking['check_in'],
        'check_out' => $billing['check_out'],
        'total_nights' => $billing['total_nights'],
        'total_amount' => $payAmount,
        'payment_method' => $paymentMethod,
    ]);

    $msg = 'Check-out thành công. Cảm ơn quý khách!';
    if ($billing['is_early']) {
        $msg .= ' Đã tính lại theo ' . $billing['total_nights'] . ' đêm thực tế (' . formatVND($payAmount) . ').';
    }
    if ($emailSent) {
        $msg .= ' Email cảm ơn đã được gửi tới địa chỉ đã đăng ký.';
    } else {
        $msg .= isValidEmailAddress($booking['customer_email'] ?? '')
            ? ' Email cảm ơn chưa gửi được; bản sao đã lưu tại logs/mail_log.html.'
            : ' Chưa gửi được email cảm ơn vì đơn chưa có địa chỉ email hợp lệ.';
    }

    return [
        'ok' => true,
        'message' => $msg,
        'booking_code' => $booking['booking_code'],
        'is_early' => $billing['is_early'],
        'total_amount' => $payAmount,
        'email_sent' => $emailSent,
    ];
}

/**
 * Xóa khách hàng an toàn và xử lý liên hoàn dữ liệu liên quan:
 * - Giải phóng phòng đang ở về trạng thái 'available' (nếu có đơn checked_in)
 * - Xóa lịch sử thanh toán (payments) của các đơn đặt phòng thuộc khách
 * - Xóa tất cả các đơn đặt phòng (bookings) của khách
 * - Xóa file ảnh CCCD nếu có trên ổ cứng
 * - Xóa bản ghi khách hàng trong bảng customers
 *
 * @param PDO $pdo
 * @param int $customerId
 * @return array{ok: bool, message: string}
 */
function deleteCustomerSafely($pdo, $customerId) {
    $customerId = (int)$customerId;
    if ($customerId <= 0) {
        return ['ok' => false, 'message' => 'Mã khách hàng không hợp lệ.'];
    }

    try {
        $stmtC = $pdo->prepare("SELECT * FROM customers WHERE id = ?");
        $stmtC->execute([$customerId]);
        $customer = $stmtC->fetch();
        if (!$customer) {
            return ['ok' => false, 'message' => 'Khách hàng không tồn tại hoặc đã bị xóa trước đó.'];
        }

        $pdo->beginTransaction();

        // Lấy tất cả các đơn đặt phòng của khách hàng
        $stmtB = $pdo->prepare("SELECT id, room_id, status FROM bookings WHERE customer_id = ?");
        $stmtB->execute([$customerId]);
        $bookings = $stmtB->fetchAll();

        $bookingIds = [];
        $occupiedRoomIds = [];
        foreach ($bookings as $b) {
            $bookingIds[] = (int)$b['id'];
            if ($b['status'] === 'checked_in' && !empty($b['room_id'])) {
                $occupiedRoomIds[] = (int)$b['room_id'];
            }
        }

        // 1. Trả phòng đang ở về 'available'
        if (!empty($occupiedRoomIds)) {
            $occupiedRoomIds = array_values(array_unique($occupiedRoomIds));
            $inRooms = implode(',', array_fill(0, count($occupiedRoomIds), '?'));
            $stmtRelease = $pdo->prepare("UPDATE rooms SET status = 'available' WHERE id IN ($inRooms) AND status = 'occupied'");
            $stmtRelease->execute($occupiedRoomIds);
        }

        // 2. Xóa các bản ghi thanh toán của các đơn này
        if (!empty($bookingIds)) {
            $inBookings = implode(',', array_fill(0, count($bookingIds), '?'));
            $stmtDelPay = $pdo->prepare("DELETE FROM payments WHERE booking_id IN ($inBookings)");
            $stmtDelPay->execute($bookingIds);
        }

        // 3. Xóa các đơn đặt phòng
        $stmtDelBookings = $pdo->prepare("DELETE FROM bookings WHERE customer_id = ?");
        $stmtDelBookings->execute([$customerId]);

        // 4. Xóa khách hàng
        $stmtDelCust = $pdo->prepare("DELETE FROM customers WHERE id = ?");
        $stmtDelCust->execute([$customerId]);

        $pdo->commit();

        // 5. Xóa ảnh CCCD nếu có
        if (!empty($customer['cccd_image'])) {
            $filePath = __DIR__ . '/../' . ltrim($customer['cccd_image'], '/\\');
            if (file_exists($filePath)) {
                @unlink($filePath);
            }
        }

        return [
            'ok' => true,
            'message' => 'Đã xóa vĩnh viễn khách hàng "' . htmlspecialchars($customer['fullname']) . '" cùng toàn bộ dữ liệu liên quan thành công!'
        ];
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['ok' => false, 'message' => 'Lỗi khi xóa khách hàng: ' . $e->getMessage()];
    }
}

/**
 * Verify guest may act on a booking (check-out): logged-in customer or matching phone.
 */
function customerCanActOnBooking(array $bookingRow, $verifyPhone = null) {
    if (isset($_SESSION['customer_id']) && (int) $bookingRow['customer_id'] === (int) $_SESSION['customer_id']) {
        return true;
    }
    if ($verifyPhone !== null && $verifyPhone !== '') {
        $normalizedInput = preg_replace('/\s+/', '', $verifyPhone);
        $normalizedStored = preg_replace('/\s+/', '', $bookingRow['phone'] ?? '');
        return $normalizedInput !== '' && $normalizedInput === $normalizedStored;
    }
    return false;
}

function getBookingStatusBadge($status) {
    switch ($status) {
        case 'pending':
            return '<span class="badge bg-warning text-dark"><i class="fa-solid fa-clock me-1"></i>Chờ xác nhận</span>';
        case 'confirmed':
            return '<span class="badge bg-info text-dark"><i class="fa-solid fa-circle-check me-1"></i>Đã xác nhận</span>';
        case 'checked_in':
            return '<span class="badge bg-primary"><i class="fa-solid fa-key me-1"></i>Đang ở (Checked-in)</span>';
        case 'checked_out':
            return '<span class="badge bg-success"><i class="fa-solid fa-flag-checkered me-1"></i>Đã trả phòng</span>';
        case 'cancelled':
            return '<span class="badge bg-danger"><i class="fa-solid fa-ban me-1"></i>Đã hủy</span>';
        default:
            return '<span class="badge bg-secondary">' . htmlspecialchars($status) . '</span>';
    }
}

function getRoomStatusBadge($status) {
    switch ($status) {
        case 'available':
            return '<span class="badge bg-success"><i class="fa-solid fa-door-open me-1"></i>Trống</span>';
        case 'occupied':
            return '<span class="badge bg-primary"><i class="fa-solid fa-user-lock me-1"></i>Đang có khách</span>';
        case 'maintenance':
            return '<span class="badge bg-danger"><i class="fa-solid fa-screwdriver-wrench me-1"></i>Bảo trì</span>';
        default:
            return '<span class="badge bg-secondary">' . htmlspecialchars($status) . '</span>';
    }
}

/**
 * Ensure finances table exists in active DB connection
 */
function ensureFinanceTableExists($pdo) {
    try {
        $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        if ($driver === 'sqlite') {
            $pdo->exec("CREATE TABLE IF NOT EXISTS finances (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                type TEXT NOT NULL,
                category TEXT NOT NULL,
                amount REAL NOT NULL,
                transaction_date DATE NOT NULL,
                description TEXT,
                reference_code TEXT,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )");
        } else {
            $pdo->exec("CREATE TABLE IF NOT EXISTS finances (
                id INT AUTO_INCREMENT PRIMARY KEY,
                type VARCHAR(10) NOT NULL,
                category VARCHAR(100) NOT NULL,
                amount DECIMAL(12, 2) NOT NULL,
                transaction_date DATE NOT NULL,
                description TEXT,
                reference_code VARCHAR(50),
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )");
        }
    } catch (Exception $e) {
        // Table check silent fail handling
    }
}

/**
 * Auto-sync checked_out bookings into finances table as 'thu'
 */
function syncBookingsToFinance($pdo) {
    ensureFinanceTableExists($pdo);
    $sql = "SELECT b.*, r.room_number FROM bookings b JOIN rooms r ON b.room_id = r.id WHERE b.status = 'checked_out'";
    $stmt = $pdo->query($sql);
    $bookings = $stmt->fetchAll();

    $syncedCount = 0;
    foreach ($bookings as $b) {
        // Check if reference_code already exists
        $chk = $pdo->prepare("SELECT COUNT(*) FROM finances WHERE reference_code = ? AND type = 'thu'");
        $chk->execute([$b['booking_code']]);
        if ($chk->fetchColumn() == 0) {
            $ins = $pdo->prepare("INSERT INTO finances (type, category, amount, transaction_date, description, reference_code) VALUES (?, ?, ?, ?, ?, ?)");
            $ins->execute([
                'thu',
                'Tiền Đặt Phòng',
                $b['total_amount'],
                $b['check_out'],
                "Doanh thu đặt phòng " . $b['room_number'] . " (Đơn " . $b['booking_code'] . ")",
                $b['booking_code']
            ]);
            $syncedCount++;
        }
    }
    return $syncedCount;
}


