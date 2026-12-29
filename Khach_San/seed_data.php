<?php
// CLI Tool to seed sample data
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/seed_helper.php';

$pdo = getDBConnection();
$driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
echo "=== SEEDING SAMPLE DATA FOR SÀI GÒN STAR HOTEL ({$driver}) ===\n";

$result = seedSampleData($pdo, 16, false);

if ($result['ok']) {
    echo "✓ Thêm thành công " . $result['customers_count'] . " khách hàng mới (gồm cả Khách có tài khoản & Khách vãng lai)!\n";
    echo "✓ Tạo thành công " . $result['bookings_count'] . " đơn đặt phòng (đủ trạng thái: chờ duyệt, đã duyệt, đang ở, đã trả, đã hủy)!\n";
    echo "✓ Đã xếp khách vào " . $result['occupied_rooms_count'] . " phòng đang lưu trú (trạng thái occupied)!\n";
    echo "✓ Doanh thu thanh toán bổ sung: " . number_format($result['revenue_added'], 0, ',', '.') . " VNĐ\n";
    echo "\nHoàn tất! Bạn có thể vào trình duyệt kiểm tra ngay tại admin/customers.php và admin/bookings.php.\n";
} else {
    echo "✗ Có lỗi xảy ra: " . $result['message'] . "\n";
}

