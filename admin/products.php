<?php

include_once('../config/huongviviet.php');

// --- 1. CẤU HÌNH ---
$categories_map = [
    'dinner' => 'Bữa tối', 'appetizers' => 'Khai vị',
    'desserts' => 'Tráng miệng', 'snacks' => 'Ăn vặt', 'drinks' => 'Đồ uống'
];

$view = $_GET['view'] ?? 'list';
$editData = null;

// --- 2. XỬ LÝ LOGIC ---

// A. XỬ LÝ XÓA
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $id = $_GET['id'];
    // Lấy ảnh cũ để xóa file
    $stmt = $pdo->prepare("SELECT image_url FROM products WHERE id = ?");
    $stmt->execute([$id]);
    $oldImg = $stmt->fetchColumn();
    // Kiểm tra file có tồn tại không rồi mới xóa
    if ($oldImg && file_exists($oldImg)) { 
        unlink($oldImg); 
    }
    
    $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
    $stmt->execute([$id]);
    
    $_SESSION['msg'] = "Đã xóa món ăn!";
    header("Location: products.php"); exit();
}

// B. LẤY DỮ LIỆU SỬA
if ($view == 'form' && isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$_GET['id']]);
    $editData = $stmt->fetch(PDO::FETCH_ASSOC);
}

// C. XỬ LÝ POST (THÊM / SỬA)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $price = $_POST['price'];
    $cat = $_POST['category_slug'];
    $desc = $_POST['description'];
    $id = $_POST['product_id'] ?? '';
    
    // --- SỬA LẠI PHẦN UPLOAD ẢNH ---
    $imagePath = $_POST['current_image'] ?? ''; // Giữ ảnh cũ mặc định
    
    // Kiểm tra có file được upload không
    if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] == 0) {
        
        // 1. Đổi đường dẫn sang thư mục img (ngang hàng với admin)
        $target_dir = "../img/";
        
        // 2. Kiểm tra thư mục có tồn tại không, nếu không thì tạo
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }

        // 3. Tạo tên file mới (tránh trùng tên)
        $file_extension = strtolower(pathinfo($_FILES["image_file"]["name"], PATHINFO_EXTENSION));
        // Chỉ cho phép đuôi ảnh
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        
        if (in_array($file_extension, $allowed)) {
            $new_filename = uniqid('monan_') . '.' . $file_extension;
            $target_file = $target_dir . $new_filename;
            
            // 4. Di chuyển file
            if (move_uploaded_file($_FILES["image_file"]["tmp_name"], $target_file)) {
                $imagePath = $target_file; // Lưu thành công -> Cập nhật đường dẫn
            } else {
                $_SESSION['error'] = "Không thể lưu file vào thư mục img. Kiểm tra quyền ghi (Permission).";
            }
        } else {
            $_SESSION['error'] = "Chỉ chấp nhận file ảnh (jpg, png, webp...)";
        }
    }

    // Nếu không có lỗi thì lưu vào DB
    if (!isset($_SESSION['error'])) {
        if ($id) {
            // UPDATE
            $sql = "UPDATE products SET name=?, price=?, category_slug=?, image_url=?, description=? WHERE id=?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$name, $price, $cat, $imagePath, $desc, $id]);
            $_SESSION['msg'] = "Cập nhật thành công!";
        } else {
            // INSERT
            $sql = "INSERT INTO products (name, price, category_slug, image_url, description, created_at) VALUES (?, ?, ?, ?, ?, NOW())";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$name, $price, $cat, $imagePath, $desc]);
            $_SESSION['msg'] = "Thêm mới thành công!";
        }
        header("Location: products.php"); exit();
    }
}

