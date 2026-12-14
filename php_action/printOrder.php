<?php
/** Printable invoice for one order (HTML, opened in a print window by order.js). */
require_once 'core.php';
require_once __DIR__ . '/../includes/branding.php';

$orderId = (int) ($_POST['orderId'] ?? 0);

function pi_e($v): string { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }
function pi_money($v): string { return '&#8369;' . number_format((float) $v, 2); }

$st = $connect->prepare('SELECT order_date, client_name, client_contact, client_address, install_date, sub_total, vat, total_amount, discount, grand_total, paid, due, payment_status
                         FROM orders WHERE order_id = ?');
$st->bind_param('i', $orderId);
$st->execute();
$order = $st->get_result()->fetch_assoc();
$st->close();
if (!$order) {
    echo '<p>Order not found.</p>';
    exit;
}

// Business details: Website settings first, admin title as the fallback
$biz = array('name' => '', 'phone' => '', 'email' => '', 'address' => '');
try {
    $rs = $connect->query("SELECT k, v FROM site_settings WHERE k IN ('name','phone','email','address')");
    while ($rs && $r = $rs->fetch_assoc()) { $biz[$r['k']] = $r['v']; }
} catch (Throwable $e) { /* table not created yet */ }
$brand = admin_brand();
if (trim($biz['name']) === '') { $biz['name'] = $brand['admin_title']; }
$logo = $brand['admin_logo'] !== '' ? $brand['admin_logo'] : 'logo.png';

$items = $connect->prepare('SELECT p.product_name, oi.quantity, oi.rate, oi.total
                            FROM order_item oi LEFT JOIN product p ON p.product_id = oi.product_id
                            WHERE oi.order_id = ? AND oi.order_item_status = 1 ORDER BY oi.order_item_id');
$items->bind_param('i', $orderId);
$items->execute();
$rows = $items->get_result()->fetch_all(MYSQLI_ASSOC);
$items->close();

$statusText = array(1 => 'Fully paid', 2 => 'Advance payment', 3 => 'No payment yet');
$install = ($order['install_date'] && $order['install_date'] !== '0000-00-00') ? $order['install_date'] : 'To be scheduled';

$th = 'style="background:#111;color:#fff;padding:8px;text-align:left;-webkit-print-color-adjust:exact;print-color-adjust:exact;"';
$td = 'style="padding:8px;border-bottom:1px solid #ddd;"';

$html  = '<div style="font-family:Arial,Helvetica,sans-serif;color:#111;max-width:820px;margin:0 auto;padding:24px;">';
$html .= '<table style="width:100%;border-collapse:collapse;"><tr>';
$html .= '<td style="vertical-align:top;"><img src="' . pi_e($logo) . '" alt="" style="max-height:80px;max-width:240px;"></td>';
$html .= '<td style="text-align:right;vertical-align:top;line-height:1.5;">';
$html .= '<div style="font-size:22px;font-weight:bold;">' . pi_e($biz['name']) . '</div>';
if ($biz['address'] !== '') $html .= '<div>' . pi_e($biz['address']) . '</div>';
if ($biz['phone'] !== '')   $html .= '<div>Tel: ' . pi_e($biz['phone']) . '</div>';
if ($biz['email'] !== '')   $html .= '<div>' . pi_e($biz['email']) . '</div>';
$html .= '</td></tr></table>';

$html .= '<h2 style="text-align:center;letter-spacing:2px;margin:18px 0;">INVOICE</h2>';

$html .= '<table style="width:100%;border-collapse:collapse;margin-bottom:16px;"><tr>';
$html .= '<td style="vertical-align:top;line-height:1.6;"><strong>Billed to</strong><br>' . pi_e($order['client_name']) . '<br>'
       . pi_e($order['client_contact']) . '<br>' . pi_e($order['client_address']) . '</td>';
$html .= '<td style="vertical-align:top;text-align:right;line-height:1.6;"><strong>Invoice No:</strong> #' . $orderId
       . '<br><strong>Date:</strong> ' . pi_e($order['order_date'])
       . '<br><strong>Installation:</strong> ' . pi_e($install)
       . '<br><strong>Payment:</strong> ' . pi_e($statusText[(int) $order['payment_status']] ?? '') . '</td>';
$html .= '</tr></table>';

$html .= '<table style="width:100%;border-collapse:collapse;"><thead><tr>'
       . "<th $th>#</th><th $th>Item</th><th $th style=\"text-align:right\">Qty</th><th $th style=\"text-align:right\">Rate</th><th $th style=\"text-align:right\">Amount</th>"
       . '</tr></thead><tbody>';
$n = 1;
foreach ($rows as $r) {
    $html .= "<tr><td $td>" . $n++ . "</td><td $td>" . pi_e($r['product_name'] ?? 'Item') . "</td>"
           . "<td $td align=\"right\">" . pi_e($r['quantity']) . "</td><td $td align=\"right\">" . pi_money($r['rate']) . "</td>"
           . "<td $td align=\"right\">" . pi_money($r['total']) . "</td></tr>";
}
$html .= '</tbody></table>';

$line = function ($label, $value, $bold = false) {
    $w = $bold ? 'font-weight:bold;font-size:16px;border-top:2px solid #111;' : '';
    return '<tr><td style="padding:5px 8px;' . $w . '">' . $label . '</td><td style="padding:5px 8px;text-align:right;' . $w . '">' . $value . '</td></tr>';
};
$html .= '<table style="width:320px;margin:16px 0 0 auto;border-collapse:collapse;">';
$html .= $line('Sub total', pi_money($order['sub_total']));
if ((float) $order['vat'] > 0)      $html .= $line('VAT', pi_money($order['vat']));
if ((float) $order['discount'] > 0) $html .= $line('Discount', '- ' . pi_money($order['discount']));
$html .= $line('Grand total', pi_money($order['grand_total']), true);
$html .= $line('Paid', pi_money($order['paid']));
$html .= $line('Balance due', pi_money($order['due']));
$html .= '</table>';

$html .= '<p style="margin-top:48px;text-align:center;color:#555;">Thank you for your business.</p>';
$html .= '</div>';

$connect->close();
echo $html;
