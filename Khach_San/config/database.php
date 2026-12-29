<?php
// Tệp Cấu Hình & Kết Nối Cơ Sở Dữ Liệu (Hỗ trợ PDO MySQL & Tự Động Dự Phòng SQLite)

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (ob_get_level() === 0) {
    ob_start();
}

define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_NAME', getenv('DB_NAME') ?: 'hotel_booking');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');

function getDBConnection() {
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $driver = 'mysql'; // Trình điều khiển mặc định

    try {
        // Thử kết nối tới MySQL Database trước
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_TIMEOUT => 1,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4",
        ];
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        // Dự phòng tự động chuyển sang SQLite nếu dịch vụ MySQL chưa bật
        try {
            $sqliteFile = __DIR__ . '/../hotel_booking.sqlite';
            $isNewFile = !file_exists($sqliteFile);
            
            $pdo = new PDO("sqlite:" . $sqliteFile);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

            if ($isNewFile) {
                // Khởi tạo cấu trúc bảng SQLite ban đầu
                initSQLiteSchema($pdo);
            }
        } catch (PDOException $sqle) {
            die("Lỗi Kết Nối Cơ Sở Dữ Liệu: " . $sqle->getMessage());
        }
    }

    return $pdo;
}

function initSQLiteSchema($pdo) {
    $queries = [
        "CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT NOT NULL UNIQUE,
            password TEXT NOT NULL,
            fullname TEXT NOT NULL,
            role TEXT DEFAULT 'staff',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );",

        "CREATE TABLE IF NOT EXISTS room_types (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            description TEXT,
            base_price REAL NOT NULL,
            max_guests INTEGER DEFAULT 2,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );",

        "CREATE TABLE IF NOT EXISTS rooms (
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
        );",

        "CREATE TABLE IF NOT EXISTS customers (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            fullname TEXT NOT NULL,
            phone TEXT NOT NULL UNIQUE,
            email TEXT,
            date_of_birth DATE,
            identity_card TEXT,
            address TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );",

        "CREATE TABLE IF NOT EXISTS customer_emails (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            customer_id INTEGER,
            recipient_email TEXT NOT NULL,
            subject TEXT NOT NULL,
            body_html TEXT NOT NULL,
            booking_code TEXT,
            sent_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE
        );",

        "CREATE TABLE IF NOT EXISTS bookings (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            booking_code TEXT NOT NULL UNIQUE,
            group_code TEXT,
            customer_id INTEGER NOT NULL,
            room_id INTEGER NOT NULL,
            check_in DATE NOT NULL,
            check_out DATE NOT NULL,
            total_nights INTEGER NOT NULL,
            total_amount REAL NOT NULL,
            voucher_code TEXT,
            discount_amount REAL NOT NULL DEFAULT 0,
            status TEXT DEFAULT 'pending',
            notes TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );",

        "CREATE TABLE IF NOT EXISTS payments (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            booking_id INTEGER NOT NULL,
            amount REAL NOT NULL,
            payment_method TEXT DEFAULT 'Tiền mặt',
            payment_date DATETIME DEFAULT CURRENT_TIMESTAMP,
            notes TEXT
        );",

        "CREATE TABLE IF NOT EXISTS finances (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            type TEXT NOT NULL,
            category TEXT NOT NULL,
            amount REAL NOT NULL,
            transaction_date DATE NOT NULL,
            description TEXT,
            reference_code TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );"
    ];

    foreach ($queries as $q) {
        $pdo->exec($q);
    }

    // Khởi tạo tài khoản hệ thống mặc định (Mật khẩu: admin123)
    $passHash = password_hash('admin123', PASSWORD_DEFAULT);
    
    // Tài khoản Quản trị viên
    $stmt = $pdo->prepare("INSERT OR IGNORE INTO users (id, username, password, fullname, role) VALUES (1, 'admin', ?, 'Quản trị viên', 'admin')");
    $stmt->execute([$passHash]);

    // Tài khoản Nhân viên
    $stmt = $pdo->prepare("INSERT OR IGNORE INTO users (id, username, password, fullname, role) VALUES (2, 'nhanvien', ?, 'Nhân viên Tiếp tân', 'staff')");
    $stmt->execute([$passHash]);

    // Danh mục loại phòng mặc định (6 Hạng Phòng)
    $pdo->exec("INSERT OR IGNORE INTO room_types (id, name, description, base_price, max_guests, image_url, amenities) VALUES
    (1, 'Phòng 1 Người (Phòng Đơn Standard)', 'Phòng đơn 1 người tiêu chuẩn thoáng mát, trang bị giường đơn 1.4m, TV 43 inch, điều hòa 2 chiều, minibar và phòng tắm riêng sạch sẽ.', 450000, 1, 'https://images.unsplash.com/photo-1631049307264-da0ec9d70304?w=600', 'Wifi tốc độ cao, Điều hòa 2 chiều, TV 43 inch, Minibar, Máy sấy tóc, Khăn tắm & Đồ cá nhân'),
    (2, 'Phòng 2 Người (Phòng Đôi Superior)', 'Phòng đôi 2 người sang trọng với 1 giường đôi 1.8m hoặc 2 giường đơn 1.2m, ban công thoáng mát ngắm cảnh, đầy đủ tiện nghi.', 750000, 2, 'https://images.unsplash.com/photo-1590490360182-c33d57733427?w=600', 'Ban công lớn, Giường đôi 1.8m, TV 50 inch, Điều hòa, Minibar, Cà phê & Trà miễn phí'),
    (3, 'Phòng 3 Người (Phòng Triple Sang Trọng)', 'Phòng 3 người thoáng đãng gồm 1 giường đôi lớn và 1 giường đơn, thích hợp cho nhóm 3 bạn thân hoặc gia đình nhỏ.', 950000, 3, 'https://images.unsplash.com/photo-1566665797739-1674de7a421a?w=600', '1 Giường đôi + 1 Giường đơn, TV 50 inch, Điều hòa 2 chiều, Minibar, Bình siêu tốc'),
    (4, 'Phòng 4 Người (Phòng Deluxe Gia Đình)', 'Phòng gia đình 4 người rộng rãi gồm 2 giường đôi lớn (1.6m x 2m), trang thiết bị sinh hoạt hiện đại, ban công rộng.', 1200000, 4, 'https://images.unsplash.com/photo-1582719478250-c89cae4dc85b?w=600', '2 Giường đôi lớn, Sofa tiếp khách, TV 55 inch Smart, Tủ lạnh lớn, Phòng tắm rộng'),
    (5, 'Phòng 6 Người (Phòng Executive Tập Thể)', 'Phòng tập thể cho 6 người rộng rãi với 3 giường đôi hoặc hệ thống giường tầng cao cấp, không gian sinh hoạt chung thoải mái.', 1800000, 6, 'https://images.unsplash.com/photo-1598928506311-c55ded91a20c?w=600', '3 Giường đôi rộng rãi, Bàn sinh hoạt chung, Smart TV 65 inch, 2 Phòng tắm riêng, Tủ lạnh'),
    (6, 'Phòng VIP Suite Thượng Hạng', 'Phòng VIP Suite đẳng cấp thượng hạng với góc nhìn Panorama 180 độ, phòng khách riêng biệt, bồn tắm Jacuzzi ngâm thư giãn.', 2500000, 2, 'https://images.unsplash.com/photo-1578683010236-d716f9a3f461?w=600', 'Kính Panorama 180°, Bồn tắm Jacuzzi, Phòng khách riêng, Trái cây tươi & Rượu Vang, TV 65 inch');");
}
