<?php
// Kiểm tra session (đề phòng trường hợp file này được gọi lẻ)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// --- 1. LOGIC PHP: XỬ LÝ CẬP NHẬT SỐ LƯỢNG (Tăng/Giảm) ---
// Xử lý ngay đầu file để cập nhật Session trước khi hiển thị
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cart_action'])) {
    $pId = (int)$_POST['product_id'];
    $action = $_POST['cart_action'];

    if (isset($_SESSION['cart'][$pId])) {
        if ($action === 'increase') {
            $_SESSION['cart'][$pId]++;
        } elseif ($action === 'decrease') {
            $_SESSION['cart'][$pId]--;
            if ($_SESSION['cart'][$pId] <= 0) {
                unset($_SESSION['cart'][$pId]);
            }
        }
    }

    // Redirect đúng chuẩn, không reload vô hạn
    header("Location: " . $_SERVER['REQUEST_URI']);
    exit;
}


// --- 2. LOGIC PHP: LẤY DỮ LIỆU GIỎ HÀNG ---

global $pdo;

$cartItems = [];
$totalAmount = 0;
$totalQuantity = 0;

// Chỉ xử lý nếu có kết nối DB và giỏ hàng không rỗng
if (isset($pdo) && isset($_SESSION['cart']) && !empty($_SESSION['cart'])) {

    // Lấy danh sách ID sản phẩm từ session
    $productIds = array_keys($_SESSION['cart']);

    if (!empty($productIds)) {
        // Tạo chuỗi dấu hỏi chấm (?,?,?) cho câu lệnh SQL IN
        $placeholders = implode(',', array_fill(0, count($productIds), '?'));

        // Truy vấn từ bảng 'products'
        $sql = "SELECT * FROM products WHERE id IN ($placeholders)";

        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute($productIds);
            $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($products as $item) {
                $id = $item['id'];
                // Số lượng khách chọn mua
                $qty = isset($_SESSION['cart'][$id]) ? $_SESSION['cart'][$id] : 0;

                // Tính toán
                $price = $item['price'];
                $subtotal = $price * $qty;

                $totalAmount += $subtotal;
                $totalQuantity += $qty;

                // Lưu vào danh sách để hiển thị HTML
                $cartItems[] = [
                    'id' => $id,
                    'name' => $item['name'],
                    'image' => $item['image_url'] ?? '',
                    'price' => $price,
                    'qty' => $qty
                ];
            }
        } catch (Exception $e) {
            // Bỏ qua lỗi hiển thị để tránh vỡ giao diện
        }
    }
}
?>

<!-- --- GIAO DIỆN GIỎ HÀNG (Dropdown) --- -->
<div class="dropdown d-inline-block">
    <!-- Nút Icon Giỏ Hàng -->
    <button class="btn btn-outline-dark position-relative rounded-pill px-3 border-0" type="button" data-bs-toggle="dropdown" aria-expanded="false">
        <i class="fa-solid fa-cart-shopping fs-5"></i>
        <?php if ($totalQuantity > 0): ?>
            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger border border-light">
                <?= $totalQuantity ?>
            </span>
        <?php endif; ?>
    </button>

    <!-- Menu Sổ Xuống -->
    <div class="dropdown-menu dropdown-menu-end p-3 shadow-lg border-0 mt-3 rounded-4" style="width: 340px; max-height: 500px; overflow-y: auto;">
        <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-3">
            <h6 class="fw-bold font-serif mb-0 text-dark">Giỏ hàng của bạn</h6>
            <span class="badge bg-light text-dark"><?= $totalQuantity ?> món</span>
        </div>

        <?php if (empty($cartItems)): ?>
            <!-- Trường hợp giỏ hàng trống -->
            <div class="text-center py-4 text-muted">
                <i class="fa-solid fa-basket-shopping display-6 mb-3 opacity-25"></i>
                <p class="mb-0 fw-bold">Chưa có món nào.</p>
                <small>Hãy chọn món ăn ngon nhé!</small>
            </div>
        <?php else: ?>
            <!-- Danh sách món ăn -->
            <div class="cart-list mb-3">
                <?php foreach ($cartItems as $item):
                    // Xử lý hiển thị ảnh
                    $imgUrl = 'https://placehold.co/50x50';
                    if (!empty($item['image'])) {
                        $imgUrl = $item['image'];
                    }
                ?>
                    <div class="d-flex align-items-center mb-3 position-relative border-bottom pb-2">
                        <img src="<?= $imgUrl ?>" class="rounded-3 me-3 shadow-sm" style="width: 50px; height: 50px; object-fit: cover;">

                        <div class="flex-grow-1 overflow-hidden">
                            <h6 class="mb-1 text-truncate fw-bold text-dark" style="font-size: 0.9rem;"><?= $item['name'] ?></h6>

                            <div class="d-flex justify-content-between align-items-center">
                                <!-- Bộ điều khiển tăng giảm số lượng -->
                                <div class="btn-group btn-group-sm border rounded-pill" role="group">
                                    <!-- Nút Giảm -->
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="product_id" value="<?= $item['id'] ?>">
                                        <input type="hidden" name="cart_action" value="decrease">
                                        <button type="submit" class="btn btn-link text-dark text-decoration-none py-0 px-2 small fw-bold" style="font-size: 0.8rem;">-</button>
                                    </form>

                                    <span class="px-2 py-0 small fw-bold bg-white d-flex align-items-center"><?= $item['qty'] ?></span>

                                    <!-- Nút Tăng -->
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="product_id" value="<?= $item['id'] ?>">
                                        <input type="hidden" name="cart_action" value="increase">
                                        <button type="submit" class="btn btn-link text-dark text-decoration-none py-0 px-2 small fw-bold" style="font-size: 0.8rem;">+</button>
                                    </form>
                                </div>

                                <span class="fw-bold text-primary" style="font-size: 0.9rem;">
                                    <?= number_format($item['price'] * $item['qty']) ?>₫
                                </span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Tổng tiền & Các nút bấm -->
            <div class="border-top pt-3 bg-white sticky-bottom">
                <div class="d-flex justify-content-between mb-3 align-items-center">
                    <span class="text-muted fw-bold small text-uppercase">Tổng tạm tính</span>
                    <span class="fw-bold text-danger fs-5"><?= number_format($totalAmount) ?>₫</span>
                </div>

                <div class="d-grid gap-2">
                    

                    <a href="../views/cart.php" class="btn btn-outline-primary rounded-pill py-2 fw-bold">
                        Xem chi tiết giỏ hàng
                    </a>

                    <a href="../views/cart.php" class="btn btn-primary rounded-pill py-2 fw-bold shadow-sm">
                        Thanh toán ngay <i class="fa-solid fa-credit-card ms-2"></i>
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>