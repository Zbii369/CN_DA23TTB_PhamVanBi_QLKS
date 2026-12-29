SET NAMES utf8mb4;
CREATE DATABASE IF NOT EXISTS hotel_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- Cấu trúc Cơ sở Dữ liệu cho Hệ Thống Đặt Phòng Khách Sạn (Sài Gòn Star Hotel System)
-- Hỗ trợ MySQL / MariaDB & Tự động tương thích SQLite

-- 1. Bảng Tài khoản Người dùng (Quản trị viên & Nhân viên)
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE, -- Tên đăng nhập
    password VARCHAR(255) NOT NULL, -- Mật khẩu đã mã hóa (Bcrypt/Argon2)
    fullname VARCHAR(100) NOT NULL, -- Họ và tên hiển thị
    role VARCHAR(20) DEFAULT 'staff', -- Vai trò: 'admin' (Quản trị viên), 'staff' (Nhân viên)
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP -- Ngày tạo tài khoản
);

-- 2. Bảng Danh mục Loại phòng
CREATE TABLE IF NOT EXISTS room_types (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL, -- Tên loại phòng (Ví dụ: Phòng Đơn Standard, Phòng VIP Suite)
    description TEXT, -- Mô tả chi tiết loại phòng
    base_price DECIMAL(12, 2) NOT NULL, -- Giá tiêu chuẩn theo đêm (VNĐ)
    max_guests INT DEFAULT 2, -- Sức chứa tối đa (số người)
    image_url VARCHAR(255) DEFAULT 'assets/images/room-default.jpg',
    amenities TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- 3. Bảng Danh sách Phòng thuộc các Chi nhánh
CREATE TABLE IF NOT EXISTS rooms (
    id INT AUTO_INCREMENT PRIMARY KEY,
    room_number VARCHAR(20) NOT NULL UNIQUE, -- Số phòng (Ví dụ: HN-101, DL-201, VT-301)
    room_type_id INT NOT NULL, -- Mã loại phòng liên kết
    price_per_night DECIMAL(12, 2) NOT NULL, -- Giá phòng thực tế / đêm (VNĐ)
    max_occupancy INT NOT NULL DEFAULT 2, -- Số khách tối đa
    status VARCHAR(20) DEFAULT 'available', -- Trạng thái phòng: 'available' (Trống), 'occupied' (Có khách), 'maintenance' (Bảo trì)
    image_url VARCHAR(255) DEFAULT 'assets/images/room-default.jpg', -- Đường dẫn hình ảnh phòng
    amenities TEXT, -- Danh sách tiện nghi & Tầm nhìn View (Phân cách bằng dấu phẩy)
    description TEXT, -- Mô tả nét đặc trưng phòng
    city VARCHAR(100) DEFAULT 'TP. Hồ Chí Minh', -- Chi nhánh tỉnh/thành phố (Hà Nội, Hải Phòng, Vũng Tàu, Đà Lạt, TP.HCM, Cần Thơ, Cà Mau)
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (room_type_id) REFERENCES room_types(id) ON DELETE CASCADE
);

-- 4. Bảng Thông tin Khách hàng
CREATE TABLE IF NOT EXISTS customers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fullname VARCHAR(100) NOT NULL, -- Họ và tên khách hàng
    phone VARCHAR(20) NOT NULL UNIQUE, -- Số điện thoại liên hệ
    email VARCHAR(100), -- Địa chỉ email
    date_of_birth DATE, -- Ngày sinh, dùng kiểm tra voucher sinh nhật
    identity_card VARCHAR(30), -- Số CCCD / CMND / Hộ chiếu
    address VARCHAR(255), -- Địa chỉ liên lạc
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- 4a. Hộp thư thông báo gửi tới khách hàng
CREATE TABLE IF NOT EXISTS customer_emails (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NULL,
    recipient_email VARCHAR(255) NOT NULL,
    subject VARCHAR(255) NOT NULL,
    body_html MEDIUMTEXT NOT NULL,
    booking_code VARCHAR(40) NULL,
    sent_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_customer_emails_customer_sent (customer_id, sent_at),
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE
);

-- 5. Bảng Quản lý Đơn Đặt phòng (Bookings)
CREATE TABLE IF NOT EXISTS bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    booking_code VARCHAR(20) NOT NULL UNIQUE, -- Mã đơn đặt phòng (Ví dụ: BK-1001)
    group_code VARCHAR(20), -- Mã nhóm khi đặt nhiều phòng cùng lúc (Ví dụ: GR-A1B2C3)
    customer_id INT NOT NULL, -- Mã khách hàng
    room_id INT NOT NULL, -- Mã phòng đã chọn
    check_in DATE NOT NULL, -- Ngày nhận phòng
    check_out DATE NOT NULL, -- Ngày trả phòng
    total_nights INT NOT NULL, -- Tổng số đêm lưu trú
    total_amount DECIMAL(12, 2) NOT NULL, -- Tổng tiền thanh toán (VNĐ)
    voucher_code VARCHAR(40) NULL, -- Mã voucher áp dụng cho nhóm đặt phòng
    discount_amount DECIMAL(12, 2) NOT NULL DEFAULT 0, -- Số tiền được giảm
    status VARCHAR(20) DEFAULT 'pending', -- Trạng thái: 'pending' (Chờ xác nhận), 'confirmed' (Đã xác nhận), 'checked_in' (Đang ở), 'checked_out' (Đã trả phòng), 'cancelled' (Đã hủy)
    notes TEXT, -- Ghi chú yêu cầu đặc biệt của khách
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
    FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE
);

