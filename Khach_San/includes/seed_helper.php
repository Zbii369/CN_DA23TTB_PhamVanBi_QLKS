<?php
/**
 * Công cụ tạo Dữ Liệu Mẫu cho Hệ Thống Khách Sạn Sài Gòn Star
 * Hỗ trợ cả SQLite và MySQL
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';

function seedSampleData($pdo, $numCustomers = 15, $resetFirst = false) {
    $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    $pdo->beginTransaction();

    try {
        if ($resetFirst) {
            // Xóa dữ liệu cũ của bookings, payments, finances liên quan đến booking và customers
            $pdo->exec("DELETE FROM payments");
            $pdo->exec("DELETE FROM finances WHERE type = 'thu' AND category = 'Tiền Đặt Phòng'");
            $pdo->exec("DELETE FROM bookings");
            $pdo->exec("DELETE FROM customers");
            $pdo->exec("UPDATE rooms SET status = 'available'");
        }

        // Lấy danh sách phòng hiện có
        $stmtRooms = $pdo->query("SELECT r.id, r.room_number, r.price_per_night, rt.id as type_id, rt.name as type_name FROM rooms r JOIN room_types rt ON r.room_type_id = rt.id ORDER BY r.id ASC");
        $allRooms = $stmtRooms->fetchAll();

        if (empty($allRooms)) {
            // Nếu chưa có phòng, khởi tạo lại từ schema hoặc migrate_rooms
            throw new Exception("Chưa có danh mục phòng trong hệ thống. Vui lòng tạo phòng trước.");
        }

        // Danh sách mẫu họ tên khách hàng Việt Nam
        $sampleNames = [
            'Nguyễn Văn An', 'Trần Thị Bích Ngọc', 'Lê Hoàng Nam', 'Phạm Minh Tuấn',
            'Vũ Khánh Linh', 'Đặng Quốc Huy', 'Hoàng Thu Trang', 'Bùi Gia Bảo',
            'Đỗ Hải Yến', 'Hồ Quang Dũng', 'Ngô Mai Phương', 'Dương Anh Khoa',
            'Lý Thanh Hằng', 'Phan Trọng Hiếu', 'Võ Thảo My', 'Trương Minh Khang',
            'Lâm Diệu Hoa', 'Cao Tuấn Kiệt', 'Đoàn Bảo Châu', 'Tô Hoài Nam',
            'Nguyễn Ngọc Hải', 'Biện Thế Hào', 'Phạm Văn Bi', 'Lê Thuỳ Dung',
            'Trịnh Cẩm Tú', 'Hà Đăng Quang', 'Thái Kim Ngân', 'Đinh Hữu Phước'
        ];

        $sampleCities = [
            'Quận 1, TP. Hồ Chí Minh', 'Ba Đình, Hà Nội', 'Hải Châu, Đà Nẵng',
            'Ninh Kiều, Cần Thơ', 'Hồng Bàng, Hải Phòng', 'TP. Nha Trang, Khánh Hòa',
            'TP. Đà Lạt, Lâm Đồng', 'TP. Thủ Dầu Một, Bình Dương', 'TP. Biên Hòa, Đồng Nai',
            'TP. Vũng Tàu, Bà Rịa - Vũng Tàu', 'TP. Buôn Ma Thuột, Đắk Lắk', 'TP. Huế, Thừa Thiên Huế'
        ];

        $paymentMethods = ['Tiền mặt', 'Chuyển khoản Vietcombank', 'Thẻ tín dụng / VISA', 'Ví MoMo', 'VNPay-QR'];

        $defaultPasswordHash = password_hash('123456', PASSWORD_DEFAULT);

        // Tạo khách hàng
        $createdCustomers = [];
        $totalToCreate = min($numCustomers, count($sampleNames));

        shuffle($sampleNames);

        for ($i = 0; $i < $totalToCreate; $i++) {
            $name = $sampleNames[$i];
            
            // Tạo số điện thoại ngẫu nhiên không trùng
            $prefix = ['090', '091', '098', '097', '093', '086', '089', '077', '038', '035'][array_rand(['090', '091', '098', '097', '093', '086', '089', '077', '038', '035'])];
            $phone = $prefix . rand(1000000, 9999999);

            // Kiểm tra số điện thoại có bị trùng trong DB không
            $chk = $pdo->prepare("SELECT id FROM customers WHERE phone = ?");
            $chk->execute([$phone]);
            if ($chk->fetch()) {
                $phone = $prefix . rand(1000000, 9999999);
            }

            // Tạo email từ tên không dấu
            $slug = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $name)));
            $email = $slug . rand(10, 99) . '@gmail.com';

            // Tạo CCCD giả lập 12 số
            $cccd = '0' . rand(10, 95) . '0' . rand(80, 99) . str_pad((string)rand(100000, 999999), 6, '0', STR_PAD_LEFT);
            $address = $sampleCities[array_rand($sampleCities)];

            // Tỷ lệ ~50% đã đăng ký tài khoản (có password), ~50% là Khách vãng lai (password = NULL)
            $isRegistered = ($i % 2 === 0);
            $password = $isRegistered ? $defaultPasswordHash : null;

            $stmtInsC = $pdo->prepare("INSERT INTO customers (fullname, phone, email, identity_card, address, password, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $createdAt = date('Y-m-d H:i:s', strtotime('-' . rand(5, 60) . ' days'));
            $stmtInsC->execute([$name, $phone, $email, $cccd, $address, $password, $createdAt]);
            
            $customerId = $pdo->lastInsertId();
            $createdCustomers[] = [
                'id' => $customerId,
                'name' => $name,
                'is_registered' => $isRegistered,
            ];
        }

        // Tạo đơn đặt phòng phong phú
        // Trạng thái: pending (chờ duyệt), confirmed (đã duyệt), checked_in (đang ở), checked_out (đã trả), cancelled (đã hủy)
        $statuses = [
            'checked_out', 'checked_out', 'checked_out', 'checked_out', // nhiều đơn đã hoàn tất để có doanh thu
            'checked_in', 'checked_in',                                 // một số đơn đang ở để phòng occupied
            'confirmed', 'confirmed',                                   // đơn sắp đến
            'pending', 'pending',                                       // đơn chờ lễ tân xác nhận
            'cancelled'                                                 // đơn hủy
        ];

        $occupiedRoomIds = [];
        $totalBookingsCreated = 0;
        $totalRevenueCreated = 0;

        foreach ($createdCustomers as $cust) {
            // Mỗi khách hàng có từ 1 đến 3 đơn đặt phòng
            $bookingCount = rand(1, 3);

            for ($b = 0; $b < $bookingCount; $b++) {
                $status = $statuses[array_rand($statuses)];
                $room = $allRooms[array_rand($allRooms)];
                $roomId = $room['id'];

                // Tránh gán cùng 1 phòng cho 2 khách đang ở cùng lúc
                if ($status === 'checked_in') {
                    if (in_array($roomId, $occupiedRoomIds, true)) {
                        $availableForCheckIn = array_filter($allRooms, function ($rm) use ($occupiedRoomIds) {
                            return !in_array($rm['id'], $occupiedRoomIds, true);
                        });
                        if (!empty($availableForCheckIn)) {
                            $chosen = $availableForCheckIn[array_rand($availableForCheckIn)];
                            $room = $chosen;
                            $roomId = $room['id'];
                        } else {
                            $status = 'checked_out';
                        }
                    }
                }

                $nights = rand(1, 4);
                $pricePerNight = (float)$room['price_per_night'];
                $totalAmount = $nights * $pricePerNight;

                // Tính ngày nhận và trả phòng dựa trên trạng thái
                if ($status === 'checked_out') {
                    $daysAgo = rand(3, 45);
                    $checkIn = date('Y-m-d', strtotime("-{$daysAgo} days"));
                    $checkOut = date('Y-m-d', strtotime("{$checkIn} +{$nights} days"));
                    $createdAt = date('Y-m-d H:i:s', strtotime("{$checkIn} -2 days"));
                } elseif ($status === 'checked_in') {
                    $checkIn = date('Y-m-d', strtotime('-' . rand(0, 1) . ' days'));
                    $checkOut = date('Y-m-d', strtotime("+{$nights} days"));
                    $createdAt = date('Y-m-d H:i:s', strtotime("{$checkIn} -1 days"));
                    $occupiedRoomIds[] = $roomId;
                } elseif ($status === 'confirmed') {
                    $daysAhead = rand(1, 14);
                    $checkIn = date('Y-m-d', strtotime("+{$daysAhead} days"));
                    $checkOut = date('Y-m-d', strtotime("{$checkIn} +{$nights} days"));
                    $createdAt = date('Y-m-d H:i:s', strtotime('-' . rand(1, 5) . ' days'));
                } elseif ($status === 'pending') {
                    $daysAhead = rand(2, 20);
                    $checkIn = date('Y-m-d', strtotime("+{$daysAhead} days"));
                    $checkOut = date('Y-m-d', strtotime("{$checkIn} +{$nights} days"));
                    $createdAt = date('Y-m-d H:i:s', strtotime('-' . rand(1, 12) . ' hours'));
                } else { // cancelled
                    $daysAgo = rand(5, 30);
                    $checkIn = date('Y-m-d', strtotime("-{$daysAgo} days"));
                    $checkOut = date('Y-m-d', strtotime("{$checkIn} +{$nights} days"));
                    $createdAt = date('Y-m-d H:i:s', strtotime("{$checkIn} -3 days"));
                }

                $bookingCode = 'BK-' . strtoupper(substr(md5(uniqid((string)rand(), true)), 0, 6));
                $sampleNotes = [
                    'Khách yêu cầu phòng yên tĩnh tầng cao',
                    'Cần chuẩn bị thêm 1 bộ gối và khăn tắm',
                    'Khách check-in muộn sau 19h tối',
                    'Đoàn có kèm 1 trẻ em 5 tuổi',
                    'Khách quen cần phòng view thoáng',
                    'Thanh toán qua chuyển khoản trước khi nhận phòng',
                    ''
                ];
                $notes = $sampleNotes[array_rand($sampleNotes)];

                // Tạo bản ghi booking
                $stmtInsB = $pdo->prepare("INSERT INTO bookings (booking_code, customer_id, room_id, check_in, check_out, total_nights, total_amount, status, notes, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmtInsB->execute([$bookingCode, $cust['id'], $roomId, $checkIn, $checkOut, $nights, $totalAmount, $status, $notes, $createdAt]);
                $bookingId = $pdo->lastInsertId();
                $totalBookingsCreated++;

                // Nếu đơn checked_out: tạo bản ghi payments & finances
                if ($status === 'checked_out') {
                    $payMethod = $paymentMethods[array_rand($paymentMethods)];
                    $payDate = date('Y-m-d H:i:s', strtotime($checkOut . ' ' . rand(10, 14) . ':' . rand(10, 59) . ':00'));
                    
                    $stmtInsPay = $pdo->prepare("INSERT INTO payments (booking_id, amount, payment_method, payment_date, notes) VALUES (?, ?, ?, ?, ?)");
                    $stmtInsPay->execute([$bookingId, $totalAmount, $payMethod, $payDate, 'Thanh toán hoàn tất khi check-out']);

                    // Ghi vào finances nếu chưa có
                    $stmtFin = $pdo->prepare("INSERT INTO finances (type, category, amount, transaction_date, description, reference_code, created_at) VALUES ('thu', 'Tiền Đặt Phòng', ?, ?, ?, ?, ?)");
                    $stmtFin->execute([$totalAmount, substr($payDate, 0, 10), "Doanh thu phòng {$room['room_number']} - {$cust['name']}", $bookingCode, $payDate]);

                    $totalRevenueCreated += $totalAmount;
                }
            }
        }

        // Cập nhật trạng thái các phòng đang có khách ở
        if (!empty($occupiedRoomIds)) {
            $uniqueOcc = array_unique($occupiedRoomIds);
            $inClause = implode(',', array_fill(0, count($uniqueOcc), '?'));
            $stmtUpdRooms = $pdo->prepare("UPDATE rooms SET status = 'occupied' WHERE id IN ($inClause)");
            $stmtUpdRooms->execute($uniqueOcc);
        }

        $pdo->commit();

        return [
            'ok' => true,
            'customers_count' => count($createdCustomers),
            'bookings_count' => $totalBookingsCreated,
            'occupied_rooms_count' => count(array_unique($occupiedRoomIds)),
            'revenue_added' => $totalRevenueCreated
        ];
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return [
            'ok' => false,
            'message' => $e->getMessage()
        ];
    }
}
