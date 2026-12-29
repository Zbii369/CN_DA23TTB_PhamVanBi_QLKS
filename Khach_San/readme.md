README.md / README.txt
ĐỒ ÁN CHUYÊN NGÀNH
HỆ THỐNG ĐẶT PHÒNG KHÁCH SẠN TRỰC TUYẾN - SÀI GÒN STAR HOTEL

======================================================================
1. THÔNG TIN ĐỀ TÀI
======================================================================

Tên đề tài:
Xây dựng hệ thống đặt phòng khách sạn trực tuyến, hỗ trợ kiểm tra
phòng trống và đặt phòng.

Các yêu cầu chính của giảng viên:
1. Quản lý phòng
2. Tìm kiếm phòng theo ngày
3. Đặt phòng trực tuyến
4. Quản lý khách hàng
5. Tính tiền theo thời gian lưu trú
6. Thống kê doanh thu

Mục tiêu của phiên bản hiện tại là xây dựng một hệ thống web có luồng
nghiệp vụ hoàn chỉnh từ khách hàng tìm phòng -> chọn phòng -> đặt phòng
-> nhân viên xác nhận -> check-in -> check-out -> ghi nhận thanh toán
-> thống kê doanh thu.


======================================================================
2. TỔNG QUAN HỆ THỐNG
======================================================================

Hệ thống hiện tại được chia thành 2 khu vực:

A. WEBSITE KHÁCH HÀNG
- Trang chủ
- Tìm kiếm phòng theo ngày
- Lọc theo chi nhánh/tỉnh thành
- Lọc theo số khách
- Xem chi tiết phòng
- Đặt phòng trực tuyến
- Tính tiền theo số đêm
- Trang xác nhận đặt phòng
- Tra cứu đơn đặt phòng bằng mã đơn hoặc số điện thoại

B. CỔNG QUẢN TRỊ / NHÂN VIÊN
- Đăng nhập quản trị
- Dashboard tổng quan
- Quản lý phòng
- Quản lý đơn đặt phòng
- Quản lý khách hàng
- Quản lý thu - chi
- Thống kê doanh thu
- Check-in / Check-out
- Ghi nhận thanh toán


======================================================================
3. CẤU TRÚC SOURCE CODE HIỆN TẠI
======================================================================

DA/
|
|-- index.php
|   Trang chủ website khách hàng
|
|-- search.php
|   Tìm kiếm và lọc phòng theo ngày
|
|-- room-detail.php
|   Chi tiết phòng
|
|-- booking.php
|   Form đặt phòng và tính tiền
|
|-- booking-success.php
|   Xác nhận đặt phòng thành công
|
|-- lookup.php
|   Tra cứu đơn đặt phòng
|
|-- schema.sql
|   Cấu trúc và dữ liệu mẫu MySQL
|
|-- hotel_booking.sqlite
|   Cơ sở dữ liệu SQLite dùng làm fallback
|
|-- config/
|   |-- database.php
|       Kết nối MySQL và fallback SQLite
|
|-- includes/
|   |-- header.php
|   |-- footer.php
|   |-- admin_header.php
|   |-- functions.php
|   |-- ai_chat_widget.php
|
|-- api/
|   |-- ai_chat.php
|
|-- admin/
|   |-- login.php
|   |-- logout.php
|   |-- index.php
|   |-- rooms.php
|   |-- bookings.php
|   |-- customers.php
|   |-- finance.php
|   |-- revenue.php
|   |-- api/
|       |-- ai_chat.php
|
|-- assets/
    |-- css/style.css
    |-- js/main.js


======================================================================
4. CÔNG NGHỆ SỬ DỤNG
======================================================================

Frontend:
- HTML5
- CSS3
- JavaScript
- Bootstrap 5
- Font Awesome

Backend:
- PHP

Database:
- MySQL là cơ sở dữ liệu chính khi chạy trên XAMPP.
- SQLite được hỗ trợ làm phương án fallback trong code hiện tại.

