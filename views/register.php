<?php

include_once '../config/huongviviet.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullname = trim($_POST['fullname']);
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_pwd = $_POST['confirm_password'];

    // 1. Kiểm tra rỗng
    if (empty($username) || empty($password) || empty($email)) {
        $error = "Vui lòng điền đầy đủ thông tin bắt buộc.";

    // 2. Kiểm tra username: không bắt đầu bằng số hoặc ký tự đặc biệt
    } elseif (!preg_match('/^[a-zA-Z][a-zA-Z0-9_]*$/', $username)) {
        $error = "Username phải bắt đầu bằng chữ cái và chỉ chứa chữ cái, số, gạch dưới.";

    // 3. Kiểm tra password: ít nhất 1 chữ hoa, 1 chữ thường, 1 ký tự đặc biệt
    } elseif (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*[\W_]).+$/', $password)) {
        $error = "Mật khẩu phải có ít nhất 1 chữ hoa, 1 chữ thường và 1 ký tự đặc biệt.";

    // 4. Kiểm tra confirm password
    } elseif ($password !== $confirm_pwd) {
        $error = "Mật khẩu xác nhận không khớp.";

    // 5. Kiểm tra email hợp lệ
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Email không hợp lệ.";

    } else {
        // --- SỬA LẠI KẾT NỐI (Dùng PDO) ---
        global $pdo;

        try {
            // Kiểm tra username hoặc email đã tồn tại chưa
            $check = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
            $check->execute([$username, $email]);
            
            if ($check->rowCount() > 0) {
                $error = "Tên đăng nhập hoặc Email đã tồn tại.";
            } else {
                // Mã hóa mật khẩu
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);

                // Thêm vào DB
                $sql = "INSERT INTO users (username, password, email, full_name, role) VALUES (?, ?, ?, ?, 'customer')";
                $stmt = $pdo->prepare($sql);
                
                if ($stmt->execute([$username, $hashed_password, $email, $fullname])) {
                    $success = "Đăng ký thành công! Đang chuyển hướng...";
                    header("refresh:2;url=login.php");
                } else {
                    $error = "Có lỗi xảy ra, vui lòng thử lại.";
                }
            }
        } catch (Exception $e) {
            $error = "Lỗi hệ thống: " . $e->getMessage();
        }
    }
}

?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Đăng ký - Hương Vị Việt</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css">
    
</head>
<body>

<div class="container">
    <div class="card auth-card">
        <div class="auth-header">
            <h3 class="mb-0 fw-bold">Tạo Tài Khoản</h3>
            <small>Tham gia cộng đồng ẩm thực Việt</small>
        </div>
        <div class="card-body p-4">
            <?php if($error): ?>
                <div class="alert alert-danger text-center p-2 small"><?= $error ?></div>
            <?php endif; ?>
            <?php if($success): ?>
                <div class="alert alert-success text-center p-2 small"><?= $success ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="mb-3">
                    <label class="form-label text-muted small fw-bold">Họ và Tên</label>
                    <input type="text" name="fullname" class="form-control" placeholder="Nguyễn Văn A">
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label text-muted small fw-bold">Tên đăng nhập *</label>
                        <input type="text" name="username" class="form-control" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label text-muted small fw-bold">Email *</label>
                        <input type="email" name="email" class="form-control" required>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label text-muted small fw-bold">Mật khẩu *</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label text-muted small fw-bold">Nhập lại mật khẩu *</label>
                    <input type="password" name="confirm_password" class="form-control" required>
                </div>

                <div class="d-grid gap-2 mt-4">
                    <button type="submit" class="btn btn-dark fw-bold py-2">ĐĂNG KÝ</button>
                </div>
            </form>

            <div class="text-center mt-3 small">
                Đã có tài khoản? <a href="login.php" class="text-danger fw-bold text-decoration-none">Đăng nhập</a>
            </div>
        </div>
    </div>
</div>

</body>
</html>