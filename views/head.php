<?php
// --- SỬA LẠI KẾT NỐI (Đảm bảo hoạt động khi include từ file khác) ---
// Sử dụng __DIR__ để luôn trỏ đúng về file config, bất kể file này được include ở index.php hay views/login.php
include_once __DIR__ . '/../config/huongviviet.php'; 
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hương Vị Việt</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Lato:wght@400;700&family=Playfair+Display:ital,wght@0,400;0,600;0,700;1,400&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/marked/marked.min.js"></script>
    <!-- Lưu ý: Nếu đường dẫn style.css bị lỗi khi vào trang con, hãy sửa thành đường dẫn tuyệt đối /Food/css/style.css -->
    <link rel="stylesheet" href="style.css">
</head>

<body class="position-relative">

    <nav class="navbar navbar-expand-lg bg-white sticky-top border-bottom-0 py-3 shadow-sm">
        <div class="container">
            <!-- Brand -->
            <a class="navbar-brand d-flex align-items-center" href="index.php" onclick="window.scrollTo(0,0)">
                <span class="text-brand font-serif fw-bold" style="font-size: 2rem;">Hương Vị Việt</span>
            </a>

            <!-- Mobile Toggle -->
            <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <i class="fa-solid fa-bars fs-4"></i>
            </button>

            <!-- Menu Items -->
            <div class="collapse navbar-collapse justify-content-center" id="navbarNav">
                <ul class="navbar-nav text-uppercase">
                    <li class="nav-item"><a class="nav-link" href="#">Recipes</a></li>
                    <li class="nav-item"><a class="nav-link" href="#">Dinner</a></li>
                    <li class="nav-item"><a class="nav-link" href="#">Appetizers</a></li>
                </ul>
            </div>

            <!-- Khu vực bên phải: Giỏ hàng & User -->
            <div class="d-flex align-items-center">
                
                <!-- 1. Giỏ hàng -->
                <!-- Dùng __DIR__ để đảm bảo tìm thấy file order.php kể cả khi đang ở trang chủ -->
                <?php include(__DIR__ . '/order.php'); ?>

                <!-- 2. Phần Tài Khoản (Đăng nhập / Đăng xuất) -->
                <div class="ms-3 ps-3 border-start">
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <!-- TRƯỜNG HỢP ĐÃ ĐĂNG NHẬP -->
                        <div class="dropdown">
                            <a class="text-decoration-none text-dark fw-bold dropdown-toggle d-flex align-items-center" href="#" role="button" data-bs-toggle="dropdown">
                                <i class="fa-solid fa-user-circle text-brand fs-4 me-2"></i>
                                <span class="d-none d-sm-inline">
                                    <?= htmlspecialchars($_SESSION['full_name'] ?? $_SESSION['username']) ?>
                                </span>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end border-0 shadow mt-2">
                                <!-- Nếu là Admin thì hiện nút vào trang quản trị -->
                                <?php if(isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                                    <li>
                                        <a class="dropdown-item text-primary fw-bold" href="admin/index.php">
                                            <i class="fa-solid fa-gauge me-2"></i>Trang quản trị
                                        </a>
                                    </li>
                                    <li><hr class="dropdown-divider"></li>
                                <?php endif; ?>
                                
                                <li><a class="dropdown-item" href="../views/history.php"><i class="fa-solid fa-box-open me-2"></i>Đơn hàng của tôi</a></li>
                                <li><a class="dropdown-item" href="#"><i class="fa-solid fa-user-gear me-2"></i>Tài khoản</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <!-- Sửa đường dẫn logout cho đúng thư mục views -->
                                    <a class="dropdown-item text-danger fw-bold" href="views/logout.php">
                                        <i class="fa-solid fa-right-from-bracket me-2"></i>Đăng xuất
                                    </a>
                                </li>
                            </ul>
                        </div>
                    <?php else: ?>
                        <!-- TRƯỜNG HỢP CHƯA ĐĂNG NHẬP -->
                        <a href="views/login.php" class="btn btn-sm btn-outline-danger rounded-pill px-3 fw-bold" style="border-width: 2px;">
                            <i class="fa-regular fa-user me-1"></i> Đăng nhập
                        </a>
                    <?php endif; ?>
                </div>

            </div>
            
        </div>
    </nav>