Công cụ:
- XAMPP
- Visual Studio Code
- Figma


======================================================================
5. CÁC CHỨC NĂNG ĐÃ CÓ
======================================================================

5.1. Quản lý phòng
- Thêm phòng
- Sửa phòng
- Xóa phòng
- Quản lý số phòng
- Quản lý loại phòng
- Quản lý giá phòng
- Quản lý sức chứa
- Quản lý tiện nghi
- Quản lý mô tả
- Quản lý hình ảnh
- Quản lý chi nhánh/tỉnh thành
- Trạng thái: Trống / Đang có khách / Bảo trì

File chính:
admin/rooms.php


5.2. Tìm kiếm phòng theo ngày
Khách hàng có thể:
- Chọn ngày nhận phòng
- Chọn ngày trả phòng
- Chọn số lượng khách
- Chọn chi nhánh
- Xem các phòng phù hợp
- Xem giá theo đêm
- Xem tổng tiền dự kiến

Hệ thống kiểm tra khoảng thời gian đặt phòng để hạn chế
trùng lịch.

File chính:
search.php
includes/functions.php


5.3. Đặt phòng trực tuyến
Khách hàng có thể:
- Chọn phòng
- Nhập họ tên
- Nhập số điện thoại
- Nhập email
- Nhập CCCD/CMND
- Nhập địa chỉ
- Chọn ngày nhận/trả
- Nhập ghi chú
- Xem tổng số đêm
- Xem tổng tiền
- Gửi yêu cầu đặt phòng

Khi gửi:
1. Kiểm tra ngày hợp lệ
2. Kiểm tra lại phòng còn trống
3. Tìm hoặc tạo thông tin khách hàng
4. Tính tiền
5. Sinh mã đặt phòng
6. Tạo booking với trạng thái pending
7. Chuyển sang trang xác nhận


5.4. Quản lý đơn đặt phòng
Trạng thái hiện tại:
- pending: Chờ xác nhận
- confirmed: Đã xác nhận
- checked_in: Đang ở
- checked_out: Đã trả phòng
- cancelled: Đã hủy

Nhân viên có thể:
- Xác nhận đơn
- Check-in
- Check-out
- Chọn phương thức thanh toán
- Hủy đơn

File chính:
admin/bookings.php


5.5. Quản lý khách hàng
Hệ thống lưu:
- Họ tên
- Số điện thoại
- Email
- CCCD/CMND
- Địa chỉ
- Số lần đặt phòng
- Tổng số tiền đã chi
- Lịch sử đặt phòng

File chính:
admin/customers.php


5.6. Tính tiền lưu trú
Công thức hiện tại:

Số đêm = Ngày trả phòng - Ngày nhận phòng

Tổng tiền = Số đêm x Đơn giá phòng / đêm

Ví dụ:
Ngày nhận: 25/09/2026
Ngày trả: 28/09/2026
Số đêm: 3
Đơn giá: 1.200.000 VNĐ
Tổng tiền: 3.600.000 VNĐ


5.7. Thanh toán
Khi check-out:
- Cập nhật booking thành checked_out
- Cập nhật phòng thành available
- Ghi nhận khoản thanh toán
- Lưu phương thức thanh toán

Phương thức hiện tại:
- Tiền mặt
- Chuyển khoản
- Thẻ
- MoMo


5.8. Thống kê doanh thu
Hệ thống hiện có:
- Tổng doanh thu
- Doanh thu tháng
- Doanh thu năm
- Số đơn hoàn tất
- Biểu đồ doanh thu theo tháng
- Phân loại trạng thái đơn


5.9. Quản lý thu - chi
Ngoài yêu cầu doanh thu, hệ thống có thêm module:
- Phiếu thu
- Phiếu chi
- Tổng thu
- Tổng chi
- Lợi nhuận ròng
- Lọc theo năm
- Lọc theo tháng
- Lọc theo loại phiếu
- Lọc theo danh mục
- Đồng bộ doanh thu từ booking đã check-out


