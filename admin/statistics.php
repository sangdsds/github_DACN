<?php
include('../config/huongviviet.php');

// --- XỬ LÝ LỌC THỜI GIAN ---
// Mặc định lấy tháng và năm hiện tại nếu không có request từ URL
$current_day = date('d');
$current_month = date('m');
$current_year = date('Y');

$selected_month = isset($_GET['month']) ? (int)$_GET['month'] : $current_month;
$selected_year  = isset($_GET['year']) ? (int)$_GET['year'] : $current_year;

// Trạng thái đơn hàng (đã giao hoặc đơn thành công)
$status_condition = "status != 'cancelled'"; 

// --- 1. CÁC THẺ THỐNG KÊ (GIỮ NGUYÊN THEO THỜI GIAN THỰC TẾ ĐỂ THEO DÕI) ---
// Doanh thu HÔM NAY (Real-time)
$stmt = $pdo->prepare("SELECT SUM(total_amount) FROM orders WHERE DATE(created_at) = CURDATE() AND $status_condition");
$stmt->execute();
$today_revenue = $stmt->fetchColumn() ?: 0;

// Doanh thu THÁNG NAY (Real-time)
$stmt = $pdo->prepare("SELECT SUM(total_amount) FROM orders WHERE MONTH(created_at) = MONTH(CURRENT_DATE()) AND YEAR(created_at) = YEAR(CURRENT_DATE()) AND $status_condition");
$stmt->execute();
$month_revenue = $stmt->fetchColumn() ?: 0;

// Doanh thu NĂM NAY (Real-time)
$stmt = $pdo->prepare("SELECT SUM(total_amount) FROM orders WHERE YEAR(created_at) = YEAR(CURRENT_DATE()) AND $status_condition");
$stmt->execute();
$year_revenue = $stmt->fetchColumn() ?: 0;


// --- 2. DỮ LIỆU BẢNG (PHỤ THUỘC VÀO BỘ LỌC NGƯỜI DÙNG CHỌN) ---

// Bảng 1: Doanh thu từng ngày trong THÁNG ĐƯỢC CHỌN ($selected_month)
// Lưu ý: Mình dùng tham số ? trong SQL để bảo mật hơn
$sql_days = "SELECT DATE(created_at) as ngay, COUNT(id) as so_don, SUM(total_amount) as tong_tien 
             FROM orders 
             WHERE MONTH(created_at) = ? AND YEAR(created_at) = ? AND $status_condition
             GROUP BY DATE(created_at) 
             ORDER BY ngay DESC";
$stmt = $pdo->prepare($sql_days);
$stmt->execute([$selected_month, $selected_year]);
$daily_stats = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Bảng 2: Doanh thu từng tháng trong NĂM ĐƯỢC CHỌN ($selected_year)
$sql_months = "SELECT MONTH(created_at) as thang, COUNT(id) as so_don, SUM(total_amount) as tong_tien 
               FROM orders 
               WHERE YEAR(created_at) = ? AND $status_condition
               GROUP BY MONTH(created_at) 
               ORDER BY thang DESC";
