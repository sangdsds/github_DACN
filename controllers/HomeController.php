<?php
require_once '../models/ProductModel.php';

class HomeController {

    private $model;

    public function __construct($db) {
        $this->model = new ProductModel($db);
    }

    public function index() {
        // 1. Gọi Model để lấy dữ liệu
        $categories = $this->model->getCategories();
        $products = $this->model->getProducts();

        // 2. Gửi dữ liệu sang View và hiển thị
        // Biến $categories và $products sẽ được dùng bên trong file view
        require 'views/index.php';
    }
}

?>