5.10. Tra cứu đặt phòng
Khách hàng có thể tra cứu bằng:
- Mã đặt phòng
- Số điện thoại

File:
lookup.php


5.11. Trợ lý AI
Source hiện tại có widget/API trợ lý AI:
- includes/ai_chat_widget.php
- api/ai_chat.php
- admin/api/ai_chat.php

Chức năng này nên được xem là chức năng mở rộng, không phải chức năng
bắt buộc của đề tài.


======================================================================
6. CƠ SỞ DỮ LIỆU
======================================================================

Các bảng chính:

1. users
- id
- username
- password
- fullname
- role
- created_at

Dùng cho tài khoản quản trị/nhân viên.

2. room_types
- id
- name
- description
- base_price
- max_guests
- created_at

3. rooms
- id
- room_number
- room_type_id
- price_per_night
- max_occupancy
- status
- image_url
- amenities
- description
- city
- created_at

Lưu ý:
Cột city được bổ sung tự động trong code hiện tại thông qua
ensureCityColumnExists().

4. customers
- id
- fullname
- phone
- email
- identity_card
- address
- created_at

5. bookings
- id
- booking_code
- customer_id
- room_id
- check_in
- check_out
- total_nights
- total_amount
- status
- notes
- created_at

6. payments
- id
- booking_id
- amount
- payment_method
- payment_date
- notes

7. finances
- id
- type
- category
- amount
- transaction_date
- description
- reference_code
- created_at


======================================================================
7. QUAN HỆ NGHIỆP VỤ
======================================================================

Room Type 1 ---- N Room

Customer 1 ---- N Booking

Room 1 ---- N Booking

Booking 1 ---- N Payment

Booking/Service ---- Finance

Luồng chính:

Khách hàng
   |
   v
Tìm phòng
   |
   v
Kiểm tra ngày + sức chứa + lịch đặt
   |
   v
Chọn phòng
   |
   v
Nhập thông tin khách hàng
   |
   v
Tính số đêm + tổng tiền
   |
   v
Tạo Booking (pending)
   |
   v
Nhân viên xác nhận
   |
   v
confirmed
   |
   v
Check-in
   |
   v
checked_in
   |
   v
Check-out + thanh toán
   |
   v
checked_out
   |
   v
Ghi nhận doanh thu
   |
   v
Thống kê


======================================================================
8. QUY TẮC KIỂM TRA PHÒNG TRỐNG
======================================================================

Hệ thống sử dụng quy tắc giao nhau của hai khoảng thời gian:

check_in của booking cũ < check_out của booking mới
VÀ
check_out của booking cũ > check_in của booking mới

Nếu điều kiện trên đúng thì hai booking bị trùng thời gian.

Các booking được xem là đang giữ phòng:
- pending
- confirmed
- checked_in

Booking cancelled và checked_out không còn khóa lịch phòng.

Điều này phù hợp với nghiệp vụ đặt phòng theo ngày/đêm.


======================================================================
9. GIAO DIỆN FIGMA CẦN THIẾT KẾ
======================================================================

A. CUSTOMER UI

01. Trang chủ
- Header
- Hero
- Form tìm phòng
- Chọn chi nhánh
- Ngày nhận/trả
- Số khách
- Danh sách phòng
- Footer

02. Tìm kiếm phòng
- Bộ lọc
- Chi nhánh
- Ngày nhận
- Ngày trả
- Số khách
- Danh sách phòng khả dụng
- Giá theo đêm
- Tổng tiền dự kiến

03. Chi tiết phòng
- Ảnh phòng
- Tên loại phòng
- Số phòng
- Giá
- Sức chứa
- Tiện nghi
- Mô tả
- Nút đặt phòng