$stmt = $pdo->prepare($sql_months);
$stmt->execute([$selected_year]);
$monthly_stats = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Thống kê Doanh thu - Admin Food</title>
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
        <ul class="nav nav-pills flex-column mb-auto">
            <li><a href="dashboard.php" class="nav-link"><i class="fas fa-tachometer-alt me-2"></i> Dashboard</a></li>
            <li><a href="admin.php" class="nav-link"><i class="fas fa-users me-2"></i> Quản lý Tài khoản</a></li>
            <li><a href="categories.php" class="nav-link"><i class="fas fa-list me-2"></i> Danh mục Món</a></li>
            <li><a href="products.php" class="nav-link"><i class="fas fa-hamburger me-2"></i> Quản lý Món ăn</a></li>
            <li><a href="order_management.php" class="nav-link"><i class="fas fa-shopping-cart me-2"></i> Quản lý Đơn hàng</a></li>
            <li><a href="statistics.php" class="nav-link active"><i class="fas fa-chart-line me-2"></i> Thống kê Doanh thu</a></li>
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

    <div class="flex-grow-1 main-content bg-light p-4">
        <h2 class="mb-4">Báo Cáo Doanh Thu</h2>

        <div class="row mb-4">
            <div class="col-md-4">
                <div class="card text-white bg-success shadow-sm h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="card-title text-uppercase mb-0">Hôm nay (<?= date('d/m') ?>)</h6>
                                <h3 class="mt-2 mb-0"><?= number_format($today_revenue, 0, ',', '.') ?> đ</h3>
                            </div>
                            <i class="fas fa-calendar-day fa-2x opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-white bg-primary shadow-sm h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="card-title text-uppercase mb-0">Tháng này (T<?= date('m') ?>)</h6>
                                <h3 class="mt-2 mb-0"><?= number_format($month_revenue, 0, ',', '.') ?> đ</h3>
                            </div>
                            <i class="fas fa-calendar-alt fa-2x opacity-50"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-white bg-warning shadow-sm h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="card-title text-uppercase mb-0 text-dark">Năm nay (<?= date('Y') ?>)</h6>
                                <h3 class="mt-2 mb-0 text-dark"><?= number_format($year_revenue, 0, ',', '.') ?> đ</h3>
                            </div>
                            <i class="fas fa-chart-pie fa-2x opacity-50 text-dark"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card shadow-sm mb-4">
            <div class="card-body bg-white">
                <form action="" method="GET" class="row g-3 align-items-end">
                    <div class="col-auto">
                        <label for="month" class="form-label fw-bold">Chọn Tháng:</label>
                        <select name="month" id="month" class="form-select">
                            <?php for ($m = 1; $m <= 12; $m++): ?>
                                <option value="<?= $m ?>" <?= ($m == $selected_month) ? 'selected' : '' ?>>
                                    Tháng <?= $m ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="col-auto">
                        <label for="year" class="form-label fw-bold">Chọn Năm:</label>
                        <select name="year" id="year" class="form-select">
                            <?php 
                            // Hiển thị từ 5 năm trước đến năm hiện tại + 1
                            $start_year = date('Y') - 5;
                            $end_year = date('Y') + 1;
                            for ($y = $end_year; $y >= $start_year; $y--): ?>
                                <option value="<?= $y ?>" <?= ($y == $selected_year) ? 'selected' : '' ?>>
                                    Năm <?= $y ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="col-auto">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-filter me-2"></i>Xem Báo Cáo</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="row">
            <div class="col-md-7">
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-white py-3">
                        <h5 class="mb-0 text-primary">
                            <i class="fas fa-table me-2"></i>
                            Chi tiết tháng <?= $selected_month ?>/<?= $selected_year ?>
                        </h5>
                    </div>
                    <div class="card-body">
                        <table class="table table-hover table-bordered">
                            <thead class="table-light">
                                <tr>
                                    <th>Ngày</th>
                                    <th class="text-center">Số đơn</th>
                                    <th class="text-end">Doanh thu</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(count($daily_stats) > 0): ?>
                                    <?php foreach($daily_stats as $day): ?>
                                    <tr>
                                        <td><?= date('d/m/Y', strtotime($day['ngay'])) ?></td>
                                        <td class="text-center"><span class="badge bg-secondary"><?= $day['so_don'] ?></span></td>
                                        <td class="text-end fw-bold text-success">
                                            <?= number_format($day['tong_tien'], 0, ',', '.') ?> đ
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="3" class="text-center py-3">Không có đơn hàng nào trong tháng <?= $selected_month ?>/<?= $selected_year ?></td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-md-5">
                <div class="card shadow-sm">
                    <div class="card-header bg-white py-3">
                        <h5 class="mb-0 text-warning">
                            <i class="fas fa-calendar me-2"></i>
                            Tổng hợp năm <?= $selected_year ?>
                        </h5>
                    </div>
                    <div class="card-body">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Tháng</th>
                                    <th class="text-end">Doanh thu</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(count($monthly_stats) > 0): ?>
                                    <?php foreach($monthly_stats as $month): ?>
                                    <tr class="<?= ($month['thang'] == $selected_month) ? 'table-info' : '' ?>">
                                        <td>Tháng <?= $month['thang'] ?></td>
                                        <td class="text-end fw-bold">
                                            <?= number_format($month['tong_tien'], 0, ',', '.') ?> đ
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="2" class="text-center">Chưa có dữ liệu năm <?= $selected_year ?></td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>