// D. LẤY DANH SÁCH
$products = [];
if ($view == 'list') {
    $stmt = $pdo->query("SELECT * FROM products ORDER BY id DESC");
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý Món ăn</title>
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
        
        <?php if(isset($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <?= $_SESSION['error']; unset($_SESSION['error']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if(isset($_SESSION['msg'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <?= $_SESSION['msg']; unset($_SESSION['msg']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($view == 'form'): ?>
            <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-2">
                <h2 class="h3"><?= $editData ? 'Cập Nhật Món Ăn' : 'Thêm Món Ăn Mới' ?></h2>
                <a href="products.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Quay lại</a>
            </div>

            <div class="card shadow-sm" style="max-width: 800px; margin: auto;">
                <div class="card-body">
                    <form method="POST" action="products.php" enctype="multipart/form-data">
                        <input type="hidden" name="product_id" value="<?= $editData['id'] ?? '' ?>">
                        <input type="hidden" name="current_image" value="<?= $editData['image_url'] ?? '' ?>">

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Tên món ăn</label>
                                <input type="text" name="name" class="form-control" required value="<?= $editData['name'] ?? '' ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Giá bán (VNĐ)</label>
                                <input type="number" name="price" class="form-control" required value="<?= $editData['price'] ?? '' ?>">
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Danh mục</label>
                                <select name="category_slug" class="form-select">
                                    <?php foreach ($categories_map as $slug => $label): ?>
                                        <option value="<?= $slug ?>" <?= ($editData['category_slug'] ?? '') == $slug ? 'selected' : '' ?>><?= $label ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Hình ảnh</label>
                                <input type="file" name="image_file" class="form-control" accept="image/*">
                                <?php if (!empty($editData['image_url'])): ?>
                                    <div class="mt-2">
                                        <small>Ảnh hiện tại:</small><br>
                                        <img src="<?= $editData['image_url'] ?>" style="height: 50px; border-radius: 4px; border: 1px solid #ddd;">
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold">Mô tả</label>
                            <textarea name="description" class="form-control" rows="4"><?= $editData['description'] ?? '' ?></textarea>
                        </div>

                        <div class="text-end">
                            <button type="submit" class="btn btn-success px-4 py-2 fw-bold"><i class="fas fa-save"></i> Lưu Dữ Liệu</button>
                        </div>
                    </form>
                </div>
            </div>

        <?php else: ?>
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Quản lý Món ăn</h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <a href="products.php?view=form" class="btn btn-success"><i class="fas fa-plus"></i> Thêm món mới</a>
                </div>
            </div>

            <div class="card shadow-sm">
                <div class="card-body">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Hình ảnh</th>
                                <th>Tên món</th>
                                <th>Giá</th>
                                <th>Danh mục</th>
                                <th width="25%">Mô tả</th>
                                <th class="text-center">Hành động</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($products) > 0): ?>
                                <?php foreach ($products as $p): ?>
                                    <tr>
                                        <td><?= $p['id'] ?></td>
                                        <td>
                                            <img src="<?= htmlspecialchars($p['image_url']) ?>" 
                                                 class="img-thumbnail-sm" 
                                                 style="width: 40px; height: 40px; object-fit: cover; border-radius: 4px;"
                                                 onerror="this.onerror=null; this.src='https://placehold.co/50x50?text=No+Img'">
                                        </td>
                                        <td class="fw-bold"><?= htmlspecialchars($p['name']) ?></td>
                                        <td class="text-danger fw-bold"><?= number_format($p['price']) ?> đ</td>
                                        <td><span class="badge bg-secondary"><?= $categories_map[$p['category_slug']] ?? $p['category_slug'] ?></span></td>
                                        <td class="small text-muted text-truncate" style="max-width: 200px;"><?= htmlspecialchars($p['description']) ?></td>
                                        <td class="text-center">
                                            <a href="products.php?view=form&id=<?= $p['id'] ?>" class="btn btn-sm btn-primary me-1"><i class="fas fa-edit"></i></a>
                                            <a href="products.php?action=delete&id=<?= $p['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Bạn có chắc muốn xóa vĩnh viễn món này?')"><i class="fas fa-trash"></i></a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="7" class="text-center">Chưa có dữ liệu</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>