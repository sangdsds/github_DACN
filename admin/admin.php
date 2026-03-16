<?php

// 1. KẾT NỐI DATABASE & XỬ LÝ LOGIC
include('../config/huongviviet.php');

// Lấy tên file hiện tại để dùng cho link redirect (tránh lỗi 404)
$current_page_url = basename($_SERVER['PHP_SELF']);

// --- XỬ LÝ CÁC HÀNH ĐỘNG (DELETE) ---
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = $_GET['id'];
    $action = $_GET['action'];

    // Lấy ID admin hiện tại (nếu có)
    $current_admin_id = isset($_SESSION['admin_id']) ? $_SESSION['admin_id'] : -1;

    if ($action == 'delete') {
        // Xóa vĩnh viễn (Hard Delete)
        try {
            if ($id == $current_admin_id) {
                $_SESSION['msg'] = "CẢNH BÁO: Không thể tự xóa tài khoản đang đăng nhập!";
            } else {
                $sql = "DELETE FROM users WHERE id = ?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$id]);
                $_SESSION['msg'] = "Đã xóa vĩnh viễn tài khoản thành công!";
            }
        } catch (PDOException $e) {
            // Bắt lỗi khóa ngoại (Foreign Key) - User đã có đơn hàng/bình luận
            if ($e->getCode() == '23000') {
                $_SESSION['msg'] = "LỖI: Không thể xóa user này vì họ đã có lịch sử đơn hàng hoặc bình luận.";
            } else {
                $_SESSION['msg'] = "Lỗi hệ thống: " . $e->getMessage();
            }
        }
    }

    // Redirect về chính trang hiện tại
    header("Location: " . $current_page_url);
    exit();
}

// --- LẤY DỮ LIỆU (Chỉ lấy 1 danh sách duy nhất) ---
$sql = "SELECT * FROM users ORDER BY id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý Tài khoản - Food Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="styleadmin.css">
</head>

<body>

    <div class="d-flex">
        <div class="sidebar d-flex flex-column flex-shrink-0 p-3" style="width: 250px;">
            <a href="#" class="d-flex align-items-center mb-3 mb-md-0 me-md-auto text-white text-decoration-none">
                <span class="fs-4"><i class="fas fa-utensils me-2"></i>Admin Food</span>
            </a>
            <hr>
            <?php $current_page = basename($_SERVER['PHP_SELF']); ?>
            <ul class="nav nav-pills flex-column mb-auto">
                <li><a href="dashboard.php" class="nav-link"><i class="fas fa-tachometer-alt me-2"></i> Dashboard</a></li>
                <li><a href="admin.php" class="nav-link"><i class="fas fa-users me-2"></i> Quản lý Tài khoản</a></li>
                <li><a href="categories.php" class="nav-link"><i class="fas fa-list me-2"></i> Danh mục Món</a></li>
                <li><a href="products.php" class="nav-link"><i class="fas fa-hamburger me-2"></i> Quản lý Món ăn</a></li>
                <li><a href="order_management.php" class="nav-link"><i class="fas fa-shopping-cart me-2"></i> Quản lý Đơn hàng</a></li>
                <li><a href="statistics.php" class="nav-link "><i class="fas fa-chart-line me-2"></i> Thống kê Doanh thu</a></li>
            </ul>
            <hr>
            <div class="mt-auto">
                <div class="d-flex align-items-center text-white mb-2">
                    <i class="fas fa-user-circle fa-2x me-2"></i>
                    <strong>Xin chào, Admin</strong>
                </div>

                <a href="../admin/logout_admin.php" class="btn btn-danger w-100">
                    <i class="fas fa-sign-out-alt me-2"></i> Đăng xuất
                </a>
            </div>
        </div>
        <div class="flex-grow-1 main-content">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Quản lý Tài khoản</h1>

            </div>

            <?php if (isset($_SESSION['msg'])): ?>
                <div class="alert alert-warning alert-dismissible fade show" role="alert">
                    <?= $_SESSION['msg'];
                    unset($_SESSION['msg']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <div class="card shadow-sm">
                <div class="card-body">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Username</th>
                                <th>Họ tên</th>
                                <th>Email</th>
                                <th>Vai trò</th>
                                <th>Hành động</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($users) > 0): ?>
                                <?php foreach ($users as $user): ?>
                                    <tr>
                                        <td><?= $user['id'] ?></td>
                                        <td><strong><?= htmlspecialchars($user['username']) ?></strong></td>
                                        <td><?= htmlspecialchars($user['full_name']) ?></td>
                                        <td><?= htmlspecialchars($user['email']) ?></td>
                                        <td>
                                            <?php if ($user['role'] == 'admin'): ?>
                                                <span class="badge bg-primary">Admin</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">Khách hàng</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-primary" title="Sửa"><i class="fas fa-edit"></i></button>

                                            <a href="<?= $current_page_url ?>?action=delete&id=<?= $user['id'] ?>"
                                                class="btn btn-sm btn-danger"
                                                title="Xóa vĩnh viễn"
                                                onclick="return confirm('CẢNH BÁO: Bạn có chắc chắn muốn xóa vĩnh viễn tài khoản này? Hành động này không thể hoàn tác!');">
                                                <i class="fas fa-trash"></i> Xóa
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center">Không có tài khoản nào.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="addModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Thêm tài khoản mới</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form>
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Username</label>
                                <input type="text" class="form-control">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email</label>
                                <input type="email" class="form-control">
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
                    <button type="button" class="btn btn-primary">Lưu</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>