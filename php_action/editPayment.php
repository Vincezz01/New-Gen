<?php
/**
 * Record a payment on an order (AJAX, returns JSON).
 * The paid / due amounts are worked out here from the saved order, never trusted from the browser.
 */
require_once 'core.php';

header('Content-Type: application/json; charset=utf-8');
$valid = array('success' => false, 'messages' => '');

$orderId       = (int) ($_POST['orderId'] ?? 0);
$payAmount     = is_numeric($_POST['payAmount'] ?? null) ? (float) $_POST['payAmount'] : -1;
$paymentType   = (int) ($_POST['paymentType'] ?? 0);
$paymentStatus = (int) ($_POST['paymentStatus'] ?? 0);

if ($orderId <= 0) { $valid['messages'] = 'Invalid order.'; echo json_encode($valid); exit; }
if ($payAmount <= 0 || $payAmount > 1000000000) { $valid['messages'] = 'Enter a payment amount greater than 0.'; echo json_encode($valid); exit; }
if (!in_array($paymentType, array(1, 2, 3, 4), true) && $paymentType !== 0) { $valid['messages'] = 'Choose a valid payment type.'; echo json_encode($valid); exit; }
if (!in_array($paymentStatus, array(0, 1, 2, 3), true)) { $valid['messages'] = 'Choose a valid payment status.'; echo json_encode($valid); exit; }

$connect->begin_transaction();
try {
    $st = $connect->prepare('SELECT grand_total, paid FROM orders WHERE order_id = ? AND order_status = 1 FOR UPDATE');
    $st->bind_param('i', $orderId);
    $st->execute();
    $st->bind_result($grand, $alreadyPaid);
    if (!$st->fetch()) throw new Exception('Order not found.');
    $st->close();

    $grand = (float) $grand;
    $newPaid = (float) $alreadyPaid + $payAmount;
    if ($newPaid > $grand + 0.005) {
        throw new Exception('The payment is more than the amount due (' . number_format($grand - (float) $alreadyPaid, 2) . ').');
    }
    $newDue = round($grand - $newPaid, 2);
    if ($newDue <= 0) {
        $paymentStatus = 1;                 // fully paid
    } elseif ($paymentStatus === 1) {
        $paymentStatus = 2;                 // cannot be "full" while something is still due
    }

    $paidStr = number_format($newPaid, 2, '.', '');
    $dueStr  = number_format($newDue, 2, '.', '');
    $up = $connect->prepare('UPDATE orders SET paid = ?, due = ?, payment_type = ?, payment_status = ? WHERE order_id = ?');
    $up->bind_param('ssiii', $paidStr, $dueStr, $paymentType, $paymentStatus, $orderId);
    if (!$up->execute()) throw new Exception('Could not save the payment.');
    $up->close();
    $connect->commit();

    addSystemLog($connect, 'Order Payment', "Order #{$orderId}: paid {$payAmount}, total paid {$paidStr}, due {$dueStr}");
    $valid['success'] = true;
    $valid['messages'] = 'Successfully Update';
} catch (Exception $e) {
    $connect->rollback();
    $valid['messages'] = $e->getMessage();
}

$connect->close();
echo json_encode($valid);
