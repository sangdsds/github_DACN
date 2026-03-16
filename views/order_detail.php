<?php

include_once '../config/huongviviet.php';

// 1. Kiểm tra đăng nhập
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

// 2. Kiểm tra có ID đơn hàng không
if (!isset($_GET['id'])) {
    echo "<script>alert('Không tìm thấy đơn hàng!'); window.location.href='../index.php';</script>";
    exit;
}

$orderId = $_GET['id'];
$userId = $_SESSION['user_id'];

// 3. Lấy thông tin đơn hàng (Chỉ lấy nếu đúng là của User đang đăng nhập)
$sqlOrder = "SELECT * FROM orders WHERE id = ? AND user_id = ?";
$stmtOrder = $pdo->prepare($sqlOrder);
$stmtOrder->execute([$orderId, $userId]);
$order = $stmtOrder->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    echo "<div class='container py-5 text-center'><h3>Bạn không có quyền xem đơn hàng này hoặc đơn hàng không tồn tại.</h3><a href='../index.php' class='btn btn-primary'>Về trang chủ</a></div>";
    exit;
}

// 4. Lấy chi tiết sản phẩm trong đơn hàng
// SỬA LỖI Ở ĐÂY: Thay p.image thành p.image_url
$sqlItems = "SELECT oi.*, p.name, p.image_url 
             FROM order_items oi 
             JOIN products p ON oi.product_id = p.id 
             WHERE oi.order_id = ?";
$stmtItems = $pdo->prepare($sqlItems);
$stmtItems->execute([$orderId]);
$items = $stmtItems->fetchAll(PDO::FETCH_ASSOC);

// Hàm hiển thị trạng thái tiếng Việt
function getStatusLabel($status) {
    switch ($status) {
        case 'pending': return '<span class="badge bg-warning text-dark">Đang chờ xử lý</span>';
        case 'processing': return '<span class="badge bg-info text-dark">Đang giao hàng</span>';
        case 'completed': return '<span class="badge bg-success">Đã hoàn thành</span>';
        case 'cancelled': return '<span class="badge bg-danger">Đã hủy</span>';
        default: return '<span class="badge bg-secondary">Unknown</span>';
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Chi tiết đơn hàng #<?= $orderId ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .order-header { background-color: #f8f9fa; border-bottom: 2px solid #e9ecef; }
        .product-img { width: 60px; height: 60px; object-fit: cover; border-radius: 8px; }
    </style>
</head>
<body class="bg-light">

<div class="container py-5">
    
    <div class="mb-4">
        <a href="../index.php" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-2"></i> Trở về trang chủ
        </a>
    </div>

    <div class="alert alert-success text-center mb-4">
        <h4 class="alert-heading"><i class="fas fa-check-circle"></i> Chi tiết đơn hàng</h4>
        <p class="mb-0">Cảm ơn bạn đã mua hàng tại Hương Vị Việt.</p>
    </div>

    <div class="row">
        <div class="col-lg-8">
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-white py-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Mã đơn hàng: <strong>#<?= $order['id'] ?></strong></h5>
                        <?= getStatusLabel($order['status']) ?>
                    </div>
                    <small class="text-muted">Ngày đặt: <?= date('d/m/Y H:i', strtotime($order['created_at'])) ?></small>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">Sản phẩm</th>
                                    <th class="text-center">Đơn giá</th>
                                    <th class="text-center">Số lượng</th>
                                    <th class="text-end pe-4">Thành tiền</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($items as $item): ?>
                                <tr>
                                    <td class="ps-4">
                                        <div class="d-flex align-items-center">
                                            <?php $img = !empty($item['image_url']) ? "../img/" . $item['image_url'] : "https://via.placeholder.com/60"; ?>
                                            
                                            <img src="<?= $img ?>" class="product-img me-3" alt="<?= htmlspecialchars($item['name']) ?>">
                                            <div>
                                                <h6 class="mb-0 text-truncate" style="max-width: 200px;"><?= htmlspecialchars($item['name']) ?></h6>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-center"><?= number_format($item['price_at_time'], 0, ',', '.') ?>₫</td>
                                    <td class="text-center">x<?= $item['quantity'] ?></td>
                                    <td class="text-end fw-bold pe-4"><?= number_format($item['price_at_time'] * $item['quantity'], 0, ',', '.') ?>₫</td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot class="bg-light">
                                <tr>
                                    <td colspan="3" class="text-end fw-bold pt-3">Tổng tiền thanh toán:</td>
                                    <td class="text-end text-danger fs-5 fw-bold pe-4 pt-3">
                                        <?= number_format($order['total_amount'], 0, ',', '.') ?>₫
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="fas fa-user-circle me-2"></i>Thông tin nhận hàng</h5>
                </div>
                <div class="card-body">
                    <ul class="list-unstyled mb-0">
                        <li class="mb-3">
                            <strong class="d-block text-secondary">Người nhận:</strong>
                            <?= htmlspecialchars($order['customer_name']) ?>
                        </li>
                        <li class="mb-3">
                            <strong class="d-block text-secondary">Số điện thoại:</strong>
                            <?= htmlspecialchars($order['customer_phone']) ?>
                        </li>
                        <li class="mb-3">
                            <strong class="d-block text-secondary">Email:</strong>
                            <?= htmlspecialchars($order['customer_email']) ?>
                        </li>
                        <li>
                            <strong class="d-block text-secondary">Địa chỉ giao hàng:</strong>
                            <?= htmlspecialchars($order['customer_address']) ?>
                        </li>
                    </ul>
                </div>
                <div class="card-footer bg-white text-center py-3">
                    <button class="btn btn-outline-primary w-100" onclick="window.print()">
                        <i class="fas fa-print me-2"></i> In hóa đơn
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>