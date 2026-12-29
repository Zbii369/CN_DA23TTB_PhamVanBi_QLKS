<?php
// Script to migrate rooms, room_types, and bookings cleanly for both SQLite and MySQL

require_once __DIR__ . '/config/database.php';

function runMigrationOnConnection($pdo, $name) {
    echo "=== RUNNING MIGRATION ON {$name} ===\n";
    $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);

    // 1. Ensure tables exist
    if ($driver === 'sqlite') {
        $pdo->exec("CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT NOT NULL UNIQUE,
            password TEXT NOT NULL,
            fullname TEXT NOT NULL,
            role TEXT DEFAULT 'staff',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");
        $pdo->exec("CREATE TABLE IF NOT EXISTS room_types (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            description TEXT,
            base_price REAL NOT NULL,
            max_guests INTEGER DEFAULT 2,
            image_url TEXT,
            amenities TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");
        $pdo->exec("CREATE TABLE IF NOT EXISTS rooms (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            room_number TEXT NOT NULL UNIQUE,
            room_type_id INTEGER NOT NULL,
            price_per_night REAL NOT NULL,
            max_occupancy INTEGER NOT NULL DEFAULT 2,
            status TEXT DEFAULT 'available',
            image_url TEXT DEFAULT 'assets/images/room-default.jpg',
            amenities TEXT,
            description TEXT,
            city TEXT DEFAULT 'TP. Hồ Chí Minh',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");
        $pdo->exec("CREATE TABLE IF NOT EXISTS customers (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            fullname TEXT NOT NULL,
            phone TEXT NOT NULL UNIQUE,
            email TEXT,
            identity_card TEXT,
            address TEXT,
            password TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");
        $pdo->exec("CREATE TABLE IF NOT EXISTS bookings (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            booking_code TEXT NOT NULL UNIQUE,
            customer_id INTEGER NOT NULL,
            room_id INTEGER NOT NULL,
            check_in DATE NOT NULL,
            check_out DATE NOT NULL,
            total_nights INTEGER NOT NULL,
            total_amount REAL NOT NULL,
            status TEXT DEFAULT 'pending',
            notes TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");
        $pdo->exec("CREATE TABLE IF NOT EXISTS payments (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            booking_id INTEGER NOT NULL,
            amount REAL NOT NULL,
            payment_method TEXT DEFAULT 'Tiền mặt',
            payment_date DATETIME DEFAULT CURRENT_TIMESTAMP,
            notes TEXT
        )");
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
        $pdo->exec("CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            fullname VARCHAR(100) NOT NULL,
            role VARCHAR(20) DEFAULT 'staff',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");
        $pdo->exec("CREATE TABLE IF NOT EXISTS room_types (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            description TEXT,
            base_price DECIMAL(12, 2) NOT NULL,
            max_guests INT DEFAULT 2,
            image_url VARCHAR(255),
            amenities TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");
        $pdo->exec("CREATE TABLE IF NOT EXISTS rooms (
            id INT AUTO_INCREMENT PRIMARY KEY,
            room_number VARCHAR(20) NOT NULL UNIQUE,
            room_type_id INT NOT NULL,
            price_per_night DECIMAL(12, 2) NOT NULL,
            max_occupancy INT NOT NULL DEFAULT 2,
            status VARCHAR(20) DEFAULT 'available',
            image_url VARCHAR(255) DEFAULT 'assets/images/room-default.jpg',
            amenities TEXT,
            description TEXT,
            city VARCHAR(100) DEFAULT 'TP. Hồ Chí Minh',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");
        $pdo->exec("CREATE TABLE IF NOT EXISTS customers (
            id INT AUTO_INCREMENT PRIMARY KEY,
            fullname VARCHAR(100) NOT NULL,
            phone VARCHAR(20) NOT NULL UNIQUE,
            email VARCHAR(100),
            identity_card VARCHAR(30),
            address VARCHAR(255),
            password VARCHAR(255),
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");
        $pdo->exec("CREATE TABLE IF NOT EXISTS bookings (
            id INT AUTO_INCREMENT PRIMARY KEY,
            booking_code VARCHAR(20) NOT NULL UNIQUE,
            customer_id INT NOT NULL,
            room_id INT NOT NULL,
            check_in DATE NOT NULL,
            check_out DATE NOT NULL,
            total_nights INT NOT NULL,
            total_amount DECIMAL(12, 2) NOT NULL,
            status VARCHAR(20) DEFAULT 'pending',
            notes TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");
        $pdo->exec("CREATE TABLE IF NOT EXISTS payments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            booking_id INT NOT NULL,
            amount DECIMAL(12, 2) NOT NULL,
            payment_method VARCHAR(50) DEFAULT 'Tiền mặt',
            payment_date DATETIME DEFAULT CURRENT_TIMESTAMP,
            notes TEXT
        )");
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

    // 2. Ensure default users exist
    $passHash = password_hash('admin123', PASSWORD_DEFAULT);
    $userCount = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    if ($userCount == 0) {
        $stmtU = $pdo->prepare("INSERT INTO users (username, password, fullname, role) VALUES (?, ?, ?, ?)");
        $stmtU->execute(['admin', $passHash, 'Quản trị viên', 'admin']);
        $stmtU->execute(['nhanvien', $passHash, 'Nhân viên Tiếp tân', 'staff']);
        echo "Created default users.\n";
    }

    // 3. Ensure Room Types (1 -> 6)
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
    echo "Room types 1-6 synchronized.\n";

    // 4. Clean and seed 40 standard rooms
    $roomsList = [
        // Tầng 1: Type 1 (101 - 108)
        ['room_number' => '101', 'room_type_id' => 1, 'price_per_night' => 450000, 'max_occupancy' => 1, 'description' => 'Phòng đơn tiêu chuẩn thoáng mát, tầng 1 hướng vườn xanh mát, tiện nghi đầy đủ.', 'amenities' => 'Wifi tốc độ cao, Điều hòa, Smart TV, Minibar, Máy sấy tóc, Nước suối miễn phí', 'image_url' => 'https://images.unsplash.com/photo-1631049307264-da0ec9d70304?w=600'],
        ['room_number' => '102', 'room_type_id' => 1, 'price_per_night' => 450000, 'max_occupancy' => 1, 'description' => 'Phòng đơn yên tĩnh, tầng 1 gần sảnh lễ tân, thích hợp khách công tác 1 mình.', 'amenities' => 'Wifi tốc độ cao, Điều hòa, Smart TV, Bàn làm việc, Minibar, Bình siêu tốc', 'image_url' => 'https://images.unsplash.com/photo-1631049307264-da0ec9d70304?w=600'],
        ['room_number' => '103', 'room_type_id' => 1, 'price_per_night' => 450000, 'max_occupancy' => 1, 'description' => 'Phòng đơn hiện đại, giường nệm cao cấp êm ái, cửa sổ đón ánh sáng tự nhiên.', 'amenities' => 'Wifi tốc độ cao, Điều hòa, Smart TV, Minibar, Khăn tắm & Đồ cá nhân', 'image_url' => 'https://images.unsplash.com/photo-1631049307264-da0ec9d70304?w=600'],
        ['room_number' => '104', 'room_type_id' => 1, 'price_per_night' => 450000, 'max_occupancy' => 1, 'description' => 'Phòng đơn ấm cúng, thiết kế trang nhã, không gian nghỉ ngơi thư giãn.', 'amenities' => 'Wifi tốc độ cao, Điều hòa, Smart TV, Minibar, Máy sấy tóc', 'image_url' => 'https://images.unsplash.com/photo-1631049307264-da0ec9d70304?w=600'],
        ['room_number' => '105', 'room_type_id' => 1, 'price_per_night' => 450000, 'max_occupancy' => 1, 'description' => 'Phòng đơn tiêu chuẩn cao, góc làm việc yên tĩnh, trà và cà phê miễn phí.', 'amenities' => 'Wifi tốc độ cao, Điều hòa, TV 43 inch, Bàn làm việc, Minibar', 'image_url' => 'https://images.unsplash.com/photo-1631049307264-da0ec9d70304?w=600'],
        ['room_number' => '106', 'room_type_id' => 1, 'price_per_night' => 450000, 'max_occupancy' => 1, 'description' => 'Phòng đơn thoáng đãng, hệ thống cách âm hiện đại, đảm bảo sự riêng tư tuyệt đối.', 'amenities' => 'Wifi tốc độ cao, Điều hòa, Smart TV, Minibar, Két an toàn', 'image_url' => 'https://images.unsplash.com/photo-1631049307264-da0ec9d70304?w=600'],
        ['room_number' => '107', 'room_type_id' => 1, 'price_per_night' => 450000, 'max_occupancy' => 1, 'description' => 'Phòng đơn tầng 1 thuận tiện đi lại, phòng tắm kính đứng sạch sẽ sang trọng.', 'amenities' => 'Wifi tốc độ cao, Điều hòa, Smart TV, Minibar, Đồ dùng cá nhân', 'image_url' => 'https://images.unsplash.com/photo-1631049307264-da0ec9d70304?w=600'],
        ['room_number' => '108', 'room_type_id' => 1, 'price_per_night' => 450000, 'max_occupancy' => 1, 'description' => 'Phòng đơn tiêu chuẩn, đầy đủ nội thất cao cấp cho trải nghiệm nghỉ dưỡng hoàn hảo.', 'amenities' => 'Wifi tốc độ cao, Điều hòa, Smart TV, Minibar, Bình siêu tốc', 'image_url' => 'https://images.unsplash.com/photo-1631049307264-da0ec9d70304?w=600'],

        // Tầng 2: Type 2 (201 - 208)
        ['room_number' => '201', 'room_type_id' => 2, 'price_per_night' => 750000, 'max_occupancy' => 2, 'description' => 'Phòng đôi sang trọng tầng 2 với ban công thoáng mát ngắm phố, 1 giường King-size 1.8m.', 'amenities' => 'Ban công ngắm phố, Giường đôi 1.8m, Smart TV 50 inch, Điều hòa, Minibar, Trà & Cà phê', 'image_url' => 'https://images.unsplash.com/photo-1590490360182-c33d57733427?w=600'],
        ['room_number' => '202', 'room_type_id' => 2, 'price_per_night' => 750000, 'max_occupancy' => 2, 'description' => 'Phòng đôi 2 người thiết kế lãng mạn, view vườn nội khu, trang thiết bị đồng bộ.', 'amenities' => 'View vườn xanh, Giường đôi 1.8m, Smart TV 50 inch, Điều hòa 2 chiều, Minibar, Máy sấy tóc', 'image_url' => 'https://images.unsplash.com/photo-1590490360182-c33d57733427?w=600'],
        ['room_number' => '203', 'room_type_id' => 2, 'price_per_night' => 750000, 'max_occupancy' => 2, 'description' => 'Phòng Superior trang bị 2 giường đơn 1.2m riêng biệt, rất thích hợp cho đôi bạn bè công tác.', 'amenities' => '2 Giường đơn 1.2m, Smart TV 50 inch, Điều hòa, Minibar, Bàn làm việc, Wifi tốc độ cao', 'image_url' => 'https://images.unsplash.com/photo-1590490360182-c33d57733427?w=600'],
        ['room_number' => '204', 'room_type_id' => 2, 'price_per_night' => 750000, 'max_occupancy' => 2, 'description' => 'Phòng đôi Superior tầng 2 view hồ bơi mát mẻ, ban công hóng gió thư thái.', 'amenities' => 'Ban công view hồ bơi, Giường đôi 1.8m, Điều hòa, TV 50 inch, Minibar cao cấp', 'image_url' => 'https://images.unsplash.com/photo-1590490360182-c33d57733427?w=600'],
        ['room_number' => '205', 'room_type_id' => 2, 'price_per_night' => 750000, 'max_occupancy' => 2, 'description' => 'Phòng đôi phong cách hiện đại tối giản, không gian nghỉ ngơi thư giãn lý tưởng.', 'amenities' => 'Giường đôi 1.8m, Smart TV 50 inch, Điều hòa, Minibar, Tủ lạnh mini, Két an toàn', 'image_url' => 'https://images.unsplash.com/photo-1590490360182-c33d57733427?w=600'],
        ['room_number' => '206', 'room_type_id' => 2, 'price_per_night' => 750000, 'max_occupancy' => 2, 'description' => 'Phòng đôi có góc sofa trà bánh thư giãn, ban công đón nắng mai.', 'amenities' => 'Sofa thư giãn, Ban công rộng, Giường đôi 1.8m, Smart TV, Điều hòa, Máy sấy tóc', 'image_url' => 'https://images.unsplash.com/photo-1590490360182-c33d57733427?w=600'],
        ['room_number' => '207', 'room_type_id' => 2, 'price_per_night' => 750000, 'max_occupancy' => 2, 'description' => 'Phòng đôi Superior ấm cúng với phòng tắm kính vách đứng, tiện nghi cao cấp.', 'amenities' => 'Phòng tắm đứng sang trọng, Giường đôi 1.8m, Smart TV 50 inch, Điều hòa, Minibar', 'image_url' => 'https://images.unsplash.com/photo-1590490360182-c33d57733427?w=600'],
        ['room_number' => '208', 'room_type_id' => 2, 'price_per_night' => 750000, 'max_occupancy' => 2, 'description' => 'Phòng đôi Superior tầng 2 yên tĩnh, giường nệm êm ái, hỗ trợ giấc ngủ ngon.', 'amenities' => 'Cách âm cao cấp, Giường đôi 1.8m, Smart TV 50 inch, Điều hòa, Minibar', 'image_url' => 'https://images.unsplash.com/photo-1590490360182-c33d57733427?w=600'],

        // Tầng 3: Type 3 (301 - 308)
        ['room_number' => '301', 'room_type_id' => 3, 'price_per_night' => 950000, 'max_occupancy' => 3, 'description' => 'Phòng 3 người thoáng đãng gồm 1 giường đôi 1.6m và 1 giường đơn 1.2m, thích hợp gia đình nhỏ.', 'amenities' => '1 Giường đôi + 1 Giường đơn, Smart TV 50 inch, Điều hòa 2 chiều, Minibar, Bình siêu tốc', 'image_url' => 'https://images.unsplash.com/photo-1566665797739-1674de7a421a?w=600'],
        ['room_number' => '302', 'room_type_id' => 3, 'price_per_night' => 950000, 'max_occupancy' => 3, 'description' => 'Phòng 3 người có ban công rộng ngắm phố, bố trí 3 giường đơn riêng biệt tiện lợi.', 'amenities' => '3 Giường đơn riêng biệt, Ban công ngắm cảnh, Smart TV 50 inch, Điều hòa, Minibar', 'image_url' => 'https://images.unsplash.com/photo-1566665797739-1674de7a421a?w=600'],
        ['room_number' => '303', 'room_type_id' => 3, 'price_per_night' => 950000, 'max_occupancy' => 3, 'description' => 'Phòng Triple sang trọng tầng 3 với không gian sinh hoạt rộng 35m2, đầy đủ tiện nghi.', 'amenities' => '1 Giường đôi + 1 Giường đơn, Bàn trà, Smart TV 50 inch, Điều hòa, Máy sấy tóc', 'image_url' => 'https://images.unsplash.com/photo-1566665797739-1674de7a421a?w=600'],
        ['room_number' => '304', 'room_type_id' => 3, 'price_per_night' => 950000, 'max_occupancy' => 3, 'description' => 'Phòng 3 người có sofa tiếp khách, tủ quần áo lớn, phòng tắm rộng rãi sạch sẽ.', 'amenities' => 'Sofa tiếp khách, 1 Giường đôi + 1 Giường đơn, Smart TV, Điều hòa, Minibar', 'image_url' => 'https://images.unsplash.com/photo-1566665797739-1674de7a421a?w=600'],
        ['room_number' => '305', 'room_type_id' => 3, 'price_per_night' => 950000, 'max_occupancy' => 3, 'description' => 'Phòng Triple hướng đông đón bình minh, không gian sáng sủa và tràn ngập sinh khí.', 'amenities' => 'Cửa sổ lớn ngắm bình minh, 1 Giường đôi + 1 Giường đơn, Smart TV, Điều hòa, Minibar', 'image_url' => 'https://images.unsplash.com/photo-1566665797739-1674de7a421a?w=600'],
        ['room_number' => '306', 'room_type_id' => 3, 'price_per_night' => 950000, 'max_occupancy' => 3, 'description' => 'Phòng 3 người trang bị bồn tắm nằm ngâm mình thư giãn sau ngày dài du lịch.', 'amenities' => 'Bồn tắm nằm cao cấp, 1 Giường đôi + 1 Giường đơn, Điều hòa, Smart TV, Minibar', 'image_url' => 'https://images.unsplash.com/photo-1566665797739-1674de7a421a?w=600'],
        ['room_number' => '307', 'room_type_id' => 3, 'price_per_night' => 950000, 'max_occupancy' => 3, 'description' => 'Phòng Triple tầng 3 view thoáng mát, thiết kế ấm cúng dành cho nhóm bạn.', 'amenities' => '1 Giường đôi + 1 Giường đơn, Smart TV 50 inch, Điều hòa, Minibar, Két sắt', 'image_url' => 'https://images.unsplash.com/photo-1566665797739-1674de7a421a?w=600'],
        ['room_number' => '308', 'room_type_id' => 3, 'price_per_night' => 950000, 'max_occupancy' => 3, 'description' => 'Phòng 3 người góc ban công đôi thoáng đãng, tận hưởng gió trời tự nhiên.', 'amenities' => 'Ban công đôi, 1 Giường đôi + 1 Giường đơn, Smart TV, Điều hòa, Minibar', 'image_url' => 'https://images.unsplash.com/photo-1566665797739-1674de7a421a?w=600'],

        // Tầng 4: Type 4 (401 - 406)
        ['room_number' => '401', 'room_type_id' => 4, 'price_per_night' => 1200000, 'max_occupancy' => 4, 'description' => 'Phòng Deluxe Gia Đình rộng rãi gồm 2 giường đôi 1.6m x 2m, nội thất hiện đại, ban công rộng.', 'amenities' => '2 Giường đôi lớn, Sofa tiếp khách, Smart TV 55 inch, Tủ lạnh lớn, Ban công rộng', 'image_url' => 'https://images.unsplash.com/photo-1582719478250-c89cae4dc85b?w=600'],
        ['room_number' => '402', 'room_type_id' => 4, 'price_per_night' => 1200000, 'max_occupancy' => 4, 'description' => 'Phòng gia đình 4 người ấm cúng, thiết kế an toàn cho trẻ nhỏ, tiện nghi cao cấp.', 'amenities' => '2 Giường đôi lớn, Bàn ăn gia đình, Smart TV 55 inch, Điều hòa 2 chiều, Tủ lạnh lớn', 'image_url' => 'https://images.unsplash.com/photo-1582719478250-c89cae4dc85b?w=600'],
        ['room_number' => '403', 'room_type_id' => 4, 'price_per_night' => 1200000, 'max_occupancy' => 4, 'description' => 'Phòng Deluxe Gia Đình tầng 4 view toàn cảnh thành phố, không gian thoáng đãng 42m2.', 'amenities' => 'View thành phố, 2 Giường đôi lớn, Smart TV 55 inch, Tủ lạnh lớn, Phòng tắm rộng', 'image_url' => 'https://images.unsplash.com/photo-1582719478250-c89cae4dc85b?w=600'],
        ['room_number' => '404', 'room_type_id' => 4, 'price_per_night' => 1200000, 'max_occupancy' => 4, 'description' => 'Phòng gia đình có ban công đôi ngắm hoàng hôn, trà bánh chiều miễn phí.', 'amenities' => 'Ban công ngắm hoàng hôn, 2 Giường đôi lớn, Smart TV, Điều hòa, Tủ lạnh lớn', 'image_url' => 'https://images.unsplash.com/photo-1582719478250-c89cae4dc85b?w=600'],
        ['room_number' => '405', 'room_type_id' => 4, 'price_per_night' => 1200000, 'max_occupancy' => 4, 'description' => 'Phòng Deluxe Gia Đình 4 người trang bị bồn tắm nằm và phòng tắm đứng riêng biệt.', 'amenities' => 'Bồn tắm nằm & tắm đứng, 2 Giường đôi lớn, Smart TV 55 inch, Tủ lạnh, Sofa', 'image_url' => 'https://images.unsplash.com/photo-1582719478250-c89cae4dc85b?w=600'],
        ['room_number' => '406', 'room_type_id' => 4, 'price_per_night' => 1200000, 'max_occupancy' => 4, 'description' => 'Phòng gia đình tiêu chuẩn 5 sao, diện tích rộng rãi cho 4 người lớn sinh hoạt thoải mái.', 'amenities' => '2 Giường đôi lớn, Smart TV 55 inch, Điều hòa, Tủ lạnh lớn, Máy sấy tóc', 'image_url' => 'https://images.unsplash.com/photo-1582719478250-c89cae4dc85b?w=600'],

        // Tầng 5: Type 5 (501 - 506)
        ['room_number' => '501', 'room_type_id' => 5, 'price_per_night' => 1800000, 'max_occupancy' => 6, 'description' => 'Phòng tập thể cao cấp cho 6 người rộng rãi với 3 giường đôi, không gian sinh hoạt chung thoải mái.', 'amenities' => '3 Giường đôi rộng rãi, Bàn sinh hoạt chung, Smart TV 65 inch, 2 Phòng tắm riêng, Tủ lạnh lớn', 'image_url' => 'https://images.unsplash.com/photo-1598928506311-c55ded91a20c?w=600'],
        ['room_number' => '502', 'room_type_id' => 5, 'price_per_night' => 1800000, 'max_occupancy' => 6, 'description' => 'Phòng Executive 6 người diện tích 60m2, ban công dài ngắm toàn cảnh thành phố trên cao.', 'amenities' => '3 Giường đôi lớn, Ban công Panorama, Smart TV 65 inch, 2 Phòng tắm, Tủ lạnh lớn', 'image_url' => 'https://images.unsplash.com/photo-1598928506311-c55ded91a20c?w=600'],
        ['room_number' => '503', 'room_type_id' => 5, 'price_per_night' => 1800000, 'max_occupancy' => 6, 'description' => 'Phòng tập thể gia đình lớn hoặc nhóm bạn bè thân thiết, trang bị sofa lớn và bàn ăn quây quần.', 'amenities' => '3 Giường đôi, Bàn ăn chung, Sofa quây quần, Smart TV 65 inch, 2 Phòng tắm', 'image_url' => 'https://images.unsplash.com/photo-1598928506311-c55ded91a20c?w=600'],
        ['room_number' => '504', 'room_type_id' => 5, 'price_per_night' => 1800000, 'max_occupancy' => 6, 'description' => 'Phòng Executive Tập Thể với hệ thống âm thanh giải trí gia đình, ban công thoáng gió mát.', 'amenities' => '3 Giường đôi, Loa bluetooth, Smart TV 65 inch, 2 Phòng tắm riêng, Tủ lạnh lớn', 'image_url' => 'https://images.unsplash.com/photo-1598928506311-c55ded91a20c?w=600'],
        ['room_number' => '505', 'room_type_id' => 5, 'price_per_night' => 1800000, 'max_occupancy' => 6, 'description' => 'Phòng 6 người tầng cao sang trọng, ngắm cảnh bình minh và hoàng hôn tuyệt đẹp.', 'amenities' => '3 Giường đôi lớn, Smart TV 65 inch, Điều hòa công suất lớn, 2 Phòng tắm, Minibar', 'image_url' => 'https://images.unsplash.com/photo-1598928506311-c55ded91a20c?w=600'],
        ['room_number' => '506', 'room_type_id' => 5, 'price_per_night' => 1800000, 'max_occupancy' => 6, 'description' => 'Phòng Executive 6 người thiết kế đẳng cấp, tiện nghi tối tân cho kỳ nghỉ dưỡng trọn vẹn.', 'amenities' => '3 Giường đôi, Bàn sinh hoạt chung, Smart TV, 2 Phòng tắm kính, Tủ lạnh lớn', 'image_url' => 'https://images.unsplash.com/photo-1598928506311-c55ded91a20c?w=600'],

        // Tầng 6: Type 6 (601 - 604)
        ['room_number' => '601', 'room_type_id' => 6, 'price_per_night' => 2500000, 'max_occupancy' => 2, 'description' => 'Phòng VIP Suite Panorama tầng thượng với tầm nhìn 180 độ, phòng khách riêng, bồn sục Jacuzzi.', 'amenities' => 'Kính Panorama 180°, Bồn tắm Jacuzzi, Phòng khách riêng, Trái cây tươi & Rượu Vang, TV 65 inch', 'image_url' => 'https://images.unsplash.com/photo-1578683010236-d716f9a3f461?w=600'],
        ['room_number' => '602', 'room_type_id' => 6, 'price_per_night' => 2500000, 'max_occupancy' => 2, 'description' => 'Phòng VIP Suite Tổng Thống với nội thất gỗ cao cấp, quầy bar mini và ban công sky view.', 'amenities' => 'Ban công Sky View, Bồn Jacuzzi, Quầy bar mini, Rượu vang đón tiếp, Smart TV 65 inch', 'image_url' => 'https://images.unsplash.com/photo-1578683010236-d716f9a3f461?w=600'],
        ['room_number' => '603', 'room_type_id' => 6, 'price_per_night' => 2500000, 'max_occupancy' => 2, 'description' => 'Phòng VIP Suite Hoàng Gia sang trọng bậc nhất, view pháo hoa trọn vẹn, dịch vụ phòng 24/7.', 'amenities' => 'View ngắm pháo hoa, Bồn Jacuzzi ngâm thảo dược, Phòng khách riêng, Giường King 2m2', 'image_url' => 'https://images.unsplash.com/photo-1578683010236-d716f9a3f461?w=600'],
        ['room_number' => '604', 'room_type_id' => 6, 'price_per_night' => 2500000, 'max_occupancy' => 2, 'description' => 'Phòng VIP Suite Penthouse đẳng cấp tuyệt đối với sân vườn mini trên cao và góc nhìn không giới hạn.', 'amenities' => 'Sân vườn riêng trên cao, Bồn Jacuzzi, Smart TV 65 inch, Rượu vang cao cấp, Giường King', 'image_url' => 'https://images.unsplash.com/photo-1578683010236-d716f9a3f461?w=600']
    ];

    // Seed or update rooms
    $roomMap = []; // room_number => id
    foreach ($roomsList as $r) {
        $stmtChk = $pdo->prepare("SELECT id FROM rooms WHERE room_number = ?");
        $stmtChk->execute([$r['room_number']]);
        $existingId = $stmtChk->fetchColumn();
        if ($existingId) {
            $stmtUpd = $pdo->prepare("UPDATE rooms SET room_type_id = ?, price_per_night = ?, max_occupancy = ?, description = ?, amenities = ?, image_url = ?, city = 'TP. Hồ Chí Minh' WHERE id = ?");
            $stmtUpd->execute([$r['room_type_id'], $r['price_per_night'], $r['max_occupancy'], $r['description'], $r['amenities'], $r['image_url'], $existingId]);
            $roomMap[$r['room_number']] = $existingId;
        } else {
            $stmtIns = $pdo->prepare("INSERT INTO rooms (room_number, room_type_id, price_per_night, max_occupancy, status, description, amenities, image_url, city) VALUES (?, ?, ?, ?, 'available', ?, ?, ?, 'TP. Hồ Chí Minh')");
            $stmtIns->execute([$r['room_number'], $r['room_type_id'], $r['price_per_night'], $r['max_occupancy'], $r['description'], $r['amenities'], $r['image_url']]);
            $roomMap[$r['room_number']] = $pdo->lastInsertId();
        }
    }
    echo "40 standard rooms created/updated.\n";

    // 5. Update old rooms with branch prefixes (HN-101, DN-301, etc.)
    // First map existing bookings to clean rooms!
    $bookingMapping = [
        'BK-DB4CB4' => '201',
        'BK-F1FC5F' => '202',
        'BK-50B8D9' => '101',
        'BK-11AAED' => '102',
        'BK-A6B4BE' => '401',
        'BK-3AEE5C' => '601',
    ];

    foreach ($bookingMapping as $code => $targetRoomNum) {
        $targetRoomId = $roomMap[$targetRoomNum] ?? null;
        if ($targetRoomId) {
            $stmtB = $pdo->prepare("UPDATE bookings SET room_id = ? WHERE booking_code = ?");
            $stmtB->execute([$targetRoomId, $code]);
            echo "Mapped booking {$code} to Room {$targetRoomNum} (ID: {$targetRoomId}).\n";
        }
    }

    // Now delete any old leftover rooms with branch prefixes that are NOT in our standard 40 rooms list
    $cleanRoomNumbers = array_column($roomsList, 'room_number');
    $allCurrentRooms = $pdo->query("SELECT id, room_number FROM rooms")->fetchAll();
    $deletedOldCount = 0;
    foreach ($allCurrentRooms as $cr) {
        if (!in_array($cr['room_number'], $cleanRoomNumbers)) {
            // Reassign any orphaned booking if exists
            $stmtOrphan = $pdo->prepare("SELECT id FROM bookings WHERE room_id = ?");
            $stmtOrphan->execute([$cr['id']]);
            $orphanBookings = $stmtOrphan->fetchAll();
            foreach ($orphanBookings as $ob) {
                // Assign to room 101 as fallback
                $pdo->prepare("UPDATE bookings SET room_id = ? WHERE id = ?")->execute([$roomMap['101'], $ob['id']]);
            }
            $pdo->prepare("DELETE FROM rooms WHERE id = ?")->execute([$cr['id']]);
            $deletedOldCount++;
        }
    }
    echo "Deleted {$deletedOldCount} legacy branch-prefixed rooms.\n";

    // 6. If MySQL, also copy customers, payments, finances from SQLite if empty
    $custCount = $pdo->query("SELECT COUNT(*) FROM customers")->fetchColumn();
    if ($custCount == 0 && $driver !== 'sqlite') {
        echo "Copying sample customers, payments, finances from SQLite to MySQL...\n";
        $sqlite = new PDO("sqlite:" . __DIR__ . "/hotel_booking.sqlite");
        $sqlite->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

        // Copy customers
        $customers = $sqlite->query("SELECT * FROM customers")->fetchAll();
        foreach ($customers as $c) {
            $stmtInsC = $pdo->prepare("INSERT IGNORE INTO customers (id, fullname, phone, email, identity_card, address, password, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmtInsC->execute([$c['id'], $c['fullname'], $c['phone'], $c['email'], $c['identity_card'], $c['address'], $c['password'], $c['created_at']]);
        }

        // Copy bookings
        $bookings = $sqlite->query("SELECT * FROM bookings")->fetchAll();
        foreach ($bookings as $b) {
            $mappedRoomId = $roomMap[$bookingMapping[$b['booking_code']] ?? '101'] ?? $b['room_id'];
            $stmtInsB = $pdo->prepare("INSERT IGNORE INTO bookings (id, booking_code, customer_id, room_id, check_in, check_out, total_nights, total_amount, status, notes, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmtInsB->execute([$b['id'], $b['booking_code'], $b['customer_id'], $mappedRoomId, $b['check_in'], $b['check_out'], $b['total_nights'], $b['total_amount'], $b['status'], $b['notes'], $b['created_at']]);
        }

        // Copy payments
        $payments = $sqlite->query("SELECT * FROM payments")->fetchAll();
        foreach ($payments as $p) {
            $stmtInsP = $pdo->prepare("INSERT IGNORE INTO payments (id, booking_id, amount, payment_method, payment_date, notes) VALUES (?, ?, ?, ?, ?, ?)");
            $stmtInsP->execute([$p['id'], $p['booking_id'], $p['amount'], $p['payment_method'], $p['payment_date'], $p['notes']]);
        }

        // Copy finances
        $finances = $sqlite->query("SELECT * FROM finances")->fetchAll();
        foreach ($finances as $f) {
            $stmtInsF = $pdo->prepare("INSERT IGNORE INTO finances (id, type, category, amount, transaction_date, description, reference_code, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmtInsF->execute([$f['id'], $f['type'], $f['category'], $f['amount'], $f['transaction_date'], $f['description'], $f['reference_code'], $f['created_at']]);
        }
    }

    echo "Migration on {$name} completed successfully!\n\n";
}

// 1. Migrate SQLite
try {
    $sqlitePdo = new PDO("sqlite:" . __DIR__ . "/hotel_booking.sqlite");
    $sqlitePdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $sqlitePdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    runMigrationOnConnection($sqlitePdo, "SQLite (hotel_booking.sqlite)");
} catch (Exception $e) {
    echo "SQLite Migration Error: " . $e->getMessage() . "\n";
}

// 2. Migrate MySQL
try {
    $mysqlPdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
    runMigrationOnConnection($mysqlPdo, "MySQL (hotel_booking)");
} catch (Exception $e) {
    echo "MySQL Migration Error: " . $e->getMessage() . "\n";
}