-- 6. Bảng Quản lý Thanh toán (Payments)
CREATE TABLE IF NOT EXISTS payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    booking_id INT NOT NULL, -- Mã đơn đặt phòng liên kết
    amount DECIMAL(12, 2) NOT NULL, -- Số tiền đã thanh toán (VNĐ)
    payment_method VARCHAR(50) DEFAULT 'Tiền mặt', -- Phương thức thanh toán: 'Tiền mặt', 'Chuyển khoản', 'Thẻ tín dụng', 'Momo'
    payment_date DATETIME DEFAULT CURRENT_TIMESTAMP, -- Ngày giờ thanh toán
    notes TEXT, -- Ghi chú thanh toán
    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE
);

-- 7. Bảng Quản lý Thu Chi & Dòng Tiền (Finances)
CREATE TABLE IF NOT EXISTS finances (
    id INT AUTO_INCREMENT PRIMARY KEY,
    type VARCHAR(10) NOT NULL, -- Loại giao dịch: 'thu' (Thu nhập/Income) hoặc 'chi' (Chi phí/Expense)
    category VARCHAR(100) NOT NULL, -- Danh mục: 'Tiền Đặt Phòng', 'Dịch Vụ Khách Sạn', 'Tiền Điện/Nước', 'Lương Nhân Viên', 'Bảo Trì Thiết Bị', 'Vật Tư & Ga Giường', 'Chi Phí Khác'
    amount DECIMAL(12, 2) NOT NULL, -- Số tiền giao dịch (VNĐ)
    transaction_date DATE NOT NULL, -- Ngày thực hiện giao dịch
    description TEXT, -- Mô tả chi tiết giao dịch
    reference_code VARCHAR(50), -- Mã tham chiếu / Hóa đơn đi kèm (Ví dụ: BK-1001, HD-DN08)
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Khởi tạo Dữ liệu Mặc Định Ban Đầu

-- Tài khoản Quản trị & Nhân viên (Mật khẩu mặc định: admin123)
INSERT IGNORE INTO users (id, username, password, fullname, role) VALUES
(1, 'admin', '$2y$10$92IXMOqn3b8BzA054HExeO1iVnJ962g6NqC464gL6.y/N.2d/t8i', 'Quản trị viên', 'admin'),
(2, 'nhanvien', '$2y$10$92IXMOqn3b8BzA054HExeO1iVnJ962g6NqC464gL6.y/N.2d/t8i', 'Nhân viên Tiếp tân', 'staff');

-- Danh mục Loại phòng mặc định (6 Hạng Phòng Tiêu Chuẩn)
INSERT IGNORE INTO room_types (id, name, description, base_price, max_guests, image_url, amenities) VALUES
(1, 'Phòng 1 Người (Phòng Đơn Standard)', 'Phòng đơn tiêu chuẩn thoáng mát, trang bị giường đơn 1.4m, TV 43 inch, điều hòa 2 chiều, minibar và phòng tắm riêng sạch sẽ.', 450000, 1, 'https://images.unsplash.com/photo-1631049307264-da0ec9d70304?w=600', 'Wifi tốc độ cao, Điều hòa 2 chiều, TV 43 inch, Minibar, Máy sấy tóc, Khăn tắm & Đồ cá nhân'),
(2, 'Phòng 2 Người (Phòng Đôi Superior)', 'Phòng đôi sang trọng với 1 giường đôi 1.8m hoặc 2 giường đơn, ban công hướng phố thoáng mát, đầy đủ tiện nghi.', 750000, 2, 'https://images.unsplash.com/photo-1590490360182-c33d57733427?w=600', 'Ban công lớn, Giường đôi 1.8m, TV 50 inch, Điều hòa, Minibar, Cà phê & Trà miễn phí'),
(3, 'Phòng 3 Người (Phòng Triple Sang Trọng)', 'Phòng 3 người thoáng đãng gồm 1 giường đôi lớn và 1 giường đơn, thích hợp nhóm bạn hoặc gia đình nhỏ.', 950000, 3, 'https://images.unsplash.com/photo-1566665797739-1674de7a421a?w=600', '1 Giường đôi + 1 Giường đơn, TV 50 inch, Điều hòa 2 chiều, Minibar, Bình siêu tốc'),
(4, 'Phòng 4 Người (Phòng Deluxe Gia Đình)', 'Phòng rộng rãi cho gia đình 4 người với 2 giường đôi lớn (1.6m x 2m), trang thiết bị hiện đại, ban công rộng.', 1200000, 4, 'https://images.unsplash.com/photo-1582719478250-c89cae4dc85b?w=600', '2 Giường đôi lớn, Sofa tiếp khách, TV 55 inch Smart, Tủ lạnh lớn, Phòng tắm rộng'),
(5, 'Phòng 6 Người (Phòng Executive Tập Thể)', 'Phòng tập thể cho 6 người với 3 giường đôi rộng rãi, không gian sinh hoạt chung thoải mái, tiện nghi tối tân.', 1800000, 6, 'https://images.unsplash.com/photo-1598928506311-c55ded91a20c?w=600', '3 Giường đôi rộng rãi, Bàn sinh hoạt chung, Smart TV 65 inch, 2 Phòng tắm riêng, Tủ lạnh'),
(6, 'Phòng VIP Suite Thượng Hạng', 'Phòng VIP Suite đẳng cấp thượng hạng với góc nhìn Panorama 180 độ, phòng khách riêng biệt, bồn tắm Jacuzzi.', 2500000, 2, 'https://images.unsplash.com/photo-1578683010236-d716f9a3f461?w=600', 'Kính Panorama 180°, Bồn tắm Jacuzzi, Phòng khách riêng, Trái cây tươi & Rượu Vang, TV 65 inch');

-- Danh sách 40 Phòng Khách Sạn Sài Gòn Star Hotel (Phân Bổ Tầng 1 -> Tầng 6)
INSERT IGNORE INTO rooms (room_number, room_type_id, price_per_night, max_occupancy, status, image_url, amenities, description, city) VALUES
('101', 1, 450000, 1, 'available', 'https://images.unsplash.com/photo-1631049307264-da0ec9d70304?w=600', 'Wifi tốc độ cao, Điều hòa, Smart TV, Minibar, Máy sấy tóc', 'Phòng đơn tiêu chuẩn thoáng mát, tầng 1 hướng vườn xanh mát, tiện nghi đầy đủ.', 'TP. Hồ Chí Minh'),
('102', 1, 450000, 1, 'available', 'https://images.unsplash.com/photo-1631049307264-da0ec9d70304?w=600', 'Wifi tốc độ cao, Điều hòa, Smart TV, Bàn làm việc, Minibar', 'Phòng đơn yên tĩnh, tầng 1 gần sảnh lễ tân, thích hợp khách công tác 1 mình.', 'TP. Hồ Chí Minh'),
('103', 1, 450000, 1, 'available', 'https://images.unsplash.com/photo-1631049307264-da0ec9d70304?w=600', 'Wifi tốc độ cao, Điều hòa, Smart TV, Minibar, Khăn tắm', 'Phòng đơn hiện đại, giường nệm cao cấp êm ái, cửa sổ đón ánh sáng tự nhiên.', 'TP. Hồ Chí Minh'),
('104', 1, 450000, 1, 'available', 'https://images.unsplash.com/photo-1631049307264-da0ec9d70304?w=600', 'Wifi tốc độ cao, Điều hòa, Smart TV, Minibar', 'Phòng đơn ấm cúng, thiết kế trang nhã, không gian nghỉ ngơi thư giãn.', 'TP. Hồ Chí Minh'),
('105', 1, 450000, 1, 'available', 'https://images.unsplash.com/photo-1631049307264-da0ec9d70304?w=600', 'Wifi tốc độ cao, Điều hòa, TV 43 inch, Bàn làm việc', 'Phòng đơn tiêu chuẩn cao, góc làm việc yên tĩnh, trà và cà phê miễn phí.', 'TP. Hồ Chí Minh'),
('106', 1, 450000, 1, 'available', 'https://images.unsplash.com/photo-1631049307264-da0ec9d70304?w=600', 'Wifi tốc độ cao, Điều hòa, Smart TV, Minibar, Két an toàn', 'Phòng đơn thoáng đãng, hệ thống cách âm hiện đại, đảm bảo sự riêng tư tuyệt đối.', 'TP. Hồ Chí Minh'),
('107', 1, 450000, 1, 'available', 'https://images.unsplash.com/photo-1631049307264-da0ec9d70304?w=600', 'Wifi tốc độ cao, Điều hòa, Smart TV, Minibar, Đồ cá nhân', 'Phòng đơn tầng 1 thuận tiện đi lại, phòng tắm kính đứng sạch sẽ sang trọng.', 'TP. Hồ Chí Minh'),
('108', 1, 450000, 1, 'available', 'https://images.unsplash.com/photo-1631049307264-da0ec9d70304?w=600', 'Wifi tốc độ cao, Điều hòa, Smart TV, Minibar, Bình siêu tốc', 'Phòng đơn tiêu chuẩn, đầy đủ nội thất cao cấp cho trải nghiệm nghỉ dưỡng hoàn hảo.', 'TP. Hồ Chí Minh'),

('201', 2, 750000, 2, 'available', 'https://images.unsplash.com/photo-1590490360182-c33d57733427?w=600', 'Ban công ngắm phố, Giường đôi 1.8m, Smart TV 50 inch, Điều hòa, Minibar', 'Phòng đôi sang trọng tầng 2 với ban công thoáng mát ngắm phố, 1 giường King-size 1.8m.', 'TP. Hồ Chí Minh'),
('202', 2, 750000, 2, 'available', 'https://images.unsplash.com/photo-1590490360182-c33d57733427?w=600', 'View vườn xanh, Giường đôi 1.8m, Smart TV 50 inch, Điều hòa 2 chiều, Minibar', 'Phòng đôi 2 người thiết kế lãng mạn, view vườn nội khu, trang thiết bị đồng bộ.', 'TP. Hồ Chí Minh'),
('203', 2, 750000, 2, 'available', 'https://images.unsplash.com/photo-1590490360182-c33d57733427?w=600', '2 Giường đơn 1.2m, Smart TV 50 inch, Điều hòa, Minibar, Bàn làm việc', 'Phòng Superior trang bị 2 giường đơn 1.2m riêng biệt, rất thích hợp cho đôi bạn bè công tác.', 'TP. Hồ Chí Minh'),
('204', 2, 750000, 2, 'available', 'https://images.unsplash.com/photo-1590490360182-c33d57733427?w=600', 'Ban công view hồ bơi, Giường đôi 1.8m, Điều hòa, TV 50 inch, Minibar', 'Phòng đôi Superior tầng 2 view hồ bơi mát mẻ, ban công hóng gió thư thái.', 'TP. Hồ Chí Minh'),
('205', 2, 750000, 2, 'available', 'https://images.unsplash.com/photo-1590490360182-c33d57733427?w=600', 'Giường đôi 1.8m, Smart TV 50 inch, Điều hòa, Minibar, Tủ lạnh mini', 'Phòng đôi phong cách hiện đại tối giản, không gian nghỉ ngơi thư giãn lý tưởng.', 'TP. Hồ Chí Minh'),
('206', 2, 750000, 2, 'available', 'https://images.unsplash.com/photo-1590490360182-c33d57733427?w=600', 'Sofa thư giãn, Ban công rộng, Giường đôi 1.8m, Smart TV, Điều hòa', 'Phòng đôi có góc sofa trà bánh thư giãn, ban công đón nắng mai.', 'TP. Hồ Chí Minh'),
('207', 2, 750000, 2, 'available', 'https://images.unsplash.com/photo-1590490360182-c33d57733427?w=600', 'Phòng tắm đứng sang trọng, Giường đôi 1.8m, Smart TV 50 inch, Điều hòa', 'Phòng đôi Superior ấm cúng với phòng tắm kính vách đứng, tiện nghi cao cấp.', 'TP. Hồ Chí Minh'),
('208', 2, 750000, 2, 'available', 'https://images.unsplash.com/photo-1590490360182-c33d57733427?w=600', 'Cách âm cao cấp, Giường đôi 1.8m, Smart TV 50 inch, Điều hòa, Minibar', 'Phòng đôi Superior tầng 2 yên tĩnh, giường nệm êm ái, hỗ trợ giấc ngủ ngon.', 'TP. Hồ Chí Minh'),

('301', 3, 950000, 3, 'available', 'https://images.unsplash.com/photo-1566665797739-1674de7a421a?w=600', '1 Giường đôi + 1 Giường đơn, Smart TV 50 inch, Điều hòa 2 chiều, Minibar', 'Phòng 3 người thoáng đãng gồm 1 giường đôi 1.6m và 1 giường đơn 1.2m, thích hợp gia đình nhỏ.', 'TP. Hồ Chí Minh'),
('302', 3, 950000, 3, 'available', 'https://images.unsplash.com/photo-1566665797739-1674de7a421a?w=600', '3 Giường đơn riêng biệt, Ban công ngắm cảnh, Smart TV 50 inch, Điều hòa', 'Phòng 3 người có ban công rộng ngắm phố, bố trí 3 giường đơn riêng biệt tiện lợi.', 'TP. Hồ Chí Minh'),
('303', 3, 950000, 3, 'available', 'https://images.unsplash.com/photo-1566665797739-1674de7a421a?w=600', '1 Giường đôi + 1 Giường đơn, Bàn trà, Smart TV 50 inch, Điều hòa', 'Phòng Triple sang trọng tầng 3 với không gian sinh hoạt rộng 35m2, đầy đủ tiện nghi.', 'TP. Hồ Chí Minh'),
('304', 3, 950000, 3, 'available', 'https://images.unsplash.com/photo-1566665797739-1674de7a421a?w=600', 'Sofa tiếp khách, 1 Giường đôi + 1 Giường đơn, Smart TV, Điều hòa, Minibar', 'Phòng 3 người có sofa tiếp khách, tủ quần áo lớn, phòng tắm rộng rãi sạch sẽ.', 'TP. Hồ Chí Minh'),
('305', 3, 950000, 3, 'available', 'https://images.unsplash.com/photo-1566665797739-1674de7a421a?w=600', 'Cửa sổ lớn ngắm bình minh, 1 Giường đôi + 1 Giường đơn, Smart TV, Điều hòa', 'Phòng Triple hướng đông đón bình minh, không gian sáng sủa và tràn ngập sinh khí.', 'TP. Hồ Chí Minh'),
('306', 3, 950000, 3, 'available', 'https://images.unsplash.com/photo-1566665797739-1674de7a421a?w=600', 'Bồn tắm nằm cao cấp, 1 Giường đôi + 1 Giường đơn, Điều hòa, Smart TV', 'Phòng 3 người trang bị bồn tắm nằm ngâm mình thư giãn sau ngày dài du lịch.', 'TP. Hồ Chí Minh'),
('307', 3, 950000, 3, 'available', 'https://images.unsplash.com/photo-1566665797739-1674de7a421a?w=600', '1 Giường đôi + 1 Giường đơn, Smart TV 50 inch, Điều hòa, Minibar, Két sắt', 'Phòng Triple tầng 3 view thoáng mát, thiết kế ấm cúng dành cho nhóm bạn.', 'TP. Hồ Chí Minh'),
('308', 3, 950000, 3, 'available', 'https://images.unsplash.com/photo-1566665797739-1674de7a421a?w=600', 'Ban công đôi, 1 Giường đôi + 1 Giường đơn, Smart TV, Điều hòa, Minibar', 'Phòng 3 người góc ban công đôi thoáng đãng, tận hưởng gió trời tự nhiên.', 'TP. Hồ Chí Minh'),

('401', 4, 1200000, 4, 'available', 'https://images.unsplash.com/photo-1582719478250-c89cae4dc85b?w=600', '2 Giường đôi lớn, Sofa tiếp khách, Smart TV 55 inch, Tủ lạnh lớn', 'Phòng Deluxe Gia Đình rộng rãi gồm 2 giường đôi 1.6m x 2m, nội thất hiện đại, ban công rộng.', 'TP. Hồ Chí Minh'),
('402', 4, 1200000, 4, 'available', 'https://images.unsplash.com/photo-1582719478250-c89cae4dc85b?w=600', '2 Giường đôi lớn, Bàn ăn gia đình, Smart TV 55 inch, Điều hòa, Tủ lạnh lớn', 'Phòng gia đình 4 người ấm cúng, thiết kế an toàn cho trẻ nhỏ, tiện nghi cao cấp.', 'TP. Hồ Chí Minh'),
('403', 4, 1200000, 4, 'available', 'https://images.unsplash.com/photo-1582719478250-c89cae4dc85b?w=600', 'View thành phố, 2 Giường đôi lớn, Smart TV 55 inch, Tủ lạnh lớn', 'Phòng Deluxe Gia Đình tầng 4 view toàn cảnh thành phố, không gian thoáng đãng 42m2.', 'TP. Hồ Chí Minh'),
('404', 4, 1200000, 4, 'available', 'https://images.unsplash.com/photo-1582719478250-c89cae4dc85b?w=600', 'Ban công ngắm hoàng hôn, 2 Giường đôi lớn, Smart TV, Điều hòa', 'Phòng gia đình có ban công đôi ngắm hoàng hôn, trà bánh chiều miễn phí.', 'TP. Hồ Chí Minh'),
('405', 4, 1200000, 4, 'available', 'https://images.unsplash.com/photo-1582719478250-c89cae4dc85b?w=600', 'Bồn tắm nằm & tắm đứng, 2 Giường đôi lớn, Smart TV 55 inch, Tủ lạnh', 'Phòng Deluxe Gia Đình 4 người trang bị bồn tắm nằm và phòng tắm đứng riêng biệt.', 'TP. Hồ Chí Minh'),
('406', 4, 1200000, 4, 'available', 'https://images.unsplash.com/photo-1582719478250-c89cae4dc85b?w=600', '2 Giường đôi lớn, Smart TV 55 inch, Điều hòa, Tủ lạnh lớn', 'Phòng gia đình tiêu chuẩn 5 sao, diện tích rộng rãi cho 4 người lớn sinh hoạt thoải mái.', 'TP. Hồ Chí Minh'),

('501', 5, 1800000, 6, 'available', 'https://images.unsplash.com/photo-1598928506311-c55ded91a20c?w=600', '3 Giường đôi rộng rãi, Bàn sinh hoạt chung, Smart TV 65 inch, 2 Phòng tắm', 'Phòng tập thể cao cấp cho 6 người rộng rãi với 3 giường đôi, không gian sinh hoạt chung thoải mái.', 'TP. Hồ Chí Minh'),
('502', 5, 1800000, 6, 'available', 'https://images.unsplash.com/photo-1598928506311-c55ded91a20c?w=600', '3 Giường đôi lớn, Ban công Panorama, Smart TV 65 inch, 2 Phòng tắm', 'Phòng Executive 6 người diện tích 60m2, ban công dài ngắm toàn cảnh thành phố trên cao.', 'TP. Hồ Chí Minh'),
('503', 5, 1800000, 6, 'available', 'https://images.unsplash.com/photo-1598928506311-c55ded91a20c?w=600', '3 Giường đôi, Bàn ăn chung, Sofa quây quần, Smart TV 65 inch, 2 Phòng tắm', 'Phòng tập thể gia đình lớn hoặc nhóm bạn bè thân thiết, trang bị sofa lớn và bàn ăn quây quần.', 'TP. Hồ Chí Minh'),
('504', 5, 1800000, 6, 'available', 'https://images.unsplash.com/photo-1598928506311-c55ded91a20c?w=600', '3 Giường đôi, Loa bluetooth, Smart TV 65 inch, 2 Phòng tắm riêng', 'Phòng Executive Tập Thể với hệ thống âm thanh giải trí gia đình, ban công thoáng gió mát.', 'TP. Hồ Chí Minh'),
('505', 5, 1800000, 6, 'available', 'https://images.unsplash.com/photo-1598928506311-c55ded91a20c?w=600', '3 Giường đôi lớn, Smart TV 65 inch, Điều hòa công suất lớn, 2 Phòng tắm', 'Phòng 6 người tầng cao sang trọng, ngắm cảnh bình minh và hoàng hôn tuyệt đẹp.', 'TP. Hồ Chí Minh'),
('506', 5, 1800000, 6, 'available', 'https://images.unsplash.com/photo-1598928506311-c55ded91a20c?w=600', '3 Giường đôi, Bàn sinh hoạt chung, Smart TV, 2 Phòng tắm kính', 'Phòng Executive 6 người thiết kế đẳng cấp, tiện nghi tối tân cho kỳ nghỉ dưỡng trọn vẹn.', 'TP. Hồ Chí Minh'),

('601', 6, 2500000, 2, 'available', 'https://images.unsplash.com/photo-1578683010236-d716f9a3f461?w=600', 'Kính Panorama 180°, Bồn tắm Jacuzzi, Phòng khách riêng, Trái cây tươi & Rượu Vang', 'Phòng VIP Suite Panorama tầng thượng với tầm nhìn 180 độ, phòng khách riêng, bồn sục Jacuzzi.', 'TP. Hồ Chí Minh'),
('602', 6, 2500000, 2, 'available', 'https://images.unsplash.com/photo-1578683010236-d716f9a3f461?w=600', 'Ban công Sky View, Bồn Jacuzzi, Quầy bar mini, Rượu vang đón tiếp', 'Phòng VIP Suite Tổng Thống với nội thất gỗ cao cấp, quầy bar mini và ban công sky view.', 'TP. Hồ Chí Minh'),
('603', 6, 2500000, 2, 'available', 'https://images.unsplash.com/photo-1578683010236-d716f9a3f461?w=600', 'View ngắm pháo hoa, Bồn Jacuzzi ngâm thảo dược, Phòng khách riêng', 'Phòng VIP Suite Hoàng Gia sang trọng bậc nhất, view pháo hoa trọn vẹn, dịch vụ phòng 24/7.', 'TP. Hồ Chí Minh'),
('604', 6, 2500000, 2, 'available', 'https://images.unsplash.com/photo-1578683010236-d716f9a3f461?w=600', 'Sân vườn riêng trên cao, Bồn Jacuzzi, Smart TV 65 inch, Rượu vang', 'Phòng VIP Suite Penthouse đẳng cấp tuyệt đối với sân vườn mini trên cao và góc nhìn không giới hạn.', 'TP. Hồ Chí Minh');

