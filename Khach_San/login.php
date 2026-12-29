<?php
require_once __DIR__ . '/includes/functions.php';

$pdo = getDBConnection();
ensureCityColumnExists($pdo);

$error = '';

if (isset($_SESSION['customer_id'])) {
    header("Location: index.php");
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $account = cleanInput($_POST['account'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($account) || empty($password)) {
        $error = "Vui lòng nhập Số điện thoại/Email và Mật khẩu.";
    } else {
        // Query customer by phone or email
        $stmt = $pdo->prepare("SELECT * FROM customers WHERE phone = ? OR email = ?");
        $stmt->execute([$account, $account]);
        $customer = $stmt->fetch();

        if ($customer && !empty($customer['password']) && password_verify($password, $customer['password'])) {
            $_SESSION['customer_id'] = $customer['id'];
            $_SESSION['customer_name'] = $customer['fullname'];
            $_SESSION['customer_phone'] = $customer['phone'];
            $_SESSION['customer_email'] = $customer['email'];

            header("Location: index.php?msg=login_success");
            exit;
        } else {
            $error = "Số điện thoại/Email hoặc Mật khẩu không chính xác!";
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card border-0 shadow-lg rounded-4 p-4 p-md-5">
                <div class="text-center mb-4">
                    <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 65px; height: 65px;">
                        <i class="fa-solid fa-right-to-bracket fs-2"></i>
                    </div>
                    <h3 class="fw-bold text-dark">Đăng Nhập Khách Hàng</h3>
                    <p class="text-muted small">Đăng nhập tài khoản để xem lịch sử đặt phòng & ưu đãi</p>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger border-0 shadow-sm rounded-4 mb-4">
                        <i class="fa-solid fa-circle-exclamation me-2"></i><?php echo $error; ?>
                    </div>
                <?php endif; ?>

                <form action="login.php" method="POST" autocomplete="off">
                    <div class="mb-3">
                        <label for="account" class="form-label fw-bold">Số Điện Thoại hoặc Email <span class="text-danger">*</span></label>
                        <input type="text" class="form-control form-control-lg rounded-3 fs-6" id="account" name="account" placeholder="Nhập số điện thoại hoặc email" autocomplete="off" required>
                    </div>

                    <div class="mb-4">
                        <label for="password" class="form-label fw-bold">Mật Khẩu <span class="text-danger">*</span></label>
                        <input type="password" class="form-control form-control-lg rounded-3 fs-6" id="password" name="password" placeholder="Nhập mật khẩu" autocomplete="off" required>
                    </div>

                    <button type="submit" class="btn btn-accent btn-lg w-100 fw-bold rounded-3 py-3 shadow-sm mb-3">
                        <i class="fa-solid fa-right-to-bracket me-2"></i>Đăng Nhập
                    </button>

                    <div class="text-center text-muted small">
                        Chưa có tài khoản? <a href="register.php" class="fw-bold text-primary text-decoration-none">Đăng ký ngay</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
