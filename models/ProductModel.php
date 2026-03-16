<?php
class ProductModel {
    private $conn;

    /**
     * Constructor nhận vào đối tượng kết nối PDO
     * @param PDO $db Biến $pdo được lấy từ file config/huongviviet.php
     */
    public function __construct($db) {
        // Gán trực tiếp đối tượng PDO vào biến kết nối của class
        $this->conn = $db;
    }

    // Lấy danh sách danh mục
    public function getCategories() {
        try {
            // LƯU Ý: Đảm bảo tên bảng trong DB là 'categories'
            $sql = "SELECT * FROM categories";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }

    // Lấy danh sách sản phẩm (Kèm xử lý dữ liệu)
    public function getProducts() {
        try {
            // Câu truy vấn lấy dữ liệu, JOIN với bảng categories và reviews (nếu có)
            // Nếu chưa có bảng reviews, bạn có thể xóa dòng LEFT JOIN reviews và dòng avg_rating
            $sql = "
                SELECT 
                    p.*, 
                    c.name as category_name,
                    -- Nếu có bảng reviews thì tính trung bình, không thì để mặc định
                    -- COALESCE(AVG(r.rating), 5) as avg_rating,
                    -- COUNT(r.id) as review_count
                    5.0 as avg_rating, -- Tạm thời set cứng nếu chưa có bảng reviews
                    0 as review_count
                FROM products p
                LEFT JOIN categories c ON p.category_slug = c.slug
                -- LEFT JOIN reviews r ON p.id = r.product_id
                GROUP BY p.id
            ";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute();
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Xử lý và chuẩn hóa dữ liệu đầu ra
            foreach ($data as &$row) {
                // Ép kiểu dữ liệu số
                $row['id'] = (int)$row['id'];
                $row['price'] = (int)$row['price'];
                $row['avg_rating'] = isset($row['avg_rating']) ? round((float)$row['avg_rating'], 1) : 5.0;
                $row['review_count'] = isset($row['review_count']) ? (int)$row['review_count'] : 0;
                
                // --- MAPPING DỮ LIỆU (QUAN TRỌNG) ---
                
                // 1. Category Slug
                $row['category'] = $row['category_slug'] ?? 'other';
                
                // 2. Description (DB là description -> Code dùng desc)
                if (isset($row['description'])) {
                    $row['desc'] = $row['description'];
                }

                // 3. Image URL (DB là image_url -> Code dùng image)
                // Ưu tiên lấy link ảnh đầy đủ từ DB
                if (isset($row['image_url']) && !empty($row['image_url'])) {
                    $row['image'] = $row['image_url'];
                } else {
                    // Ảnh mặc định nếu thiếu
                    $row['image'] = 'https://placehold.co/300x200?text=No+Image';
                }
            }
            unset($row); // Hủy tham chiếu

            return $data;

        } catch (PDOException $e) {
            // Fallback: Nếu câu query phức tạp bị lỗi (ví dụ do thiếu bảng), chạy query đơn giản
            try {
                $stmt = $this->conn->prepare("SELECT * FROM products");
                $stmt->execute();
                return $stmt->fetchAll(PDO::FETCH_ASSOC);
            } catch (Exception $ex) {
                return [];
            }
        }
    }
}
?>