<?php
// --- 1. Nhúng file cấu hình ---
include_once __DIR__ . '/config/huongviviet.php';

// Kiểm tra trạng thái đăng nhập
$isLoggedIn = isset($_SESSION['user_id']); 

// --- 2. Lấy dữ liệu (Giữ nguyên code cũ của bạn) ---
// 2.1 Danh mục
try {
    $sql_cat = "SELECT * FROM categories"; 
    $stmt_cat = $pdo->prepare($sql_cat);
    $stmt_cat->execute();
    $categories = $stmt_cat->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    try {
        $sql_cat_fallback = "SELECT DISTINCT category_slug as slug, category_slug as name FROM products";
        $stmt_cat = $pdo->prepare($sql_cat_fallback);
        $stmt_cat->execute();
        $categories = $stmt_cat->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $ex) { $categories = []; }
}

// 2.2 Sản phẩm
try {
    $sql_food = "SELECT * FROM products"; 
    $stmt_food = $pdo->prepare($sql_food);
    $stmt_food->execute();
    $products = $stmt_food->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) { $products = []; }


// --- 3. Xử lý giỏ hàng (QUAN TRỌNG: Đã thêm kiểm tra đăng nhập) ---
if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];

if (isset($_POST['add_id'])) {
    // Kiem tra: Neu CHƯA đăng nhập thì chặn lại
    if (!$isLoggedIn) {
        echo "<script>
            alert('Bạn vui lòng đăng nhập để mua hàng!');
            window.location.href = 'views/login.php';
        </script>";
        exit;
    }

    // Nếu ĐÃ đăng nhập thì cho thêm vào giỏ
    $id = (int)$_POST['add_id'];
    if (!isset($_SESSION['cart'][$id])) {
        $_SESSION['cart'][$id] = 1;
    } else {
        $_SESSION['cart'][$id]++;
    }
    
    // Refresh lại trang để cập nhật số lượng giỏ hàng (nếu có hiện icon giỏ hàng)
    header("Location: index.php"); 
    exit;
}

// --- 4. Lọc sản phẩm (Giữ nguyên) ---
$filter = $_GET['cat'] ?? 'all';
$filteredProducts = [];
if ($filter === 'all') {
    $filteredProducts = $products;
} else {
    foreach ($products as $p) {
        if (isset($p['category_slug']) && $p['category_slug'] === $filter) {
             $filteredProducts[] = $p;
        } elseif (isset($p['category_id']) && $p['category_id'] == $filter) {
            $filteredProducts[] = $p;
        }
    }
}
$defaultImg = 'https://placehold.co/300x200?text=VinaFood';
?>

<?php include_once __DIR__ . '/views/head.php'; ?>

<body>
    <main class="container py-5">
        <div class="text-center mb-5">
            <h3 class="display-6 fw-bold text-dark mb-3 font-serif">Món Ngon Nổi Bật</h3>
            <div class="mx-auto bg-brand" style="width: 50px; height: 3px;"></div>
        </div>

        <div class="d-flex flex-wrap justify-content-center mb-5">
            <?php
            $activeAll = ($filter === 'all') ? ' active btn-dark text-white' : '';
            echo '<a href="?cat=all" class="btn btn-outline-dark m-1 rounded-pill px-4' . $activeAll . '">Tất cả</a>';
            
            if (!empty($categories)) {
                foreach ($categories as $c) {
                    $filterVal = $c['slug'] ?? ($c['category_slug'] ?? $c['id']); 
                    $name = $c['name'] ?? ($c['title'] ?? ucfirst($filterVal)); 
                    $active = ($filter == $filterVal) ? ' active btn-dark text-white' : '';
                    echo '<a href="?cat=' . $filterVal . '" class="btn btn-outline-dark m-1 rounded-pill px-4' . $active . '">' . $name . '</a>';
                }
            }
            ?>
        </div>

        <div class="row g-4">
            <?php if (empty($filteredProducts)): ?>
                <div class="col-12 text-center py-5">
                    <p class="text-muted">Không tìm thấy món ăn nào.</p>
                </div>
            <?php else: ?>
                <?php foreach ($filteredProducts as $p): ?>
                    <?php 
                        $pName = $p['name']; 
                        $pPrice = $p['price'];
                        $imgUrlDB = $p['image_url'] ?? ''; 
                        $imgSrc = !empty($imgUrlDB) ? $imgUrlDB : $defaultImg;
                    ?>
                    
                    <div class="col-12 col-sm-6 col-lg-3">
                        <div class="card h-100 border-0 shadow-sm product-card">
                            <div class="position-relative overflow-hidden rounded-top">
                                <img src="<?= $imgSrc ?>" class="card-img-top" alt="<?= $pName ?>"
                                    style="height:200px; object-fit:cover;"
                                    onerror="this.onerror=null; this.src='<?= $defaultImg ?>';">

                                <?php if ($isLoggedIn): ?>
                                    <form method="post" class="position-absolute bottom-0 end-0 m-2">
                                        <input type="hidden" name="add_id" value="<?= $p['id'] ?>">
                                        <button type="submit" class="btn btn-primary rounded-circle" style="width:40px;height:40px; display:flex; align-items:center; justify-content:center;">
                                            <i class="fa-solid fa-plus"></i>
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <div class="position-absolute bottom-0 end-0 m-2">
                                        <a href="views/login.php" class="btn btn-secondary rounded-circle" 
                                           title="Đăng nhập để mua"
                                           onclick="return confirm('Bạn cần đăng nhập để mua món này. Chuyển đến trang đăng nhập?');"
                                           style="width:40px;height:40px; display:flex; align-items:center; justify-content:center;">
                                            <i class="fa-solid fa-lock"></i>
                                        </a>
                                    </div>
                                <?php endif; ?>

                            </div>

                            <div class="card-body text-center">
                                <h5 class="card-title font-serif fw-bold mt-1 text-truncate"><?= $pName ?></h5>
                                <div class="text-warning small mb-2">
                                    ⭐⭐⭐⭐⭐ <span class="text-muted">(5.0)</span>
                                </div>
                                <h6 class="text-brand fw-bold fs-5"><?= number_format($pPrice) ?>₫</h6>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

    </main>
</body>

<?php include_once __DIR__ . '/views/foodter.php'; ?>