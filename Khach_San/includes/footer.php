    <!-- Footer Section -->
    <footer class="py-5 text-white" id="lienhe" style="background: linear-gradient(180deg, #181342 0%, #0f0c29 100%); border-top: 1px solid rgba(255,255,255,0.08);">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-4">
                    <h5 class="fw-bold mb-3"><i class="fa-solid fa-star me-2 text-warning"></i>SÀI GÒN STAR HOTEL</h5>
                    <p class="text-secondary small">
                        Hệ thống đặt phòng khách sạn trực tuyến hiện đại. Hỗ trợ kiểm tra phòng trống theo thời gian thực, tự động tính phí lưu trú và quản lý doanh thu hiệu quả.
                    </p>
                </div>
                <div class="col-lg-4">
                    <h6 class="fw-bold mb-3">Thông Tin Liên Hệ</h6>
                    <ul class="list-unstyled text-secondary small mb-0">
                        <li class="mb-2"><i class="fa-solid fa-location-dot me-2 text-primary"></i>Địa chỉ: 123 Hai Bà Trưng, Phường Bến Nghé, Quận 1, TP. Hồ Chí Minh</li>
                        <li class="mb-2"><i class="fa-solid fa-user-tie me-2 text-primary"></i>Sinh Viên Thực Hiện: <strong> Phạm Văn Bi</strong></li>
                        <li class="mb-2"><i class="fa-solid fa-envelope me-2 text-primary"></i>Email: phamvanbi@gmail.com</li>
                        <li><i class="fa-solid fa-phone me-2 text-primary"></i>Hotline: 0385 063701</li>
                    </ul>
                </div>
                <div class="col-lg-4">
                    <h6 class="fw-bold mb-3">Tính Năng Hệ Thống</h6>
                    <ul class="list-unstyled text-secondary small mb-0">
                        <li class="mb-1"><i class="fa-solid fa-check text-success me-2"></i>Hệ thống 40 phòng nghỉ tiện nghi 6 hạng phòng</li>
                        <li class="mb-1"><i class="fa-solid fa-check text-success me-2"></i>Tìm kiếm phòng khả dụng theo ngày</li>
                        <li class="mb-1"><i class="fa-solid fa-check text-success me-2"></i>Đặt phòng trực tuyến & tính tổng tiền</li>
                        <li class="mb-1"><i class="fa-solid fa-check text-success me-2"></i>Quản lý thông tin khách hàng</li>
                        <li><i class="fa-solid fa-check text-success me-2"></i>Thống kê báo cáo doanh thu & biểu đồ</li>
                    </ul>
                </div>
            </div>
            <hr class="border-secondary my-4">
            <div class="text-center text-secondary small">
                &copy; <?php echo date('Y'); ?> Sài Gòn Star Hotel System - Hệ Thống Khách Sạn & Resort Nghỉ Dưỡng.
            </div>
        </div>
    </footer>

    <!-- AI Chatbot Widget -->
    <?php require_once __DIR__ . '/ai_chat_widget.php'; ?>

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Custom JS -->
    <script src="assets/js/main.js?v=<?php echo filemtime(__DIR__ . '/../assets/js/main.js'); ?>"></script>
</body>
</html>

