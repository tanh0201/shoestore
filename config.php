<?php
$host = "localhost";
$user = "root";
$pass = "";
$dbname = "shoestore";

$conn = mysqli_connect($host, $user, $pass, $dbname);

if (!$conn) {
    die("Kết nối thất bại: " . mysqli_connect_error());
}

/**
 * Get active promotion discount for a product
 * Returns array with: ['discount_percent' => int, 'new_price' => float]
 */
if (!function_exists('getProductPromotion')) {
    function getProductPromotion($product_id, $current_price, $conn)
    {
        if (!$conn || !$product_id) {
            return ['discount_percent' => 0, 'new_price' => $current_price];
        }

        $today = date('Y-m-d');

        // Query for active promotion containing this product
        $sql = "SELECT p.discount_percent FROM promotions p 
            INNER JOIN promotion_products pp ON p.id = pp.promotion_id
            WHERE pp.product_id = ? 
            AND p.active = 1
            AND p.start_date <= ?
            AND (p.end_date IS NULL OR p.end_date >= ?)
            LIMIT 1";

        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            return ['discount_percent' => 0, 'new_price' => $current_price];
        }

        $stmt->bind_param("iss", $product_id, $today, $today);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result && $result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $discount_percent = intval($row['discount_percent']);
            $discount_amount = ($current_price * $discount_percent) / 100;
            $new_price = $current_price - $discount_amount;

            $stmt->close();
            return [
                'discount_percent' => $discount_percent,
                'new_price' => $new_price
            ];
        }

        $stmt->close();
        return ['discount_percent' => 0, 'new_price' => $current_price];
    }
}
