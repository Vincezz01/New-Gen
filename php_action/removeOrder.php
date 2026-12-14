<?php
/**
 * Remove an order (AJAX, returns JSON).
 * The order is hidden (order_status = 2), not erased, and the products on it go back into stock.
 */
require_once 'core.php';

header('Content-Type: application/json; charset=utf-8');
$valid = array('success' => false, 'messages' => '');

$orderId = (int) ($_POST['orderId'] ?? 0);
if ($orderId <= 0) {
    $valid['messages'] = 'Invalid order.';
    echo json_encode($valid);
    exit;
}

$connect->begin_transaction();
try {
    $chk = $connect->prepare('SELECT order_status FROM orders WHERE order_id = ? FOR UPDATE');
    $chk->bind_param('i', $orderId);
    $chk->execute();
    $chk->bind_result($status);
    if (!$chk->fetch()) throw new Exception('Order not found.');
    $chk->close();

    if ((int) $status !== 2) {
        // put the stock back (only items that are still active)
        $items = $connect->prepare('SELECT product_id, quantity FROM order_item WHERE order_id = ? AND order_item_status = 1');
        $items->bind_param('i', $orderId);
        $items->execute();
        $rows = $items->get_result()->fetch_all(MYSQLI_ASSOC);
        $items->close();

        $back = $connect->prepare('UPDATE product SET quantity = CAST(quantity AS SIGNED) + ? WHERE product_id = ?');
        foreach ($rows as $r) {
            $q = (int) $r['quantity'];
            $p = (int) $r['product_id'];
            if ($q > 0 && $p > 0) {
                $back->bind_param('ii', $q, $p);
                $back->execute();
            }
        }
        $back->close();

        $o = $connect->prepare('UPDATE orders SET order_status = 2 WHERE order_id = ?');
        $o->bind_param('i', $orderId);
        $o->execute();
        $o->close();

        $oi = $connect->prepare('UPDATE order_item SET order_item_status = 2 WHERE order_id = ?');
        $oi->bind_param('i', $orderId);
        $oi->execute();
        $oi->close();
    }
    $connect->commit();

    addSystemLog($connect, 'Delete Order', 'Removed Order ID #' . $orderId . ' (stock returned)');
    $valid['success'] = true;
    $valid['messages'] = 'Successfully Removed';
} catch (Exception $e) {
    $connect->rollback();
    $valid['messages'] = 'Error while removing the order: ' . $e->getMessage();
}

$connect->close();
echo json_encode($valid);
