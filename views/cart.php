<?php


include_once '../config/huongviviet.php';

// 1. Kiểm tra đăng nhập
if (!isset($_SESSION['user_id'])) {
    $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
    header("Location: ../login.php");
    exit;
}

// 2. Kiểm tra giỏ hàng
if (empty($_SESSION['cart'])) {
    echo "<script>alert('Giỏ hàng trống! Vui lòng chọn món ăn.'); location.href='../index.php';</script>";
    exit;
}

// 3. Lấy thông tin sản phẩm để tính tiền và lưu DB
$cartItems = [];
$totalAmount = 0;
$ids = array_keys($_SESSION['cart']);

if (!empty($ids)) {
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    // Lấy giá từ DB để đảm bảo chính xác (không lấy giá từ session tránh hack)
    $sql = "SELECT * FROM products WHERE id IN ($placeholders)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($ids);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($products as $p) {
        if (!isset($_SESSION['cart'][$p['id']])) continue;

        $qty = $_SESSION['cart'][$p['id']];
        $lineTotal = $p['price'] * $qty;
        $totalAmount += $lineTotal;

        $cartItems[] = [
            'product' => $p,
            'qty' => $qty,
            'line_total' => $lineTotal
        ];
    }
}

// 4. XỬ LÝ KHI BẤM NÚT ĐẶT HÀNG
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $phone = $_POST['phone'];
    $email = $_POST['email'];
    $address = $_POST['address'];
    $userId = $_SESSION['user_id'];

    // Validate cơ bản
    if (empty($name) || empty($phone) || empty($address)) {
        $error = "Vui lòng điền đầy đủ tên, số điện thoại và địa chỉ.";
    } else {
        try {
            // --- BẮT ĐẦU GIAO DỊCH (Transaction) ---
            $pdo->beginTransaction();

            // A. Lưu vào bảng ORDERS
            $sqlOrder = "INSERT INTO orders (user_id, customer_name, customer_phone, customer_email, customer_address, total_amount, status, created_at) 
                         VALUES (?, ?, ?, ?, ?, ?, 'pending', NOW())";
            $stmtOrder = $pdo->prepare($sqlOrder);
            $stmtOrder->execute([$userId, $name, $phone, $email, $address, $totalAmount]);

            // Lấy ID đơn hàng vừa tạo
            $orderId = $pdo->lastInsertId();

            // B. Lưu vào bảng ORDER_ITEMS
            // SỬA LẠI: Dùng cột 'price_at_time' như trong ảnh database của bạn
            $sqlItem = "INSERT INTO order_items (order_id, product_id, quantity, price_at_time) VALUES (?, ?, ?, ?)";
            $stmtItem = $pdo->prepare($sqlItem);

            foreach ($cartItems as $item) {
                $stmtItem->execute([
                    $orderId,
                    $item['product']['id'],
                    $item['qty'],
                    $item['product']['price'] // Lấy giá hiện tại của sản phẩm đưa vào cột price_at_time
                ]);
            }

            // --- HOÀN TẤT GIAO DỊCH ---
            $pdo->commit();

            // Xóa giỏ hàng sau khi mua thành công
            unset($_SESSION['cart']);

            // Chuyển hướng sang trang chi tiết (hoặc trang cảm ơn)
            echo "<script>alert('Đặt hàng thành công!'); location.href='../views/history.php?id=" . $orderId . "';</script>";
            exit;
        } catch (Exception $e) {
            // Nếu có lỗi thì hủy toàn bộ thao tác db nãy giờ
            $pdo->rollBack();
            $error = "Lỗi hệ thống: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <title>Thanh Toán - Hương Vị Việt</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>

<body class="bg-light">

    <div class="container py-5">
        <h2 class="mb-4 text-center fw-bold text-uppercase">Xác nhận thanh toán</h2>

        <?php if (isset($error)): ?>
            <div class="alert alert-danger text-center"><?= $error ?></div>
        <?php endif; ?>

        <div class="row g-5">
            <div class="col-md-7 col-lg-8">
                <div class="card shadow-sm">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="fas fa-shipping-fast me-2"></i>Thông tin giao hàng</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label">Họ và tên người nhận</label>
                                <input type="text" name="name" class="form-control" required
                                    value="<?= htmlspecialchars($_SESSION['full_name'] ?? '') ?>">
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Số điện thoại</label>
                                    <input type="text" name="phone" class="form-control" required placeholder="09xxxxxxxx">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Email (tùy chọn)</label>
                                    <input type="email" name="email" class="form-control"
                                        value="<?= htmlspecialchars($_SESSION['email'] ?? $_SESSION['username'] ?? '') ?>">
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Địa chỉ nhận hàng chi tiết</label>
                                <textarea name="address" class="form-control" rows="3" required placeholder="Số nhà, đường, phường/xã, quận/huyện..."></textarea>
                            </div>

                            <hr class="my-4">

                            <button type="submit" class="btn btn-success w-100 btn-lg fw-bold">
                                <i class="fas fa-check-circle me-2"></i> HOÀN TẤT ĐẶT HÀNG (<?= number_format($totalAmount, 0, ',', '.') ?>₫)
                            </button>
                            <div class="text-center mt-3">
                                <a href="../index.php" class="text-decoration-none text-muted"><i class="fas fa-arrow-left"></i> Quay lại chọn thêm món</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-md-5 col-lg-4">
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-white">
                        <h5 class="mb-0 text-primary">Đơn hàng của bạn</h5>
                    </div>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($cartItems as $item): ?>
                            <li class="list-group-item d-flex justify-content-between lh-sm">
                                <div>
                                    <h6 class="my-0"><?= htmlspecialchars($item['product']['name']) ?></h6>
                                    <small class="text-muted">SL: <?= $item['qty'] ?> x <?= number_format($item['product']['price'], 0, ',', '.') ?>₫</small>
                                </div>
                                <span class="text-muted fw-bold"><?= number_format($item['line_total'], 0, ',', '.') ?>₫</span>
                            </li>
                        <?php endforeach; ?>

                        <li class="list-group-item d-flex justify-content-between bg-light">
                            <span class="fw-bold">TỔNG CỘNG (VND)</span>
                            <strong class="text-danger fs-4"><?= number_format($totalAmount, 0, ',', '.') ?>₫</strong>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>