<?php
require_once __DIR__ . '/../includes/functions.php';

$error = '';

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = cleanInput($_POST['username']);
    $password = cleanInput($_POST['password']);

    $pdo = getDBConnection();
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['fullname'] = $user['fullname'];
        $_SESSION['role'] = $user['role'];

        header("Location: index.php");
        exit;
    } else {
        $error = "Tên đăng nhập hoặc mật khẩu không chính xác!";
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng Nhập Quản Trị - Sài Gòn Star Hotel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css?v=<?php echo filemtime(__DIR__ . '/../assets/css/style.css'); ?>">
</head>
<body class="d-flex align-items-center justify-content-center min-vh-100" style="background: linear-gradient(135deg, #0f0c29 0%, #181342 55%, #2a1469 100%);">

    <div class="card border-0 shadow-lg rounded-4 p-4 p-md-5 bg-white" style="width: 100%; max-width: 420px;">
        <div class="text-center mb-4">
            <div class="d-inline-flex align-items-center justify-content-center bg-primary bg-opacity-10 text-primary rounded-circle mb-3" style="width: 70px; height: 70px;">
                <i class="fa-solid fa-user-lock fs-2"></i>
            </div>
            <h4 class="fw-bold mb-1">Đăng Nhập Quản Trị</h4>
            <p class="text-muted small mb-0">Hệ thống Quản lý & Đặt phòng Sài Gòn Star Hotel</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger small border-0 rounded-3 mb-4">
                <i class="fa-solid fa-triangle-exclamation me-1"></i><?php echo $error; ?>
            </div>
        <?php endif; ?>

        <form action="login.php" method="POST">
            <div class="mb-3">
                <label for="username" class="form-label fw-bold">Tên Đăng Nhập</label>
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0"><i class="fa-solid fa-user text-muted"></i></span>
                    <input type="text" class="form-control bg-light border-start-0" id="username" name="username" value="admin" required>
                </div>
            </div>

            <div class="mb-4">
                <label for="password" class="form-label fw-bold">Mật Khẩu</label>
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0"><i class="fa-solid fa-key text-muted"></i></span>
                    <input type="password" class="form-control bg-light border-start-0" id="password" name="password" value="admin123" required>
                </div>
            </div>

            <button type="submit" class="btn btn-accent btn-lg w-100 fw-bold shadow-sm mb-3">
                <i class="fa-solid fa-right-to-bracket me-2"></i>Đăng Nhập
            </button>

            <div class="text-center text-muted small">
                Tài khoản mặc định: <strong>admin</strong> / <strong>admin123</strong>
            </div>

            <hr class="my-3">
            <div class="text-center">
                <a href="../index.php" class="text-decoration-none text-muted small"><i class="fa-solid fa-arrow-left me-1"></i> Quay về trang chủ website</a>
            </div>
        </form>
    </div>

</body>
</html>

