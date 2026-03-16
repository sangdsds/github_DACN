<?php

include('../config/huongviviet.php');

// --- 1. XỬ LÝ FORM (THÊM / SỬA / XÓA) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $slug = trim($_POST['slug']);
    $id = $_POST['category_id'] ?? '';
    $action = $_POST['action'] ?? '';

    if ($action == 'add' || $action == 'edit') {
        if (!empty($name) && !empty($slug)) {
            if ($action == 'add') {
                // Thêm mới
                $sql = "INSERT INTO categories (name, slug, created_at) VALUES (?, ?, NOW())";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$name, $slug]);
                $_SESSION['msg'] = "Thêm danh mục thành công!";
            } else {
                // Sửa
                $sql = "UPDATE categories SET name=?, slug=? WHERE id=?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$name, $slug, $id]);
                $_SESSION['msg'] = "Cập nhật danh mục thành công!";
            }
        }
    }
    header("Location: categories.php"); exit();
}


// Xử lý Xóa (GET)
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $id = $_GET['id'];

    // BƯỚC 1: Lấy Slug của danh mục cần xóa (vì bảng products liên kết qua slug)
    $stmt = $pdo->prepare("SELECT slug FROM categories WHERE id = ?");
    $stmt->execute([$id]);
    $category = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($category) {
        $slug = $category['slug'];

        // BƯỚC 2: Đếm xem có bao nhiêu món ăn đang thuộc danh mục này
        $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM products WHERE category_slug = ?");
        $checkStmt->execute([$slug]);
        $productCount = $checkStmt->fetchColumn();

        if ($productCount > 0) {
            // BƯỚC 3a: Nếu còn món ăn -> KHÔNG XÓA, thông báo lỗi
            $_SESSION['msg'] = "CẢNH BÁO: Không thể xóa! Danh mục này đang chứa $productCount món ăn. Vui lòng xóa hoặc chuyển món sang danh mục khác trước.";
        } else {
            // BƯỚC 3b: Nếu không còn món -> XÓA bình thường
            $delStmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
            $delStmt->execute([$id]);
            $_SESSION['msg'] = "Đã xóa danh mục thành công!";
        }
    }
    
    header("Location: categories.php"); exit();
}

// --- 2. LẤY DỮ LIỆU & ĐẾM SỐ MÓN ---
// Query này sẽ LEFT JOIN bảng products để đếm số lượng món ăn trong mỗi danh mục
$sql = "SELECT c.*, COUNT(p.id) as product_count 
        FROM categories c 
        LEFT JOIN products p ON c.slug = p.category_slug 
        GROUP BY c.id 
        ORDER BY c.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý Danh mục - Admin Food</title>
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
            <h1 class="h2">Quản lý Danh mục</h1>
            <div class="btn-toolbar mb-2 mb-md-0">
                <button class="btn btn-success" onclick="openModal('add')">
                    <i class="fas fa-plus"></i> Thêm danh mục
                </button>
            </div>
        </div>

        <?php if(isset($_SESSION['msg'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <?= $_SESSION['msg']; unset($_SESSION['msg']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="card shadow-sm">
            <div class="card-body">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>Tên danh mục</th>
                            <th>Slug (Mã)</th>
                            <th>Số lượng món</th>
                            <th>Ngày tạo</th>
                            <th class="text-center">Hành động</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(count($categories) > 0): ?>
                            <?php foreach($categories as $cat): ?>
                            <tr>
                                <td><?= $cat['id'] ?></td>
                                <td class="fw-bold"><?= htmlspecialchars($cat['name']) ?></td>
                                <td><span class="badge bg-secondary"><?= htmlspecialchars($cat['slug']) ?></span></td>
                                <td>
                                    <span class="badge bg-info text-dark rounded-pill">
                                        <?= $cat['product_count'] ?> món
                                    </span>
                                </td>
                                <td><?= $cat['created_at'] ?></td>
                                <td class="text-center">
                                    <button class="btn btn-sm btn-primary me-1" 
                                            onclick='openModal("edit", <?= json_encode($cat) ?>)'>
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <a href="categories.php?action=delete&id=<?= $cat['id'] ?>" 
                                       class="btn btn-sm btn-danger" 
                                       onclick="return confirm('Bạn có chắc muốn xóa danh mục này?')">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="6" class="text-center">Chưa có danh mục nào.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="categoryModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST" action="categories.php" id="catForm">
          <div class="modal-header">
            <h5 class="modal-title" id="modalTitle">Thêm Danh Mục</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">
            <input type="hidden" name="action" id="action" value="add">
            <input type="hidden" name="category_id" id="category_id" value="">

            <div class="mb-3">
                <label class="form-label fw-bold">Tên danh mục</label>
                <input type="text" name="name" id="name" class="form-control" required placeholder="Ví dụ: Bữa Tối">
            </div>
            <div class="mb-3">
                <label class="form-label fw-bold">Slug (Mã định danh)</label>
                <input type="text" name="slug" id="slug" class="form-control" required placeholder="Ví dụ: dinner">
                <small class="text-muted">Dùng chữ thường, không dấu, nối bằng gạch ngang (a-z, -)</small>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
            <button type="submit" class="btn btn-success" id="btnSubmit">Lưu lại</button>
          </div>
      </form>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const myModal = new bootstrap.Modal(document.getElementById('categoryModal'));

    function openModal(mode, data = null) {
        if (mode === 'add') {
            document.getElementById('modalTitle').innerText = 'Thêm Danh Mục Mới';
            document.getElementById('action').value = 'add';
            document.getElementById('category_id').value = '';
            document.getElementById('name').value = '';
            document.getElementById('slug').value = '';
            document.getElementById('btnSubmit').innerText = 'Thêm mới';
            document.getElementById('btnSubmit').className = 'btn btn-success';
        } else {
            document.getElementById('modalTitle').innerText = 'Cập Nhật Danh Mục';
            document.getElementById('action').value = 'edit';
            document.getElementById('category_id').value = data.id;
            document.getElementById('name').value = data.name;
            document.getElementById('slug').value = data.slug;
            document.getElementById('btnSubmit').innerText = 'Lưu thay đổi';
            document.getElementById('btnSubmit').className = 'btn btn-primary';
        }
        myModal.show();
    }
</script>

</body>
</html>