04. Đặt phòng
- Thông tin khách hàng
- Thời gian lưu trú
- Thông tin phòng
- Chi tiết tiền
- Tổng tiền
- Nút xác nhận

05. Đặt phòng thành công
- Mã đặt phòng
- Thông tin phòng
- Ngày nhận/trả
- Tổng tiền
- Nút tra cứu

06. Tra cứu đặt phòng
- Mã đặt phòng hoặc số điện thoại
- Kết quả booking
- Trạng thái
- Thông tin lưu trú
- Tổng tiền


B. ADMIN / STAFF UI

07. Đăng nhập quản trị

08. Dashboard
- Tổng phòng
- Phòng đang có khách
- Phòng trống
- Đơn chờ xác nhận
- Đơn gần đây

09. Quản lý phòng
- Danh sách
- Thêm
- Sửa
- Xóa
- Trạng thái
- Chi nhánh

10. Quản lý đặt phòng
- Danh sách booking
- Bộ lọc trạng thái
- Xác nhận
- Check-in
- Check-out
- Hủy

11. Quản lý khách hàng
- Danh sách
- Sửa thông tin
- Lịch sử đặt phòng
- Tổng chi tiêu

12. Quản lý thu - chi
- Tổng thu
- Tổng chi
- Lợi nhuận
- Danh sách giao dịch
- Bộ lọc

13. Thống kê doanh thu
- Doanh thu theo tháng
- Doanh thu theo năm
- Trạng thái booking
- Biểu đồ


======================================================================
10. ĐÁNH GIÁ LOGIC HỆ THỐNG HIỆN TẠI
======================================================================

Đánh giá tổng thể:

HỆ THỐNG ĐANG ĐI ĐÚNG HƯỚNG VÀ CÓ LOGIC NGHIỆP VỤ KHÁ TỐT cho phạm vi
đồ án chuyên ngành.

Các phần đang hợp lý:
- Có tách Customer UI và Admin/Staff UI.
- Có room_types và rooms riêng.
- Booking liên kết với customer và room.
- Có kiểm tra trùng lịch.
- Có trạng thái booking theo quy trình thực tế.
- Check-in làm phòng thành occupied.
- Check-out làm phòng thành available.
- Có bảng payments.
- Có thống kê doanh thu.
- Có module thu - chi mở rộng.
- Có tra cứu booking.
- Có transaction khi tạo booking và check-out.
- Có prepared statement ở các thao tác dữ liệu quan trọng.
- Source code hiện tại đã lint PHP thành công.


======================================================================
11. CÁC ĐIỂM CẦN SỬA TRƯỚC KHI CHỐT ĐỒ ÁN
======================================================================

Đây là các điểm nên ưu tiên chỉnh để hệ thống logic và dễ bảo vệ hơn.

1. PHÂN QUYỀN ADMIN / STAFF

Hiện admin_header.php chỉ kiểm tra có session user_id.
Điều này có nghĩa là chỉ cần đăng nhập là có thể truy cập các trang
quản trị.

Nên bổ sung:
- Admin: toàn quyền
- Staff: quản lý booking, phòng, khách hàng
- Các chức năng cấu hình/thu chi nếu muốn thì giới hạn cho Admin

Đây là điểm nên sửa.


2. THIẾU TÀI KHOẢN KHÁCH HÀNG

Code hiện tại chưa có hệ thống đăng ký/đăng nhập cho khách hàng.
Khách đặt phòng trực tiếp bằng thông tin cá nhân.

Điều này KHÔNG sai nếu cậu xác định hệ thống là:
"Khách đặt phòng không cần tài khoản".

Khi đó README/Figma không nên ghi rằng khách hàng bắt buộc phải đăng ký
và đăng nhập.

Nếu muốn làm hệ thống hoàn chỉnh hơn, có thể bổ sung:
- Đăng ký khách hàng
- Đăng nhập
- Trang tài khoản
- Lịch sử đặt phòng theo tài khoản

