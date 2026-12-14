<?php

require_once 'core.php';

header('Content-Type: application/json; charset=utf-8');
$valid = array('success' => false, 'messages' => array());

if ($_SERVER['REQUEST_METHOD'] === 'POST' || !empty($_POST)) {
    $orderId = isset($_POST['orderId']) ? (int) $_POST['orderId'] : 0;

    if ($orderId <= 0) {
        $valid['messages'][] = "Invalid order ID.";
        echo json_encode($valid);
        exit;
    }

    $orderDate      = !empty($_POST['orderDate']) ? date('Y-m-d', strtotime($_POST['orderDate'])) : date('Y-m-d');
    $clientName     = trim($_POST['clientName'] ?? '');
    $clientContact  = trim($_POST['clientContact'] ?? '');
    $clientAddress  = trim($_POST['clientAddress'] ?? $_POST['client_address'] ?? '');

    $installDateRaw = trim($_POST['installDate'] ?? $_POST['install_date'] ?? '');
    $installDate    = null;
    if ($installDateRaw !== '') {
        $timestamp = strtotime(str_replace('/', '-', $installDateRaw));
        if ($timestamp !== false) {
            $installDate = date('Y-m-d', $timestamp);
        }
    }

    $subTotalValue    = (float) ($_POST['subTotalValue'] ?? 0);
    $vatValue         = (float) ($_POST['vatValue'] ?? 0);
    $totalAmountValue = (float) ($_POST['totalAmountValue'] ?? 0);
    $discount         = (float) ($_POST['discount'] ?? 0);
    $grandTotalValue  = (float) ($_POST['grandTotalValue'] ?? 0);
    $paid             = (float) ($_POST['paid'] ?? 0);
    $dueValue         = (float) ($_POST['dueValue'] ?? 0);
    $paymentType      = trim($_POST['paymentType'] ?? '');
    $paymentStatus    = trim($_POST['paymentStatus'] ?? '');
    $paymentPlace     = trim($_POST['paymentPlace'] ?? '');
    $gstn             = trim($_POST['gstn'] ?? '');
    $userid           = (int) ($_SESSION['userId'] ?? 0);

    $productNames     = $_POST['productName'] ?? array();
    $quantities       = $_POST['quantity'] ?? array();
    $rateValues       = $_POST['rateValue'] ?? array();
    $totalValues      = $_POST['totalValue'] ?? array();

    if ($why = v_order_check($clientName, $clientContact, $clientAddress, $gstn, $orderDate, $installDate, $subTotalValue, $discount, $grandTotalValue, $paid, $paymentType, $paymentStatus, $paymentPlace)) {
        $valid['messages'][] = $why;
        echo json_encode($valid);
        exit;
    }

    $connect->begin_transaction();

    try {
        $updateOrderSql = "UPDATE orders SET
            order_date = ?,
            client_name = ?,
            client_contact = ?,
            client_address = ?,
            install_date = ?,
            sub_total = ?,
            vat = ?,
            total_amount = ?,
            discount = ?,
            grand_total = ?,
            paid = ?,
            due = ?,
            payment_type = ?,
            payment_status = ?,
            order_status = 1,
            user_id = ?,
            payment_place = ?,
            gstn = ?
            WHERE order_id = ?";

        $stmtOrder = $connect->prepare($updateOrderSql);
        if (!$stmtOrder) {
            throw new Exception("Prepare failed: " . $connect->error);
        }

        $stmtOrder->bind_param(
            "sssssdddddddssissi",
            $orderDate,
            $clientName,
            $clientContact,
            $clientAddress,
            $installDate,
            $subTotalValue,
            $vatValue,
            $totalAmountValue,
            $discount,
            $grandTotalValue,
            $paid,
            $dueValue,
            $paymentType,
            $paymentStatus,
            $userid,
            $paymentPlace,
            $gstn,
            $orderId
        );

        if (!$stmtOrder->execute()) {
            throw new Exception("Execute failed: " . $stmtOrder->error);
        }
        $stmtOrder->close();

        // Restore stock from existing order_item rows
        $existingItemsSql = "SELECT product_id, quantity FROM order_item WHERE order_id = ? AND order_item_status = 1";
        $stmtExisting = $connect->prepare($existingItemsSql);
        if (!$stmtExisting) {
            throw new Exception("Prepare existing items failed: " . $connect->error);
        }
        $stmtExisting->bind_param("i", $orderId);
        $stmtExisting->execute();
        $existingResult = $stmtExisting->get_result();

        $restoreQtySql = "UPDATE product SET quantity = quantity + ? WHERE product_id = ?";
        $stmtRestore = $connect->prepare($restoreQtySql);
        if (!$stmtRestore) {
            throw new Exception("Prepare restore stock failed: " . $connect->error);
        }

        while ($row = $existingResult->fetch_assoc()) {
            $oldProductId = (int) $row['product_id'];
            $oldQty       = (int) $row['quantity'];

            if ($oldProductId > 0 && $oldQty > 0) {
                $stmtRestore->bind_param("ii", $oldQty, $oldProductId);
                if (!$stmtRestore->execute()) {
                    throw new Exception("Failed to restore product stock.");
                }
            }
        }
        $stmtRestore->close();
        $stmtExisting->close();

        // Remove old order items once
        $deleteItemsSql = "DELETE FROM order_item WHERE order_id = ?";
        $stmtDelete = $connect->prepare($deleteItemsSql);
        if (!$stmtDelete) {
            throw new Exception("Prepare delete items failed: " . $connect->error);
        }
        $stmtDelete->bind_param("i", $orderId);
        if (!$stmtDelete->execute()) {
            throw new Exception("Failed to remove old order items.");
        }
        $stmtDelete->close();

        // Insert updated order items and deduct new stock
        $deductQtySql = "UPDATE product SET quantity = quantity - ? WHERE product_id = ?";
        $stmtDeduct = $connect->prepare($deductQtySql);
        if (!$stmtDeduct) {
            throw new Exception("Prepare deduct stock failed: " . $connect->error);
        }

        $insertItemSql = "INSERT INTO order_item (order_id, product_id, quantity, rate, total, order_item_status)
                          VALUES (?, ?, ?, ?, ?, 1)";
        $stmtInsert = $connect->prepare($insertItemSql);
        if (!$stmtInsert) {
            throw new Exception("Prepare insert item failed: " . $connect->error);
        }

        $itemCount = count($productNames);
        for ($x = 0; $x < $itemCount; $x++) {
            $productId = (int) ($productNames[$x] ?? 0);
            $qty       = (int) ($quantities[$x] ?? 0);
            $rate      = (float) ($rateValues[$x] ?? 0);
            $lineTotal = (float) ($totalValues[$x] ?? ($qty * $rate));

            if ($productId <= 0 || $qty <= 0) {
                continue;
            }

            $chkRes = $connect->query("SELECT product_name, CAST(quantity AS SIGNED) AS q FROM product WHERE product_id = " . $productId . " FOR UPDATE");
            $chkRow = $chkRes ? $chkRes->fetch_assoc() : null;
            if (!$chkRow) {
                throw new Exception("A selected product no longer exists.");
            }
            if ((int) $chkRow['q'] < $qty) {
                throw new Exception('Not enough stock for "' . $chkRow['product_name'] . '". Available: ' . (int) $chkRow['q'] . ', requested: ' . $qty . '.');
            }

            $stmtDeduct->bind_param("ii", $qty, $productId);
            if (!$stmtDeduct->execute()) {
                throw new Exception("Failed to deduct product stock.");
            }

            $stmtInsert->bind_param("iiidd", $orderId, $productId, $qty, $rate, $lineTotal);
            if (!$stmtInsert->execute()) {
                throw new Exception("Failed to insert updated order item.");
            }
        }

        $stmtDeduct->close();
        $stmtInsert->close();

        $connect->commit();

        $logDetails = "Order Date: $orderDate | Client: $clientName | Contact: $clientContact | "
            . "Address: $clientAddress | Install Date: " . ($installDate ?? 'N/A') . " | "
            . "Sub Total: $subTotalValue | Total: $totalAmountValue | Grand Total: $grandTotalValue | "
            . "Paid: $paid | Due: $dueValue | Type: $paymentType | Status: $paymentStatus | Place: $paymentPlace";

        if (function_exists('writeSystemLog')) {
            writeSystemLog($connect, "Edit Order", "Updated Order #$orderId | $logDetails");
        } elseif (function_exists('addSystemLog')) {
            addSystemLog($connect, "Edit Order", "Order #$orderId | $logDetails");
        }

        $valid['success'] = true;
        $valid['messages'][] = "Successfully Updated";
    } catch (Exception $e) {
        $connect->rollback();
        $valid['success'] = false;
        $valid['messages'][] = $e->getMessage();
    }

    $connect->close();
}

echo json_encode($valid);