<?php
/**
 * Create an order (AJAX, returns JSON).
 * - prepared statements + one transaction (an order is saved completely or not at all)
 * - saves the logged-in user, accepts an empty install date
 * - refuses to sell more than the stock on hand
 * - ignores an identical second submit within a few seconds (double click)
 * - makes sure the client appears on the Clients page as a "Client"
 */
require_once 'core.php';

header('Content-Type: application/json; charset=utf-8');
$valid = array('success' => false, 'messages' => '', 'order_id' => '');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode($valid);
    exit;
}

function co_num($key): string
{
    $v = $_POST[$key] ?? null;
    return is_numeric($v) ? (string) $v : '0';
}
function co_date($raw): ?string
{
    $raw = trim((string) $raw);
    if ($raw === '') return null;
    $t = strtotime($raw);
    return $t === false ? null : date('Y-m-d', $t);
}

$orderDate     = co_date($_POST['orderDate'] ?? '') ?? date('Y-m-d');
$installDate   = co_date($_POST['installDate'] ?? '');
$clientName    = trim((string) ($_POST['clientName'] ?? ''));
$clientContact = trim((string) ($_POST['clientContact'] ?? ''));
$clientAddress = trim((string) ($_POST['clientAddress'] ?? ''));
$gstn          = trim((string) ($_POST['gstn'] ?? ''));
$subTotal      = co_num('subTotalValue');
$vat           = co_num('vatValue');
$totalAmount   = co_num('totalAmountValue');
$discount      = co_num('discount');
$grandTotal    = co_num('grandTotalValue');
$paid          = co_num('paid');
$due           = co_num('dueValue');
$paymentType   = (int) ($_POST['paymentType'] ?? 0);
$paymentStatus = (int) ($_POST['paymentStatus'] ?? 0);
$paymentPlace  = (int) ($_POST['paymentPlace'] ?? 0);
$userId        = (int) ($_SESSION['userId'] ?? 0);

$orderDateStr = co_date($_POST['orderDate'] ?? '') ?? date('Y-m-d');
if ($why = v_order_check($clientName, $clientContact, $clientAddress, $gstn, $orderDateStr, $installDate, $subTotal, $discount, $grandTotal, $paid, $paymentType, $paymentStatus, $paymentPlace)) {
    $valid['messages'] = $why;
    echo json_encode($valid);
    exit;
}

// Same form sent twice in a row (double click / slow connection)
$fingerprint = md5(json_encode($_POST));
if (($_SESSION['last_order_fp'] ?? '') === $fingerprint && time() - ($_SESSION['last_order_at'] ?? 0) < 10) {
    $valid['messages'] = 'This order was just saved. Open Manage Orders to see it.';
    echo json_encode($valid);
    exit;
}

$productIds = $_POST['productName'] ?? array();
$quantities = $_POST['quantity'] ?? array();
$rates      = $_POST['rateValue'] ?? array();
$totals     = $_POST['totalValue'] ?? array();

$lines = array();
foreach ((array) $productIds as $i => $pid) {
    $pid = (int) $pid;
    $qty = (int) ($quantities[$i] ?? 0);
    if ($pid > 0 && $qty > 0) {
        $lines[] = array(
            'product' => $pid,
            'qty'     => $qty,
            'rate'    => is_numeric($rates[$i] ?? null) ? (string) $rates[$i] : '0',
            'total'   => is_numeric($totals[$i] ?? null) ? (string) $totals[$i] : '0',
        );
    }
}

foreach ($lines as $ln) {
    if ($ln['qty'] > 100000 || (float) $ln['rate'] < 0 || (float) $ln['total'] < 0) {
        $valid['messages'] = 'A product line has an invalid quantity or price.';
        echo json_encode($valid);
        exit;
    }
}
if (!$lines) {
    $valid['messages'] = 'Add at least one product with a quantity.';
    echo json_encode($valid);
    exit;
}