Nhưng đây là chức năng mở rộng, không bắt buộc theo 6 yêu cầu chính.


3. CỘT CITY CHƯA NẰM TRONG schema.sql

Code hiện tại tự động tạo cột city bằng ensureCityColumnExists().

Cách này chạy được nhưng không đẹp về mặt thiết kế database.

Nên đưa city trực tiếp vào schema.sql:

city VARCHAR(100) DEFAULT 'TP. Hồ Chí Minh'

Sau đó có thể giảm bớt logic tự ALTER TABLE trong lúc chạy.


4. QUẢN LÝ LOẠI PHÒNG CHƯA TÁCH THÀNH TRANG RIÊNG

Database có room_types và admin/rooms.php có sử dụng loại phòng,
nhưng chưa có trang riêng kiểu:

admin/room-types.php

Nếu muốn đúng với sơ đồ chức năng ban đầu, có thể thêm trang này.

Tuy nhiên với quy mô đồ án hiện tại, quản lý loại phòng ngay trong
quản lý phòng vẫn có thể chấp nhận.


5. KIỂM TRA NGÀY Ở search.php NÊN CHẶT HƠN

booking.php đã kiểm tra:
Ngày trả phải sau ngày nhận.

search.php hiện tính nights ngay cả khi ngày không hợp lệ.

Nên bổ sung:
- check_in >= hôm nay
- check_out > check_in
- guests >= 1
- guests không vượt giới hạn cho phép


6. TÌNH TRẠNG PHÒNG VÀ LỊCH ĐẶT NÊN THỐNG NHẤT

getAvailableRooms() loại phòng maintenance nhưng không trực tiếp loại
phòng có status occupied.

Lịch booking lại được kiểm tra bằng isRoomAvailable().

Logic hiện tại vẫn hoạt động trong trường hợp booking có đầy đủ dữ liệu,
nhưng nên thống nhất quy tắc:

- maintenance -> không cho đặt
- booking overlap -> không cho đặt
- available -> có thể đặt
- occupied -> chỉ dùng cho trạng thái hiện tại khi khách đang ở

Không nên để admin đặt occupied thủ công rồi hệ thống vẫn xem phòng đó
là có thể đặt nếu không có booking tương ứng.


7. CHỐNG ĐẶT TRÙNG TRONG TRƯỜNG HỢP ĐỒNG THỜI

Hiện hệ thống:
- kiểm tra phòng trống
- sau đó mới insert booking trong transaction.

Với đồ án sinh viên là ổn về mặt mô phỏng, nhưng về hệ thống thực tế
cần cơ chế khóa/constraint phù hợp để tránh hai người đặt cùng một
phòng cùng lúc.

Có thể ghi đây là hướng phát triển.


8. MODULE DOANH THU VÀ THU - CHI CẦN PHÂN BIỆT RÕ

revenue.php:
Doanh thu từ các booking đã checked_out.

finance.php:
Theo dõi cả thu và chi, sau đó tính lợi nhuận ròng.

Đây là hai khái niệm khác nhau và việc có cả hai module là hợp lý.

Trong báo cáo cần giải thích:

Doanh thu = Tổng tiền từ các booking hoàn tất.

Lợi nhuận ròng = Tổng thu - Tổng chi.


9. SQL CỦA revenue/finance ĐANG HỖN HỢP SQLITE VÀ MYSQL

Một số truy vấn hiện tại sử dụng cả:
- strftime() của SQLite
- DATE_FORMAT() của MySQL

Trong khi config mặc định ưu tiên MySQL.

Đây là điểm kỹ thuật nên sửa trước khi demo chính thức.

Nên chọn một database chính cho đồ án.
Nếu dùng XAMPP thì nên chốt MySQL và viết truy vấn theo MySQL,
thay vì phải xử lý song song MySQL/SQLite.


