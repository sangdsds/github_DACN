<?php

include_once('../config/huongviviet.php');

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    if (!empty($username) && !empty($password)) {
        global $pdo;

        try {
            // 1. Tìm user trong DB
            $stmt = $pdo->prepare("SELECT * FROM users WHERE username = :u");
            $stmt->bindParam(':u', $username);
            $stmt->execute();
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            // 2. Kiểm tra mật khẩu (Dùng password_verify cho bảo mật)
            // Nếu bạn đang lưu password thô trong DB thì dùng: if ($user && $user['password'] === $password)
            if ($user && password_verify($password, $user['password'])) {

                // 3. Đăng nhập thành công -> Lưu Session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['role'] = $user['role']; // Lưu quyền vào session

                // --- XỬ LÝ PHÂN QUYỀN (Admin vs User) ---
                if ($user['role'] === 'admin') {
                    // Nếu là Admin -> Vào trang quản trị
                    header("Location: ../admin/admin.php");
                } else {
                    // Nếu là User thường -> Vào trang chủ bán hàng
                    // Khởi tạo giỏ hàng nếu chưa có
                    if (!isset($_SESSION['cart'])) {
                        $_SESSION['cart'] = [];
                    }
                    header("Location: ../index.php");
                }
                exit;
            } else {
                $error = "Tên đăng nhập hoặc mật khẩu không đúng!";
            }
        } catch (Exception $e) {
            $error = "Lỗi hệ thống: " . $e->getMessage();
        }
    } else {
        $error = "Vui lòng nhập đầy đủ thông tin!";
    }
}
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <title>Đăng nhập - Hương Vị Việt</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../css/style.css">
</head>

<body>

    <div class="container d-flex justify-content-center align-items-center" style="min-height: 100vh;">
        <div class="card auth-card shadow-lg" style="width: 400px;">
            <div class="auth-header p-4 text-center bg-light border-bottom">
                <h3 class="mb-0 fw-bold text-danger">ĐĂNG NHẬP</h3>
                <small class="text-muted">Hương Vị Việt System</small>
            </div>
            <div class="card-body p-4">
                <?php if ($error): ?>
                    <div class="alert alert-danger text-center p-2 small"><?= $error ?></div>
                <?php endif; ?>

                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold">Tên đăng nhập</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fa fa-user"></i></span>
                            <input type="text" name="username" class="form-control" required placeholder="admin hoặc user...">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold">Mật khẩu</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fa fa-lock"></i></span>
                            <input type="password" name="password" class="form-control" required placeholder="********">
                        </div>
                    </div>
                    <div class="d-grid gap-2 mt-4">
                        <button type="submit" class="btn btn-danger fw-bold py-2">ĐĂNG NHẬP</button>
                    </div>
                </form>

                <div class="text-center mt-3 small">
                    Chưa có tài khoản? <a href="register.php" class="text-danger fw-bold text-decoration-none">Đăng ký ngay</a>
                </div>
                <div class="text-center mt-2 small">
                    <a href="../index.php" class="text-secondary text-decoration-none"><i class="fa-solid fa-arrow-left"></i> Về trang chủ</a>
                </div>
                <div class="text-center mt-2 small">
                    <a href="../bttuan/bt.php" class="text-primary fw-bold text-decoration-none">
                        <i class="fa-solid fa-book-open"></i> Xem các bài tập thực hành
                    </a>
                </div>
            </div>
        </div>
    </div>



</body>

</html>