$orderId = 0;
$connect->begin_transaction();
try {
    $st = $connect->prepare(
        'INSERT INTO orders (order_date, client_name, client_contact, client_address, install_date,
                             sub_total, vat, total_amount, discount, grand_total, paid, due,
                             payment_type, payment_status, payment_place, gstn, order_status, user_id)
         VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,1,?)'
    );
    if (!$st) throw new Exception('Could not prepare the order: ' . $connect->error);
    $st->bind_param(
        'ssssssssssssiiisi',
        $orderDate, $clientName, $clientContact, $clientAddress, $installDate,
        $subTotal, $vat, $totalAmount, $discount, $grandTotal, $paid, $due,
        $paymentType, $paymentStatus, $paymentPlace, $gstn, $userId
    );
    if (!$st->execute()) throw new Exception('Could not save the order: ' . $st->error);
    $orderId = (int) $connect->insert_id;
    $st->close();

    $stockSel = $connect->prepare('SELECT product_name, quantity FROM product WHERE product_id = ? FOR UPDATE');
    $stockUpd = $connect->prepare('UPDATE product SET quantity = ? WHERE product_id = ?');
    $itemIns  = $connect->prepare('INSERT INTO order_item (order_id, product_id, quantity, rate, total, order_item_status) VALUES (?,?,?,?,?,1)');
    if (!$stockSel || !$stockUpd || !$itemIns) throw new Exception('Could not prepare the order items.');

    foreach ($lines as $ln) {
        $stockSel->bind_param('i', $ln['product']);
        $stockSel->execute();
        $stockSel->store_result();
        $stockSel->bind_result($pName, $pQty);
        if (!$stockSel->fetch()) throw new Exception('A selected product no longer exists.');
        $stockSel->free_result();

        if ((int) $pQty < $ln['qty']) {
            throw new Exception('Not enough stock for "' . $pName . '". Available: ' . (int) $pQty . ', requested: ' . $ln['qty'] . '.');
        }
        $newQty = (string) ((int) $pQty - $ln['qty']);
        $stockUpd->bind_param('si', $newQty, $ln['product']);
        if (!$stockUpd->execute()) throw new Exception('Could not update the stock.');

        $qtyStr = (string) $ln['qty'];
        $itemIns->bind_param('iisss', $orderId, $ln['product'], $qtyStr, $ln['rate'], $ln['total']);
        if (!$itemIns->execute()) throw new Exception('Could not save an order item.');
    }
    $stockSel->close();
    $stockUpd->close();
    $itemIns->close();

    $connect->commit();
} catch (Exception $e) {
    $connect->rollback();
    $valid['messages'] = $e->getMessage();
    $connect->close();
    echo json_encode($valid);
    exit;
}

$_SESSION['last_order_fp'] = $fingerprint;
$_SESSION['last_order_at'] = time();

// ---- Keep the Clients page in step (never blocks the order if it fails) ----
try {
    $digits = function ($v) { return preg_replace('/\D+/', '', (string) $v); };
    $mine = $digits($clientContact);
    $found = null;
    $cs = $connect->prepare('SELECT id, contact, status, assessment_id FROM clients WHERE LOWER(TRIM(name)) = LOWER(?)');
    $cs->bind_param('s', $clientName);
    $cs->execute();
    $res = $cs->get_result();
    while ($c = $res->fetch_assoc()) {
        $theirs = $digits($c['contact']);
        if ($mine === '' || $theirs === '' || $mine === $theirs) { $found = $c; break; }
    }
    $cs->close();

    if ($found) {
        if ($found['status'] !== 'client') {
            $up = $connect->prepare("UPDATE clients SET status = 'client' WHERE id = ?");
            $up->bind_param('i', $found['id']);
            $up->execute();
            $up->close();
            if (!empty($found['assessment_id'])) {
                $aid = (int) $found['assessment_id'];
                $connect->query("UPDATE site_assessments SET assessment_status = 'Closed Won' WHERE assessment_id = {$aid}");
            }
        }
    } else {
        $note = 'Synced from Order #' . $orderId;
        $ins = $connect->prepare("INSERT INTO clients (name, contact, address, status, notes) VALUES (?,?,?,'client',?)");
        $ins->bind_param('ssss', $clientName, $clientContact, $clientAddress, $note);
        $ins->execute();
        $ins->close();
    }
} catch (Throwable $e) {
    // the order is already saved; the Clients page can be fixed by hand
}

addSystemLog($connect, 'Create Order', "Order #{$orderId} | Client: {$clientName} | Grand Total: {$grandTotal} | Paid: {$paid}");

$valid['success']  = true;
$valid['order_id'] = $orderId;
$valid['messages'] = 'Successfully saved';
$connect->close();
echo json_encode($valid);
