<?php
require_once __DIR__ . '/includes/functions.php';

$pdo = getDBConnection();
ensureCityColumnExists($pdo);
ensureCccdImageColumnExists($pdo);

$error = '';
$success = '';

if (isset($_SESSION['customer_id'])) {
    header("Location: index.php");
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $fullname = cleanInput($_POST['fullname'] ?? '');
    $phone = cleanInput($_POST['phone'] ?? '');
    $email = cleanInput($_POST['email'] ?? '');
    $dateOfBirth = cleanInput($_POST['date_of_birth'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $identityCard = cleanInput($_POST['identity_card'] ?? '');
    $address = cleanInput($_POST['address'] ?? '');

    // --- Xử lý upload ảnh CCCD ---
    $cccdImagePath = null;
    if (!empty($_FILES['cccd_image']['name'])) {
        $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
        $maxSize = 5 * 1024 * 1024; // 5MB

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $_FILES['cccd_image']['tmp_name']);
        finfo_close($finfo);

        if ($_FILES['cccd_image']['error'] !== UPLOAD_ERR_OK) {
            $error = "Lỗi khi tải lên ảnh CCCD. Vui lòng thử lại.";
        } elseif (!in_array($mimeType, $allowedTypes)) {
            $error = "Ảnh CCCD không hợp lệ. Chỉ chấp nhận JPG, PNG hoặc WebP.";
        } elseif ($_FILES['cccd_image']['size'] > $maxSize) {
            $error = "Ảnh CCCD quá lớn. Vui lòng chọn ảnh nhỏ hơn 5MB.";
        } else {
            $ext = strtolower(pathinfo($_FILES['cccd_image']['name'], PATHINFO_EXTENSION));
            $filename = 'cccd_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            $uploadDir = __DIR__ . '/uploads/cccd/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            if (move_uploaded_file($_FILES['cccd_image']['tmp_name'], $uploadDir . $filename)) {
                $cccdImagePath = 'uploads/cccd/' . $filename;
            } else {
                $error = "Không thể lưu ảnh CCCD. Vui lòng thử lại.";
            }
        }
    }

    if (empty($error)) {
        if (empty($fullname) || empty($phone) || empty($password)) {
            $error = "Vui lòng điền đầy đủ các thông tin bắt buộc (*).";
        } elseif ($dateOfBirth !== '' && !isValidDateOfBirth($dateOfBirth)) {
            $error = "Ngày sinh không hợp lệ.";
        } elseif ($password !== $confirmPassword) {
            $error = "Mật khẩu xác nhận không trùng khớp!";
        } elseif (strlen($password) < 6) {
            $error = "Mật khẩu phải có ít nhất 6 ký tự.";
        } else {
            // Check if phone already registered
            $stmtChk = $pdo->prepare("SELECT * FROM customers WHERE phone = ?");
            $stmtChk->execute([$phone]);
            $existing = $stmtChk->fetch();

            $hashedPassword = password_hash($password, PASSWORD_BCRYPT);

            if ($existing) {
                if (!empty($existing['password'])) {
                    $error = "Số điện thoại này đã được đăng ký tài khoản. Vui lòng Đăng nhập!";
                } else {
                    // Update password & details for pre-existing customer record
                    $dateOfBirth = $dateOfBirth ?: ($existing['date_of_birth'] ?? null);
                    $stmtUpd = $pdo->prepare("UPDATE customers SET fullname = ?, email = ?, password = ?, date_of_birth = ?, identity_card = ?, address = ?, cccd_image = ? WHERE id = ?");
                    $stmtUpd->execute([$fullname, $email, $hashedPassword, $dateOfBirth, $identityCard, $address, $cccdImagePath, $existing['id']]);
                    
                    $_SESSION['customer_id'] = $existing['id'];
                    $_SESSION['customer_name'] = $fullname;
                    $_SESSION['customer_phone'] = $phone;
                    $_SESSION['customer_email'] = $email;

                    header("Location: index.php?msg=register_success");
                    exit;
                }
            } else {
                // Insert new customer record
                $stmtIns = $pdo->prepare("INSERT INTO customers (fullname, phone, email, password, date_of_birth, identity_card, address, cccd_image) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $stmtIns->execute([$fullname, $phone, $email, $hashedPassword, $dateOfBirth ?: null, $identityCard, $address, $cccdImagePath]);
                $newId = $pdo->lastInsertId();

                $_SESSION['customer_id'] = $newId;
                $_SESSION['customer_name'] = $fullname;
                $_SESSION['customer_phone'] = $phone;
                $_SESSION['customer_email'] = $email;

                header("Location: index.php?msg=register_success");
                exit;
            }
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-6">
            <div class="card border-0 shadow-lg rounded-4 p-4 p-md-5">
                <div class="text-center mb-4">
                    <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 65px; height: 65px;">
                        <i class="fa-solid fa-user-plus fs-2"></i>
                    </div>
                    <h3 class="fw-bold text-dark">Đăng Ký Tài Khoản Khách Hàng</h3>
                    <p class="text-muted small">Tạo tài khoản để đặt phòng nhanh chóng và quản lý đơn đặt tiện lợi</p>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger border-0 shadow-sm rounded-4 mb-4">
                        <i class="fa-solid fa-circle-exclamation me-2"></i><?php echo $error; ?>
                    </div>
                <?php endif; ?>

                <form action="register.php" method="POST" enctype="multipart/form-data" autocomplete="off">
                    <div class="mb-3">
                        <label for="fullname" class="form-label fw-bold">Họ và Tên <span class="text-danger">*</span></label>
                        <input type="text" class="form-control form-control-lg rounded-3 fs-6" id="fullname" name="fullname" placeholder="Ví dụ: Nguyễn Văn A" value="<?php echo htmlspecialchars($_POST['fullname'] ?? ''); ?>" autocomplete="off" required>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="phone" class="form-label fw-bold">Số Điện Thoại <span class="text-danger">*</span></label>
                            <input type="tel" class="form-control form-control-lg rounded-3 fs-6" id="phone" name="phone" placeholder="09xxxx____" value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>" autocomplete="off" required>
                        </div>
                        <div class="col-md-6">
                            <label for="email" class="form-label fw-bold">Địa Chỉ Email</label>
                            <input type="email" class="form-control form-control-lg rounded-3 fs-6" id="email" name="email" placeholder="name@example.com" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" autocomplete="off">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="date_of_birth" class="form-label fw-bold">Ngày sinh</label>
                        <input type="date" class="form-control form-control-lg rounded-3 fs-6" id="date_of_birth" name="date_of_birth" value="<?php echo htmlspecialchars($_POST['date_of_birth'] ?? ''); ?>">
                        <small class="text-muted">Dùng để xác minh voucher BIRTHDAYSTAR (không bắt buộc).</small>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="password" class="form-label fw-bold">Mật Khẩu <span class="text-danger">*</span></label>
                            <input type="password" class="form-control form-control-lg rounded-3 fs-6" id="password" name="password" placeholder="Tối thiểu 6 ký tự" autocomplete="off" required>
                        </div>
                        <div class="col-md-6">
                            <label for="confirm_password" class="form-label fw-bold">Xác Nhận Mật Khẩu <span class="text-danger">*</span></label>
                            <input type="password" class="form-control form-control-lg rounded-3 fs-6" id="confirm_password" name="confirm_password" placeholder="Nhập lại mật khẩu" autocomplete="off" required>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="identity_card" class="form-label fw-bold">Số CCCD / CMND</label>
                            <input type="text" class="form-control form-control-lg rounded-3 fs-6" id="identity_card" name="identity_card" placeholder="Căn cước công dân" value="<?php echo htmlspecialchars($_POST['identity_card'] ?? ''); ?>" autocomplete="off">
                        </div>
                        <div class="col-md-6">
                            <label for="address" class="form-label fw-bold">Địa Chỉ Thường Trú</label>
                            <input type="text" class="form-control form-control-lg rounded-3 fs-6" id="address" name="address" placeholder="Tỉnh / Thành phố" value="<?php echo htmlspecialchars($_POST['address'] ?? ''); ?>" autocomplete="off">
                        </div>
                    </div>

                    <!-- Upload ảnh CCCD -->
                    <div class="mb-4">
                        <label class="form-label fw-bold">
                            <i class="fa-solid fa-id-card me-1 text-primary"></i>Ảnh Căn Cước Công Dân
                            <span class="text-muted fw-normal small ms-1">(Không bắt buộc)</span>
                        </label>
                        <div class="cccd-upload-area border rounded-3 p-3" id="cccdUploadArea" style="border-style: dashed !important; border-color: #dee2e6; cursor: pointer; transition: all 0.2s;">
                            <div id="cccdPlaceholder" class="text-center py-2">
                                <i class="fa-solid fa-cloud-arrow-up fs-2 text-muted mb-2 d-block"></i>
                                <p class="mb-1 text-muted small">Kéo thả hoặc <span class="text-primary fw-bold">chọn ảnh</span></p>
                                <p class="mb-0 text-muted" style="font-size: 0.75rem;">JPG, PNG, WebP &bull; Tối đa 5MB</p>
                            </div>
                            <div id="cccdPreview" class="d-none">
                                <div class="d-flex align-items-center gap-3">
                                    <img id="cccdPreviewImg" src="" alt="Preview CCCD" class="rounded-2 border" style="width: 120px; height: 76px; object-fit: cover;">
                                    <div class="flex-grow-1">
                                        <p id="cccdFileName" class="mb-1 small fw-bold text-dark text-truncate" style="max-width: 180px;"></p>
                                        <p id="cccdFileSize" class="mb-2 text-muted" style="font-size: 0.75rem;"></p>
                                        <button type="button" class="btn btn-sm btn-outline-danger rounded-pill" id="cccdRemoveBtn">
                                            <i class="fa-solid fa-trash-can me-1"></i>Xóa ảnh
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <input type="file" id="cccd_image" name="cccd_image" accept="image/jpeg,image/jpg,image/png,image/webp" class="d-none">
                        </div>
                        <div class="form-text text-muted mt-1">
                            <i class="fa-solid fa-shield-halved me-1 text-success"></i>Ảnh được mã hóa và bảo mật. Chỉ dùng để xác thực danh tính khi nhận phòng.
                        </div>
                    </div>

                    <button type="submit" class="btn btn-accent btn-lg w-100 fw-bold rounded-3 py-3 shadow-sm mb-3">
                        <i class="fa-solid fa-user-plus me-2"></i>Hoàn Tất Đăng Ký
                    </button>

                    <div class="text-center text-muted small">
                        Đã có tài khoản? <a href="login.php" class="fw-bold text-primary text-decoration-none">Đăng nhập ngay</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    const area = document.getElementById('cccdUploadArea');
    const input = document.getElementById('cccd_image');
    const placeholder = document.getElementById('cccdPlaceholder');
    const preview = document.getElementById('cccdPreview');
    const previewImg = document.getElementById('cccdPreviewImg');
    const fileName = document.getElementById('cccdFileName');
    const fileSize = document.getElementById('cccdFileSize');
    const removeBtn = document.getElementById('cccdRemoveBtn');

    function formatBytes(bytes) {
        if (bytes < 1024) return bytes + ' B';
        if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
        return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
    }

    function showPreview(file) {
        if (!file) return;
        const reader = new FileReader();
        reader.onload = function (e) {
            previewImg.src = e.target.result;
        };
        reader.readAsDataURL(file);
        fileName.textContent = file.name;
        fileSize.textContent = formatBytes(file.size);
        placeholder.classList.add('d-none');
        preview.classList.remove('d-none');
        area.style.borderColor = '#0d6efd';
        area.style.background = '#f0f5ff';
    }

    function resetUpload() {
        input.value = '';
        previewImg.src = '';
        placeholder.classList.remove('d-none');
        preview.classList.add('d-none');
        area.style.borderColor = '#dee2e6';
        area.style.background = '';
    }

    area.addEventListener('click', function (e) {
        if (e.target !== removeBtn && !removeBtn.contains(e.target)) {
            input.click();
        }
    });

    input.addEventListener('change', function () {
        if (this.files && this.files[0]) {
            showPreview(this.files[0]);
        }
    });

    removeBtn.addEventListener('click', function (e) {
        e.stopPropagation();
        resetUpload();
    });

    // Drag & drop
    area.addEventListener('dragover', function (e) {
        e.preventDefault();
        area.style.borderColor = '#0d6efd';
        area.style.background = '#f0f5ff';
    });

    area.addEventListener('dragleave', function () {
        if (preview.classList.contains('d-none')) {
            area.style.borderColor = '#dee2e6';
            area.style.background = '';
        }
    });

    area.addEventListener('drop', function (e) {
        e.preventDefault();
        const file = e.dataTransfer.files[0];
        if (file && file.type.startsWith('image/')) {
            const dt = new DataTransfer();
            dt.items.add(file);
            input.files = dt.files;
            showPreview(file);
        }
    });
})();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
