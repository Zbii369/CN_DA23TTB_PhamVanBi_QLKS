# Hướng dẫn chạy hệ thống bằng Docker & Thông tin tài khoản Admin

## 1. Yêu cầu trước khi chạy
- Đã cài đặt **Docker Desktop** trên Windows.
- Mở **Docker Desktop** và đợi đến khi trạng thái góc dưới bên trái báo **Engine running** (màu xanh).

## 2. Cách chạy hệ thống bằng Docker
Mở PowerShell hoặc Terminal tại thư mục dự án `c:\xampp\htdocs\Khach_San` và chạy lệnh:

```powershell
cd c:\xampp\htdocs\Khach_San
docker compose up -d --build
```

> Lần đầu chạy sẽ mất vài phút để tải image (`php:8.2-apache`, `mysql:8.0`, `phpt`) vàmyadmin:lates tự động nạp dữ liệu từ file `schema.sql`.

Kiểm tra trạng thái các container:

```powershell
docker compose ps
```

Khi cả 3 container (`khach_san_web`, `khach_san_db`, `khach_san_phpmyadmin`) đều ở trạng thái `Up` / `healthy` là đã sẵn sàng.

## 3. Địa chỉ truy cập
- **Trang chủ website:** http://localhost:8080
- **Trang đăng nhập Admin:** http://localhost:8080/admin/login.php
- **phpMyAdmin (quản lý MySQL):** http://localhost:8081
  - **Username:** `root`
  - **Password:** `root`
  - **Database:** `hotel_booking`
- **Cổng MySQL (nếu kết nối từ công cụ ngoài như Navicat / DBeaver):**
  - Host: `127.0.0.1` | Port: `3307` | User: `root` | Password: `root` | Database: `hotel_booking`

## 4. Tài khoản & mật khẩu quản trị (Admin)
Theo dữ liệu khởi tạo mặc định trong `schema.sql`:

| Vai trò | Tài khoản (`username`) | Mật khẩu (`password`) | Ghi chú |
| :--- | :--- | :--- | :--- |
| **Quản trị viên (`admin`)** | `admin` | `admin123` | Toàn quyền quản lý hệ thống |
| **Nhân viên Tiếp tân (`staff`)** | `nhanvien` | `admin123` | Quyền nhân viên lễ tân |

## 5. Các lệnh Docker thường dùng
- **Tắt hệ thống (giữ lại dữ liệu database):**
  ```powershell
  docker compose down
  ```
- **Khởi động lại nhanh (không build lại):**
  ```powershell
  docker compose up -d
  ```
- **Xem log để kiểm tra lỗi:**
  ```powershell
  docker compose logs -f
  ```
- **Reset hoàn toàn database về mặc định ban đầu** (dùng khi lỗi dữ liệu/font chữ cũ hoặc muốn nạp lại `schema.sql` sạch):
  ```powershell
  docker compose down -v
  docker compose up -d --build
  ```