10. CREDENTIAL MẶC ĐỊNH CHỈ DÙNG CHO DEMO

Tài khoản demo được tạo trong database.

Khi nộp hoặc triển khai thật:
- Không hiển thị mật khẩu mặc định trên giao diện.
- Không để mật khẩu demo trong source production.
- Có thể đổi mật khẩu sau khi cài đặt.


======================================================================
12. ĐỀ XUẤT KIẾN TRÚC CUỐI CÙNG
======================================================================

Người dùng
   |
   +------------------------------+
   |                              |
   v                              v
Customer UI                  Admin / Staff UI
   |                              |
   +---------------+--------------+
                   |
                   v
            PHP Business Logic
                   |
        +----------+----------+
        |          |          |
        v          v          v
      Rooms     Bookings    Customers
        |          |
        |          +------ Payments
        |
        +---------------- Finance / Revenue
                   |
                   v
                 MySQL


======================================================================
13. THỨ TỰ LÀM FIGMA
======================================================================

Nên thiết kế theo thứ tự:

PHẦN 1 - DESIGN SYSTEM
1. Color
2. Typography
3. Button
4. Input
5. Select
6. Card
7. Badge
8. Table
9. Modal
10. Header
11. Sidebar

PHẦN 2 - CUSTOMER
12. Trang chủ
13. Tìm kiếm phòng
14. Danh sách phòng
15. Chi tiết phòng
16. Đặt phòng
17. Đặt phòng thành công
18. Tra cứu đặt phòng

PHẦN 3 - ADMIN/STAFF
19. Login
20. Dashboard
21. Quản lý phòng
22. Quản lý đặt phòng
23. Quản lý khách hàng
24. Quản lý thu - chi
25. Thống kê doanh thu


======================================================================
14. KẾT LUẬN ĐÁNH GIÁ
======================================================================

Phiên bản hiện tại đã có nền tảng tốt để phát triển thành đồ án
chuyên ngành.

Luồng nghiệp vụ chính hiện tại:

Tìm phòng
   -> Kiểm tra phòng trống
   -> Chọn phòng
   -> Nhập khách hàng
   -> Tính tiền
   -> Tạo booking
   -> Xác nhận
   -> Check-in
   -> Check-out
   -> Thanh toán
   -> Doanh thu

Luồng trên phù hợp với yêu cầu giảng viên.

Trước khi chốt Figma và báo cáo, ưu tiên sửa 5 việc:

1. Chốt MySQL là database chính.
2. Sửa truy vấn revenue/finance cho MySQL.
3. Bổ sung phân quyền Admin/Staff.
4. Đưa city vào schema.sql.
5. Chốt rõ khách hàng "không cần tài khoản" hoặc bổ sung đăng nhập
   khách hàng.

Sau 5 việc này, có thể chốt Figma, ERD, Use Case và bắt đầu hoàn thiện
giao diện/lập trình theo thiết kế.


======================================================================
15. PHẠM VI BẮT BUỘC VÀ CHỨC NĂNG MỞ RỘNG
======================================================================

BẮT BUỘC THEO ĐỀ TÀI:
- Quản lý phòng
- Tìm kiếm phòng theo ngày
- Đặt phòng trực tuyến
- Quản lý khách hàng
- Tính tiền theo thời gian lưu trú
- Thống kê doanh thu

ĐÃ CÓ THÊM:
- Check-in / Check-out
- Thanh toán
- Quản lý thu - chi
- Lọc theo chi nhánh
- Tra cứu đơn đặt phòng
- Trợ lý AI

CÓ THỂ PHÁT TRIỂN SAU:
- Tài khoản khách hàng
- Thanh toán online thật
- Email xác nhận
- Thông báo
- Quản lý dịch vụ khách sạn
- Mã giảm giá
- Đánh giá phòng
- Báo cáo nâng cao
- Phân quyền chi tiết hơn


======================================================================
HẾT README
======================================================================
