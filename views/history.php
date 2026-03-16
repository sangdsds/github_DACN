<?php
include_once '../config/huongviviet.php';

// 1. Kiểm tra đăng nhập (Bắt buộc)
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$userId = $_SESSION['user_id'];

// 2. Lấy danh sách đơn hàng từ DB (Mới nhất lên đầu)
try {
    $sql = "SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$userId]);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $orders = [];
}

// 3. Hàm hỗ trợ hiển thị trạng thái (Màu sắc + Tiếng Việt)
function getStatusBadge($status) {
    switch ($status) {
        case 'pending':
            return '<span class="badge bg-warning text-dark">Chờ xử lý</span>';
        case 'processing':
            return '<span class="badge bg-info text-white">Đang chuẩn bị</span>';
        case 'shipping':
            return '<span class="badge bg-primary">Đang giao</span>';
        case 'completed':
            return '<span class="badge bg-success">Hoàn thành</span>';
        case 'cancelled':
            return '<span class="badge bg-danger">Đã hủy</span>';
        default:
            return '<span class="badge bg-secondary">' . $status . '</span>';
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Lịch Sử Đơn Hàng - Hương Vị Việt</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .table-hover tbody tr:hover { background-color: #f8f9fa; }
        .order-card { transition: transform 0.2s; }
        .order-card:hover { transform: translateY(-2px); }
    </style>
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
    <div class="container">
        <a class="navbar-brand fw-bold" href="../index.php">Hương Vị Việt</a>
        <div class="d-flex">
            <a href="../index.php" class="btn btn-outline-light btn-sm"><i class="fa fa-arrow-left"></i> Tiếp tục mua hàng</a>
        </div>
    </div>
</nav>

<div class="container" style="min-height: 80vh;">
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <div class="d-flex align-items-center mb-4">
                <i class="fa-solid fa-clock-rotate-left fs-2 text-danger me-3"></i>
                <h3 class="fw-bold mb-0">Lịch sử đơn hàng của bạn</h3>
            </div>

            <?php if (empty($orders)): ?>
                <div class="text-center bg-white p-5 rounded shadow-sm">
                    <img src="https://cdn-icons-png.flaticon.com/512/2038/2038854.png" width="100" class="mb-3 opacity-50">
                    <h5 class="text-muted">Bạn chưa có đơn hàng nào!</h5>
                    <p class="mb-4">Hãy thưởng thức các món ngon của chúng tôi ngay hôm nay.</p>
                    <a href="../index.php" class="btn btn-danger rounded-pill px-4">Đặt món ngay</a>
                </div>
            <?php else: ?>
                <div class="card shadow-sm border-0">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0 text-center">
                                <thead class="table-light">
                                    <tr>
                                        <th class="py-3">Mã đơn</th>
                                        <th class="py-3">Ngày đặt</th>
                                        <th class="py-3">Tổng tiền</th>
                                        <th class="py-3">Trạng thái</th>
                                        <th class="py-3">Hành động</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($orders as $order): ?>
                                    <tr>
                                        <td class="fw-bold text-primary">#<?= $order['id'] ?></td>
                                        
                                        <td>
                                            <?= date('d/m/Y', strtotime($order['created_at'])) ?>
                                            <br>
                                            <small class="text-muted"><?= date('H:i', strtotime($order['created_at'])) ?></small>
                                        </td>
                                        
                                        <td class="fw-bold text-danger">
                                            <?= number_format($order['total_amount']) ?>₫
                                        </td>
                                        
                                        <td>
                                            <?= getStatusBadge($order['status']) ?>
                                        </td>
                                        
                                        <td>
                                            <a href="order_detail.php?id=<?= $order['id'] ?>" class="btn btn-sm btn-outline-dark rounded-pill px-3">
                                                Xem chi tiết <i class="fa fa-angle-right"></i>
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="text-center py-4 text-muted small">
    &copy; 2024 Hương Vị Việt System
</div>

</body>
</html>