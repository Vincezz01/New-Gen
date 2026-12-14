<?php
require_once 'core.php';

header('Content-Type: application/json');

$valid = array(
    'success'  => false,
    'messages' => ''
);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $productId     = v_int('productId', 'Product', 1);
    $productName   = v_str('editProductName', 'Product name', 1, 150);
    $quantity      = v_int('editQuantity', 'Quantity', 0, 1000000);
    $rate          = v_num('editRate', 'Rate', 0, 100000000);
    $brandId       = v_int('editBrandName', 'Brand', 1);
    $categoryId    = v_int('editCategoryName', 'Category', 1);
    $productStatus = (int) v_in('editProductStatus', 'Status', array(1, 2));
    v_exists($connect, 'brands', 'brand_id', $brandId, 'brand');
    v_exists($connect, 'categories', 'categories_id', $categoryId, 'category');

    // 1. Fetch existing product values before updating
    $oldData = null;
    if ($oldStmt = $connect->prepare("SELECT product_name, quantity, rate, active FROM product WHERE product_id = ?")) {
        $oldStmt->bind_param("i", $productId);
        $oldStmt->execute();
        $oldRes = $oldStmt->get_result();
        if ($oldRes && $oldRes->num_rows > 0) {
            $oldData = $oldRes->fetch_assoc();
        }
        $oldStmt->close();
    }

    // 2. Update product safely using prepared statement
    $sql = "UPDATE product
            SET product_name = ?,
                brand_id = ?,
                categories_id = ?,
                quantity = ?,
                rate = ?,
                active = ?,
                status = 1
            WHERE product_id = ?";

    if ($stmt = $connect->prepare($sql)) {
        $stmt->bind_param(
            "siiidii",
            $productName,
            $brandId,
            $categoryId,
            $quantity,
            $rate,
            $productStatus,
            $productId
        );

        if ($stmt->execute()) {
            $details = "Updated Product ID #{$productId} ({$productName})";
            if ($oldData) {
                $details .= " | Qty: {$oldData['quantity']} -> {$quantity}, Price: {$oldData['rate']} -> {$rate}, Status: {$oldData['active']} -> {$productStatus}";
            }

            if (function_exists('writeSystemLog')) {
                writeSystemLog($connect, "Edit Product", $details);
            } elseif (function_exists('addSystemLog')) {
                addSystemLog($connect, "Edit Product", $details);
            }

            $valid['success']  = true;
            $valid['messages'] = "Successfully Updated";
        } else {
            $valid['messages'] = "Error while updating product info: " . $stmt->error;
        }

        $stmt->close();
    } else {
        $valid['messages'] = "Database query preparation failed: " . $connect->error;
    }
}

$connect->close();
echo json_encode($valid);