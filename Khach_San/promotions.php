<?php
require_once __DIR__ . '/includes/header.php';
?>

<!-- Banner Trang Ưu Đãi -->
<div class="container hero-saigon-container mb-5">
    <div class="hero-saigon-card text-center" style="padding: 65px 30px 75px;">
        <span class="badge bg-warning text-dark px-3 py-1-5 rounded-pill fw-bold mb-3 shadow-sm">
            <i class="fa-solid fa-gift me-1"></i> CHƯƠNG TRÌNH KHUYẾN MÃI
        </span>
        <h1 class="hero-title mb-3" style="font-size: clamp(2.2rem, 3.5vw, 3.2rem);">
            Chính Sách Ưu Đãi, Voucher & Giá Ngày Lễ Tết
        </h1>
        <p class="hero-subtitle mx-auto mb-0" style="max-width: 720px;">
            Minh bạch chính sách giảm giá, thông tin voucher ưu đãi và bảng giá hoạt động ngày Lễ Tết tại Sài Gòn Star Hotel.
        </p>
    </div>
</div>

<div class="container mb-5">

    <!-- 1. KHI NÀO KHÁCH SẠN GIẢM GIÁ? -->
    <div class="card border-0 rounded-4 shadow-sm p-4 p-md-5 mb-5 bg-white">
        <div class="text-center mb-5">
            <span class="badge bg-primary bg-opacity-10 text-primary px-3 py-1-5 rounded-pill fw-bold mb-2">TIẾT KIỆM TỐI ĐA</span>
            <h2 class="fw-bold text-dark mb-2">Khi Nào Khách Sạn Sài Gòn Star Giảm Giá?</h2>
            <p class="text-muted small mx-auto" style="max-width: 650px;">
                Chúng tôi áp dụng các chương trình ưu đãi quanh năm nhằm hỗ trợ khách hàng có kỳ nghỉ tuyệt vời với chi phí tiết kiệm nhất:
            </p>
        </div>

        <div class="row g-4">
            <!-- Đặt sớm -->
            <div class="col-lg-3 col-md-6">
                <div class="p-4 rounded-4 border bg-light h-100 text-center">
                    <div class="rounded-circle d-inline-flex align-items-center justify-content-center mx-auto mb-3 text-warning" style="width: 56px; height: 56px; background: #fffbeb;">
                        <i class="fa-solid fa-calendar-days fs-4"></i>
                    </div>
                    <h5 class="fw-bold text-dark mb-2">Đặt Trước 7 Ngày</h5>
                    <p class="text-secondary small mb-2">
                        Giảm ngay <strong>15%</strong> cho khách hàng lên kế hoạch chuyến đi sớm và hoàn tất giữ chỗ trước 7 ngày.
                    </p>
                    <span class="badge bg-warning text-dark fw-bold px-3 py-1-5 rounded-pill coupon-pill" title="Click để sao chép" onclick="copyCoupon('EARLY15', this)">Mã: EARLY15</span>
                </div>
            </div>

            <!-- Ở dài ngày -->
            <div class="col-lg-3 col-md-6">
                <div class="p-4 rounded-4 border bg-light h-100 text-center">
                    <div class="rounded-circle d-inline-flex align-items-center justify-content-center mx-auto mb-3 text-success" style="width: 56px; height: 56px; background: #ecfdf5;">
                        <i class="fa-solid fa-clock-rotate-left fs-4"></i>
                    </div>
                    <h5 class="fw-bold text-dark mb-2">Ở Từ 4 Đêm Trở Lên</h5>
                    <p class="text-secondary small mb-2">
                        Giảm đến <strong>20%</strong> cho khách công tác hoặc du lịch dài ngày, hỗ trợ dọn phòng miễn phí hàng ngày.
                    </p>
                    <span class="badge bg-success text-white fw-bold px-3 py-1-5 rounded-pill coupon-pill" title="Click để sao chép" onclick="copyCoupon('LONGSTAY20', this)">Mã: LONGSTAY20</span>
                </div>
            </div>

            <!-- Ngày sinh nhật -->
            <div class="col-lg-3 col-md-6">
                <div class="p-4 rounded-4 border bg-light h-100 text-center">
                    <div class="rounded-circle d-inline-flex align-items-center justify-content-center mx-auto mb-3 text-danger" style="width: 56px; height: 56px; background: #fef2f2;">
                        <i class="fa-solid fa-cake-candles fs-4"></i>
                    </div>
                    <h5 class="fw-bold text-dark mb-2">Tháng Sinh Nhật</h5>
                    <p class="text-secondary small mb-2">
                        Tặng bánh kem mini, set hoa tươi và giảm <strong>10%</strong> khi khách có ngày sinh trong tháng lưu trú.
                    </p>
                    <span class="badge bg-danger text-white fw-bold px-3 py-1-5 rounded-pill coupon-pill" title="Click để sao chép" onclick="copyCoupon('BIRTHDAYSTAR', this)">Mã: BIRTHDAYSTAR</span>
                </div>
            </div>

            <!-- Đặt trực tuyến -->
            <div class="col-lg-3 col-md-6">
                <div class="p-4 rounded-4 border bg-light h-100 text-center">
                    <div class="rounded-circle d-inline-flex align-items-center justify-content-center mx-auto mb-3 text-primary" style="width: 56px; height: 56px; background: #eff6ff;">
                        <i class="fa-solid fa-globe fs-4"></i>
                    </div>
                    <h5 class="fw-bold text-dark mb-2">Đặt Trực Tiếp Tại Web</h5>
                    <p class="text-secondary small mb-2">
                        Cam kết <strong>giá thấp hơn 10%</strong> so với các đại lý trung gian, miễn phí hủy phòng trước 24 giờ.
                    </p>
                    <span class="badge bg-primary text-white fw-bold px-3 py-1-5 rounded-pill">Giá tốt nhất</span>
                </div>
            </div>
        </div>
    </div>

    <!-- 2. DANH SÁCH VOUCHER KHUYẾN MÃI HIỆN CÓ -->
    <div class="mb-5">
        <div class="d-flex justify-content-between align-items-end mb-4 flex-wrap gap-2">
            <div>
                <span class="badge bg-warning bg-opacity-20 text-dark px-3 py-1-5 rounded-pill fw-bold mb-2">MÃ GIẢM GIÁ</span>
                <h3 class="fw-bold text-dark mb-1">Các Voucher Khuyến Mãi Đang Hoạt Động</h3>
                <p class="text-muted small mb-0">Sao chép mã voucher và nhập vào lúc đặt phòng trực tuyến</p>
            </div>
            <a href="search.php" class="btn btn-outline-dark btn-sm rounded-pill px-3 py-2 fw-semibold">
                Xem phòng khả dụng <i class="fa-solid fa-arrow-right ms-1"></i>
            </a>
        </div>

        <div class="row g-4">
            <!-- Voucher 1 -->
            <div class="col-lg-4 col-md-6">
                <div class="card border-0 shadow-sm rounded-4 p-4 h-100 bg-white border-top border-4 border-warning">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="badge bg-warning text-dark fw-bold">GIẢM 15%</span>
                        <span class="small text-muted">HSD: Quanh năm</span>
                    </div>
                    <h5 class="fw-bold text-dark mb-2">Voucher Đặt Phòng Sớm 7 Ngày</h5>
                    <p class="text-secondary small mb-3">
                        Áp dụng cho tất cả 6 hạng phòng. Giảm ngay 15% trên tổng hóa đơn đặt phòng.
                    </p>
                    <div class="d-flex justify-content-between align-items-center pt-3 border-top mt-auto">
                        <div class="coupon-pill" title="Click để sao chép" onclick="copyCoupon('EARLY15', this)">
                            <span>EARLY15</span>
                            <i class="fa-regular fa-copy text-primary"></i>
                        </div>
                        <a href="search.php?voucher_code=EARLY15" class="btn btn-warning btn-sm rounded-pill fw-bold text-dark px-3">
                            Dùng ngay
                        </a>
                    </div>
                </div>
            </div>

            <!-- Voucher 2 -->
            <div class="col-lg-4 col-md-6">
                <div class="card border-0 shadow-sm rounded-4 p-4 h-100 bg-white border-top border-4 border-success">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="badge bg-success text-white fw-bold">TẶNG BUFFET BÉ</span>
                        <span class="small text-muted">HSD: Quanh năm</span>
                    </div>
                    <h5 class="fw-bold text-dark mb-2">Voucher Kỳ Nghỉ Gia Đình</h5>
                    <p class="text-secondary small mb-3">
                        Áp dụng khi đặt phòng Deluxe 4 khách hoặc Executive 6 khách. Miễn phí ăn sáng buffet cho bé dưới 6 tuổi.
                    </p>
                    <div class="d-flex justify-content-between align-items-center pt-3 border-top mt-auto">
                        <div class="coupon-pill" title="Click để sao chép" onclick="copyCoupon('FAMILYSTAR', this)">
                            <span>FAMILYSTAR</span>
                            <i class="fa-regular fa-copy text-primary"></i>
                        </div>
                        <a href="search.php?guests=4&voucher_code=FAMILYSTAR" class="btn btn-success btn-sm rounded-pill fw-bold text-white px-3">
                            Dùng ngay
                        </a>
                    </div>
                </div>
            </div>

            <!-- Voucher 3 -->
            <div class="col-lg-4 col-md-6">
                <div class="card border-0 shadow-sm rounded-4 p-4 h-100 bg-white border-top border-4 border-danger">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="badge bg-danger text-white fw-bold">TẶNG RƯỢU VANG</span>
                        <span class="small text-muted">HSD: Quanh năm</span>
                    </div>
                    <h5 class="fw-bold text-dark mb-2">Voucher Trăng Mật Lãng Mạn</h5>
                    <p class="text-secondary small mb-3">
                        Tặng 1 chai vang Pháp thượng hạng, set hoa hồng tươi & nến thơm khi đặt phòng VIP Suite từ 2 đêm.
                    </p>
                    <div class="d-flex justify-content-between align-items-center pt-3 border-top mt-auto">
                        <div class="coupon-pill" title="Click để sao chép" onclick="copyCoupon('ROMANTIC26', this)">
                            <span>ROMANTIC26</span>
                            <i class="fa-regular fa-copy text-primary"></i>
                        </div>
                        <a href="search.php?guests=2&voucher_code=ROMANTIC26" class="btn btn-danger btn-sm rounded-pill fw-bold text-white px-3">
                            Dùng ngay
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 3. HOẠT ĐỘNG VÀ BẢNG GIÁ NGÀY LỄ TẾT RA SAO? -->
    <div class="card border-0 rounded-4 shadow-sm p-4 p-md-5 mb-5 bg-white">
        <div class="text-center mb-5">
            <span class="badge bg-danger bg-opacity-10 text-danger px-3 py-1-5 rounded-pill fw-bold mb-2">
                <i class="fa-solid fa-champagne-glasses me-1"></i> MINH BẠCH LỄ TẾT
            </span>
            <h2 class="fw-bold text-dark mb-2">Khách Sạn Hoạt Động & Giá Cả Ngày Lễ Tết Thế Nào?</h2>
            <p class="text-muted small mx-auto" style="max-width: 680px;">
                Sài Gòn Star Hotel cam kết <strong>niêm yết giá công khai</strong>, phụ thu minh bạch và giữ trọn vẹn chất lượng phục vụ 5 sao trong các dịp cao điểm.
            </p>
        </div>

        <!-- Quy định lễ tết -->
        <div class="row g-4 mb-5">
            <div class="col-md-6">
                <div class="p-4 rounded-4 bg-light border h-100">
                    <h5 class="fw-bold text-dark mb-3"><i class="fa-solid fa-calendar-check text-primary me-2"></i>Các Dịp Lễ Tết Áp Dụng:</h5>
                    <ul class="small text-secondary mb-0 leading-relaxed">
                        <li class="mb-2"><strong>Tết Dương Lịch:</strong> Ngày 31/12 & 01/01.</li>
                        <li class="mb-2"><strong>Tết Nguyên Đán:</strong> Từ 29 Tháng Chạp đến hết Mùng 5 Tết Âm Lịch.</li>
                        <li class="mb-2"><strong>Giỗ Tổ Hùng Vương:</strong> Ngày 10/03 Âm Lịch.</li>
                        <li class="mb-2"><strong>Đại Lễ 30/04 & 01/05:</strong> Từ 29/04 đến hết 02/05.</li>
                        <li><strong>Lễ Quốc Khánh 02/09:</strong> Từ 01/09 đến hết 03/09.</li>
                    </ul>
                </div>
            </div>

            <div class="col-md-6">
                <div class="p-4 rounded-4 bg-light border h-100">
                    <h5 class="fw-bold text-dark mb-3"><i class="fa-solid fa-gift text-warning me-2"></i>Đặc Quyền Của Khách Ngày Lễ:</h5>
                    <ul class="small text-secondary mb-0 leading-relaxed">
                        <li class="mb-2"><i class="fa-solid fa-check text-success me-2"></i><strong>Xem pháo hoa Rooftop:</strong> Miễn phí vé lên Sky Pool ngắm pháo hoa mừng năm mới/ngày lễ từ tầng cao.</li>
                        <li class="mb-2"><i class="fa-solid fa-check text-success me-2"></i><strong>Quà Tết truyền thống:</strong> Tặng phong bao lì xì may mắn & set mứt Tết đặc sản Sài Gòn.</li>
                        <li class="mb-2"><i class="fa-solid fa-check text-success me-2"></i><strong>Buffet Tết cao cấp:</strong> Bổ sung các món ăn Tết truyền thống Việt Nam & tiệc BBQ nướng.</li>
                        <li><i class="fa-solid fa-check text-success me-2"></i><strong>Không phụ thu dịch vụ:</strong> Giá nước uống minibar, giặt ủi và đưa đón sân bay giữ nguyên 100%.</li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- BẢNG SO SÁNH GIÁ NGÀY THƯỜNG VS NGÀY LỄ TẾT -->
        <h5 class="fw-bold text-dark mb-3"><i class="fa-solid fa-table-list text-primary me-2"></i>Bảng So Sánh Giá Ngày Thường & Ngày Lễ Tết</h5>
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr class="text-center small text-uppercase fw-bold">
                        <th class="py-3 text-start ps-3">Hạng Phòng Nghỉ</th>
                        <th class="py-3">Sức Chứa</th>
                        <th class="py-3 text-success">Giá Ngày Thường</th>
                        <th class="py-3 text-danger">Giá Ngày Lễ Tết</th>
                        <th class="py-3">Phụ Thu</th>
                        <th class="py-3">Hành Động</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="ps-3">
                            <strong>Phòng 1 Người</strong> <br>
                            <small class="text-muted">Standard 1 Giường 1.4m</small>
                        </td>
                        <td class="text-center"><span class="badge bg-light text-dark border">1 Khách</span></td>
                        <td class="text-center fw-bold text-success fs-6">450.000đ</td>
                        <td class="text-center fw-bold text-danger fs-6">550.000đ</td>
                        <td class="text-center small text-muted">+100.000đ (~22%)</td>
                        <td class="text-center">
                            <a href="booking.php?room_type_id=1" class="btn btn-sm btn-outline-primary rounded-pill px-3">Đặt phòng</a>
                        </td>
                    </tr>

                    <tr>
                        <td class="ps-3">
                            <strong>Phòng 2 Người</strong> <br>
                            <small class="text-muted">Superior 1 Giường King 1.8m hoặc 2 Giường đơn</small>
                        </td>
                        <td class="text-center"><span class="badge bg-light text-dark border">2 Khách</span></td>
                        <td class="text-center fw-bold text-success fs-6">750.000đ</td>
                        <td class="text-center fw-bold text-danger fs-6">900.000đ</td>
                        <td class="text-center small text-muted">+150.000đ (~20%)</td>
                        <td class="text-center">
                            <a href="booking.php?room_type_id=2" class="btn btn-sm btn-outline-primary rounded-pill px-3">Đặt phòng</a>
                        </td>
                    </tr>

                    <tr>
                        <td class="ps-3">
                            <strong>Phòng 3 Người</strong> <br>
                            <small class="text-muted">Triple 1 Giường đôi + 1 Giường đơn</small>
                        </td>
                        <td class="text-center"><span class="badge bg-light text-dark border">3 Khách</span></td>
                        <td class="text-center fw-bold text-success fs-6">950.000đ</td>
                        <td class="text-center fw-bold text-danger fs-6">1.150.000đ</td>
                        <td class="text-center small text-muted">+200.000đ (~21%)</td>
                        <td class="text-center">
                            <a href="booking.php?room_type_id=3" class="btn btn-sm btn-outline-primary rounded-pill px-3">Đặt phòng</a>
                        </td>
                    </tr>

                    <tr>
                        <td class="ps-3">
                            <strong>Phòng 4 Người</strong> <br>
                            <small class="text-muted">Deluxe Gia Đình 2 Giường đôi lớn</small>
                        </td>
                        <td class="text-center"><span class="badge bg-light text-dark border">4 Khách</span></td>
                        <td class="text-center fw-bold text-success fs-6">1.200.000đ</td>
                        <td class="text-center fw-bold text-danger fs-6">1.450.000đ</td>
                        <td class="text-center small text-muted">+250.000đ (~20%)</td>
                        <td class="text-center">
                            <a href="booking.php?room_type_id=4" class="btn btn-sm btn-outline-primary rounded-pill px-3">Đặt phòng</a>
                        </td>
                    </tr>

                    <tr>
                        <td class="ps-3">
                            <strong>Phòng 6 Người</strong> <br>
                            <small class="text-muted">Executive Tập Thể 3 Giường đôi rộng rãi</small>
                        </td>
                        <td class="text-center"><span class="badge bg-light text-dark border">6 Khách</span></td>
                        <td class="text-center fw-bold text-success fs-6">1.800.000đ</td>
                        <td class="text-center fw-bold text-danger fs-6">2.100.000đ</td>
                        <td class="text-center small text-muted">+300.000đ (~16%)</td>
                        <td class="text-center">
                            <a href="booking.php?room_type_id=5" class="btn btn-sm btn-outline-primary rounded-pill px-3">Đặt phòng</a>
                        </td>
                    </tr>

                    <tr>
                        <td class="ps-3">
                            <strong>Phòng VIP Suite Thượng Hạng</strong> <br>
                            <small class="text-muted">View Kính Panorama 180° + Bồn Tắm Jacuzzi</small>
                        </td>
                        <td class="text-center"><span class="badge bg-warning text-dark border">VIP 2 Khách</span></td>
                        <td class="text-center fw-bold text-success fs-6">2.500.000đ</td>
                        <td class="text-center fw-bold text-danger fs-6">2.900.000đ</td>
                        <td class="text-center small text-muted">+400.000đ (~16%)</td>
                        <td class="text-center">
                            <a href="booking.php?room_type_id=6" class="btn btn-sm btn-warning fw-bold text-dark rounded-pill px-3">Đặt phòng</a>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <p class="text-muted small mt-3 mb-0 fst-italic">
            * Lưu ý: Giá trên đã bao gồm thuế VAT, phí phục vụ và suất ăn sáng buffet tiêu chuẩn. Vào các dịp lễ tết, quý khách vui lòng đặt sớm trước 5-10 ngày để đảm bảo còn phòng trống.
        </p>
    </div>

</div>

<!-- Script copy coupon -->
<script>
function copyCoupon(code, el) {
    navigator.clipboard.writeText(code).then(() => {
        const originalHtml = el.innerHTML;
        el.innerHTML = `<span class="text-success"><i class="fa-solid fa-check"></i> Đã chép!</span>`;
        setTimeout(() => {
            el.innerHTML = originalHtml;
        }, 2000);
    }).catch(() => {
        alert("Mã ưu đãi của bạn: " + code);
    });
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
