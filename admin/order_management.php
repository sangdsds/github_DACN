<?php


// 1. KẾT NỐI DATABASE
include('../config/huongviviet.php');

// Lấy tên file hiện tại để redirect tránh lỗi form resubmission
$current_page_url = basename($_SERVER['PHP_SELF']);

// --- XỬ LÝ: CẬP NHẬT TRẠNG THÁI ĐƠN HÀNG ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] == 'update_status') {
    $order_id = $_POST['order_id'];
    $new_status = $_POST['status'];

    $sql = "UPDATE orders SET status = ? WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    
    if ($stmt->execute([$new_status, $order_id])) {
        $_SESSION['msg'] = "Đã cập nhật trạng thái đơn hàng #$order_id thành: " . getStatusName($new_status);
    } else {
        $_SESSION['msg'] = "Lỗi khi cập nhật trạng thái!";
    }

    header("Location: " . $current_page_url);
    exit();
}

// --- XỬ LÝ: XÓA ĐƠN HÀNG (DELETE) ---
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $id = $_GET['id'];
    try {
        // Xóa chi tiết đơn hàng trước (nếu chưa set cascade trong DB)
        $stmtDetail = $pdo->prepare("DELETE FROM order_items WHERE order_id = ?");
        $stmtDetail->execute([$id]);

        // Sau đó xóa đơn hàng chính
        $sql = "DELETE FROM orders WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$id]);
        
        $_SESSION['msg'] = "Đã xóa đơn hàng #$id thành công!";
    } catch (PDOException $e) {
        $_SESSION['msg'] = "Lỗi: Không thể xóa đơn hàng này. " . $e->getMessage();
    }
    header("Location: " . $current_page_url);
    exit();
}

// --- LẤY DỮ LIỆU ĐƠN HÀNG ---
// Sắp xếp đơn mới nhất lên đầu
$sql = "SELECT * FROM orders ORDER BY created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Hàm helper hiển thị tên trạng thái tiếng Việt
function getStatusName($status) {
    switch ($status) {
        case 'pending': return 'Chờ xử lý';
        case 'processing': return 'Đang giao';
        case 'completed': return 'Hoàn thành';
        case 'cancelled': return 'Đã hủy';
        default: return $status;
    }
}

// Hàm helper hiển thị Badge màu sắc
function getStatusBadge($status) {
    switch ($status) {
        case 'pending': return '<span class="badge bg-warning text-dark">Chờ xử lý</span>';
        case 'processing': return '<span class="badge bg-info text-dark">Đang giao</span>';
        case 'completed': return '<span class="badge bg-success">Hoàn thành</span>';
        case 'cancelled': return '<span class="badge bg-danger">Đã hủy</span>';
        default: return '<span class="badge bg-secondary">' . $status . '</span>';
    }
}
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý Đơn hàng - Food Admin</title>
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
                <h1 class="h2">Quản lý Đơn hàng</h1>
            </div>

            <?php if (isset($_SESSION['msg'])): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <?= $_SESSION['msg']; unset($_SESSION['msg']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <div class="card shadow-sm">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>ID</th>
                                    <th>Khách hàng</th>
                                    <th>Liên hệ</th>
                                    <th>Tổng tiền</th>
                                    <th>Ngày đặt</th>
                                    <th>Trạng thái</th>
                                    <th width="200">Hành động</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($orders) > 0): ?>
                                    <?php foreach ($orders as $order): ?>
                                        <tr>
                                            <td><strong>#<?= $order['id'] ?></strong></td>
                                            
                                            <td>
                                                <div class="fw-bold"><?= htmlspecialchars($order['customer_name']) ?></div>
                                                <small class="text-muted"><i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($order['customer_address']) ?></small>
                                            </td>
                                            
                                            <td>
                                                <div style="font-size: 0.9rem;">
                                                    <div><i class="fas fa-phone text-secondary"></i> <?= htmlspecialchars($order['customer_phone']) ?></div>
                                                    <div><i class="fas fa-envelope text-secondary"></i> <?= htmlspecialchars($order['customer_email']) ?></div>
                                                </div>
                                            </td>

                                            <td class="text-danger fw-bold">
                                                <?= number_format($order['total_amount'], 0, ',', '.') ?> đ
                                            </td>

                                            <td><?= date('d/m/Y H:i', strtotime($order['created_at'])) ?></td>
                                            
                                            <td>
                                                <div class="mb-2">
                                                    <?= getStatusBadge($order['status']) ?>
                                                </div>
                                                <form action="" method="POST" class="d-flex gap-1">
                                                    <input type="hidden" name="action" value="update_status">
                                                    <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                                                    
                                                    <select name="status" class="form-select form-select-sm" style="font-size: 0.8rem;">
                                                        <option value="pending" <?= $order['status'] == 'pending' ? 'selected' : '' ?>>Chờ xử lý</option>
                                                        <option value="processing" <?= $order['status'] == 'processing' ? 'selected' : '' ?>>Đang giao</option>
                                                        <option value="completed" <?= $order['status'] == 'completed' ? 'selected' : '' ?>>Hoàn thành</option>
                                                        <option value="cancelled" <?= $order['status'] == 'cancelled' ? 'selected' : '' ?>>Hủy đơn</option>
                                                    </select>
                                                    <button type="submit" class="btn btn-sm btn-primary" title="Lưu trạng thái"><i class="fas fa-save"></i></button>
                                                </form>
                                            </td>

                                            <td>
                                                <a href="order_detail_admin.php?id=<?= $order['id'] ?>" class="btn btn-sm btn-info text-white mb-1" title="Xem chi tiết món ăn">
                                                    <i class="fas fa-eye"></i> Chi tiết
                                                </a>

                                                <a href="<?= $current_page_url ?>?action=delete&id=<?= $order['id'] ?>" 
                                                   class="btn btn-sm btn-outline-danger mb-1" 
                                                   onclick="return confirm('CẢNH BÁO: Bạn có chắc muốn xóa đơn hàng này không? Dữ liệu không thể khôi phục.');">
                                                    <i class="fas fa-trash"></i> Xóa
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7" class="text-center py-4">
                                            <i class="fas fa-box-open fa-3x text-muted mb-3"></i><br>
                                            Chưa có đơn hàng nào trong hệ thống.
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>