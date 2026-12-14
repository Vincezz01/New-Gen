<?php
require_once 'core.php';

header('Content-Type: application/json; charset=utf-8');
if (isset($connect) && method_exists($connect, 'set_charset')) {
	$connect->set_charset('utf8mb4');
}

function rp_e($v): string {
	return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function rp_money($v): string {
	return '₱' . number_format((float)$v, 2);
}

function rp_table_exists(mysqli $db, string $table): bool {
	$safe = $db->real_escape_string($table);
	$res = $db->query("SHOW TABLES LIKE '{$safe}'");
	return ($res && $res->num_rows > 0);
}

function rp_bucket_label(string $dateStr, string $groupBy): string {
	if (empty($dateStr) || $dateStr === '0000-00-00') {
		return 'Unspecified';
	}
	try {
		$d = new DateTime(substr($dateStr, 0, 10));
	} catch (Exception $e) {
		return 'Unspecified';
	}
	switch ($groupBy) {
		case 'weekly':
			return $d->format('o') . ' - Week ' . $d->format('W');
		case 'monthly':
			return $d->format('Y-m') . ' (' . $d->format('M Y') . ')';
		case 'quarterly':
			$q = (int)ceil((int)$d->format('n') / 3);
			return $d->format('Y') . ' - Q' . $q;
		case 'yearly':
			return $d->format('Y');
		default:
			return $d->format('Y-m-d');
	}
}

try {
	$rawType    = trim($_POST['reportType'] ?? $_GET['reportType'] ?? 'stocks');
	$reportType = ($rawType === 'inventory') ? 'stocks' : $rawType;
	$startDate  = trim($_POST['startDate'] ?? $_GET['startDate'] ?? date('Y-m-01'));
	$endDate    = trim($_POST['endDate'] ?? $_GET['endDate'] ?? date('Y-m-t'));
	$groupBy    = trim($_POST['groupBy'] ?? $_GET['groupBy'] ?? 'detailed');
	$productId  = (isset($_POST['productId']) && $_POST['productId'] !== '')
		? (int)$_POST['productId']
		: ((isset($_GET['productId']) && $_GET['productId'] !== '') ? (int)$_GET['productId'] : 0);

	if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) $startDate = date('Y-m-01');
	if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate))   $endDate   = date('Y-m-t');
	if ($startDate > $endDate) {
		$tmp = $startDate; $startDate = $endDate; $endDate = $tmp;
	}

	// ---------- Compute Live 5 KPI Cards for Selected Range ----------
	$totalStocks = 0;
	$outOfStockCount = 0;
	$qStock = $connect->query("SELECT COALESCE(SUM(CAST(COALESCE(NULLIF(TRIM(quantity), ''), '0') AS SIGNED)), 0) AS total_units FROM product WHERE status = 1");
	if ($qStock && $r = $qStock->fetch_assoc()) $totalStocks = (int)$r['total_units'];

	$qOos = $connect->query("SELECT COUNT(*) AS cnt FROM product WHERE status = 1 AND CAST(COALESCE(NULLIF(TRIM(quantity), ''), '0') AS SIGNED) <= 0");
	if ($qOos && $r = $qOos->fetch_assoc()) $outOfStockCount = (int)$r['cnt'];

	$totalClients = 0;
	if (rp_table_exists($connect, 'clients')) {
		$qClients = $connect->query("SELECT COUNT(*) AS cnt FROM clients");
		if ($qClients && $r = $qClients->fetch_assoc()) {
			$totalClients = (int)$r['cnt'];
		}
	}
	if ($totalClients === 0 && rp_table_exists($connect, 'orders')) {
		$qOrdClients = $connect->query("SELECT COUNT(DISTINCT NULLIF(TRIM(client_name), '')) AS cnt FROM orders WHERE order_status = 1");
		if ($qOrdClients && $r = $qOrdClients->fetch_assoc()) $totalClients = (int)$r['cnt'];
	}

	$totalRevenue = 0.0;
	if (rp_table_exists($connect, 'orders')) {
		$revStmt = $connect->prepare("SELECT COALESCE(SUM(CAST(NULLIF(TRIM(paid), '') AS DECIMAL(12,2))), 0) AS rev FROM orders WHERE order_status = 1 AND DATE(order_date) BETWEEN ? AND ?");
		if ($revStmt) {
			$revStmt->bind_param('ss', $startDate, $endDate);
			$revStmt->execute();
			$res = $revStmt->get_result();
			if ($res && $r = $res->fetch_assoc()) $totalRevenue = (float)$r['rev'];
			$revStmt->close();
		}
	}

	$totalExpenses = 0.0;
	if (rp_table_exists($connect, 'expenses')) {
		$expStmt = $connect->prepare("SELECT COALESCE(SUM(amount), 0) AS exp_total FROM expenses WHERE DATE(COALESCE(expense_date, exp_date)) BETWEEN ? AND ?");
		if ($expStmt) {
			$expStmt->bind_param('ss', $startDate, $endDate);
			$expStmt->execute();
			$res = $expStmt->get_result();
			if ($res && $r = $res->fetch_assoc()) $totalExpenses = (float)$r['exp_total'];
			$expStmt->close();
		}
	}

	$pendingInstall = 0;
	if (rp_table_exists($connect, 'orders')) {
		$qPend = $connect->query("SELECT COUNT(*) AS cnt FROM orders WHERE order_status = 1 AND (install_date IS NULL OR install_date = '0000-00-00' OR install_date >= CURDATE())");
		if ($qPend && $r = $qPend->fetch_assoc()) $pendingInstall = (int)$r['cnt'];
	}

	$kpis = [
		'totalStocks'     => $totalStocks,
		'outOfStockCount' => $outOfStockCount,
		'totalClients'    => $totalClients,
		'totalRevenue'    => $totalRevenue,
		'totalExpenses'   => $totalExpenses,
		'pendingInstall'  => $pendingInstall,
		'netProfit'       => $totalRevenue - $totalExpenses,
	];

	// ---------- Build Selected Report HTML ----------
	$reportTitle = '';
	$html = '';
	$periodLabel = date('M d, Y', strtotime($startDate)) . ' to ' . date('M d, Y', strtotime($endDate));
	$groupLabel  = ucfirst($groupBy);

	if ($reportType === 'stocks') {
		$reportTitle = 'Number of Stocks (Inventory & Stock Movement History)';
		$prodNameFilterLabel = 'All Active Products';

		$hasBrands     = rp_table_exists($connect, 'brands');
		$hasCategories = rp_table_exists($connect, 'categories');
		$hasStockLogs  = rp_table_exists($connect, 'stock_logs');
		$hasSuppliers  = rp_table_exists($connect, 'suppliers');
		$hasUsers      = rp_table_exists($connect, 'users');

		$brandJoin = $hasBrands ? "LEFT JOIN brands b ON p.brand_id = b.brand_id" : "";
		$brandCol  = $hasBrands ? "b.brand_name" : "'-' AS brand_name";
		$catJoin   = $hasCategories ? "LEFT JOIN categories c ON p.categories_id = c.categories_id" : "";
		$catCol    = $hasCategories ? "c.categories_name" : "'-' AS categories_name";

		if ($productId > 0) {
			$pStmt = $connect->prepare("SELECT p.product_id, p.product_name, p.quantity, p.rate, {$brandCol}, {$catCol}
				FROM product p
				{$brandJoin}
				{$catJoin}
				WHERE p.product_id = ? LIMIT 1");
			$pStmt->bind_param('i', $productId);
			$pStmt->execute();
			$prodRes = $pStmt->get_result();
		} else {
			$prodRes = $connect->query("SELECT p.product_id, p.product_name, p.quantity, p.rate, {$brandCol}, {$catCol}
				FROM product p
				{$brandJoin}
				{$catJoin}
				WHERE p.status = 1
				ORDER BY p.product_name ASC");
		}

		$productsList = [];
		if ($prodRes) {
			while ($pr = $prodRes->fetch_assoc()) {
				$productsList[] = $pr;
			}
			if ($productId > 0 && count($productsList) === 1) {
				$prodNameFilterLabel = $productsList[0]['product_name'];
			}
		}
		if (isset($pStmt) && $pStmt) $pStmt->close();

		// Fetch Stock In / Stock Out movements from stock_logs when available
		$logs = [];
		$totalIn = 0;
		$totalOut = 0;

		if ($hasStockLogs) {
			$supJoin = $hasSuppliers ? "LEFT JOIN suppliers s ON sl.supplier_id = s.supplier_id" : "";
			$supCol  = $hasSuppliers ? "s.supplier_name" : "'-' AS supplier_name";
			$usrJoin = $hasUsers ? "LEFT JOIN users u ON sl.user_id = u.user_id" : "";
			$usrCol  = $hasUsers ? "u.username" : "'-' AS username";

			$logSql = "SELECT sl.log_id, sl.product_id, sl.movement_type, sl.quantity, sl.previous_stock, sl.new_stock,
			                  sl.reference_no, sl.remarks, sl.created_at,
			                  p.product_name, {$supCol}, {$usrCol}
			           FROM stock_logs sl
			           LEFT JOIN product p ON sl.product_id = p.product_id
			           {$supJoin}
			           {$usrJoin}
			           WHERE DATE(sl.created_at) BETWEEN ? AND ?";
			if ($productId > 0) {
				$logSql .= " AND sl.product_id = ?";
			}
			$logSql .= " ORDER BY sl.created_at DESC, sl.log_id DESC";

			$logStmt = $connect->prepare($logSql);
			if ($productId > 0) {
				$logStmt->bind_param('ssi', $startDate, $endDate, $productId);
			} else {
				$logStmt->bind_param('ss', $startDate, $endDate);
			}
			$logStmt->execute();
			$logRes = $logStmt->get_result();

			while ($lr = $logRes->fetch_assoc()) {
				$mType = strtoupper(trim((string)$lr['movement_type']));
				$normalizedType = (strpos($mType, 'IN') !== false) ? 'IN' : 'OUT';
				$lr['normalized_type'] = $normalizedType;
				$qtyVal = abs((int)$lr['quantity']);
				$lr['quantity'] = $qtyVal;
				$logs[] = $lr;
				if ($normalizedType === 'IN') {
					$totalIn += $qtyVal;
				} else {
					$totalOut += $qtyVal;
				}
			}
			$logStmt->close();
		}

		// Optional fallback for Stock Out from order_item + orders if stock_logs has no OUT entries in this range
		if ($totalOut === 0 && rp_table_exists($connect, 'order_item') && rp_table_exists($connect, 'orders')) {
			$outSql = "SELECT oi.order_item_id AS log_id, oi.product_id, 'OUT' AS normalized_type,
			                  CAST(COALESCE(NULLIF(TRIM(oi.quantity), ''), '0') AS UNSIGNED) AS quantity,
			                  NULL AS previous_stock, NULL AS new_stock,
			                  CONCAT('ORD-', o.order_id) AS reference_no,
			                  COALESCE(NULLIF(TRIM(o.client_name), ''), 'Customer Order') AS remarks,
			                  o.order_date AS created_at,
			                  p.product_name, '-' AS supplier_name, '-' AS username
			           FROM order_item oi
			           INNER JOIN orders o ON o.order_id = oi.order_id
			           LEFT JOIN product p ON p.product_id = oi.product_id
			           WHERE o.order_status = 1 AND DATE(o.order_date) BETWEEN ? AND ?";
			if ($productId > 0) {
				$outSql .= " AND oi.product_id = ?";
			}
			$outSql .= " ORDER BY o.order_date DESC, oi.order_item_id DESC";

			$outStmt = $connect->prepare($outSql);
			if ($outStmt) {
				if ($productId > 0) {
					$outStmt->bind_param('ssi', $startDate, $endDate, $productId);
				} else {
					$outStmt->bind_param('ss', $startDate, $endDate);
				}
				$outStmt->execute();
				$outRes = $outStmt->get_result();
				while ($or = $outRes->fetch_assoc()) {
					$qtyVal = abs((int)$or['quantity']);
					$or['quantity'] = $qtyVal;
					$logs[] = $or;
					$totalOut += $qtyVal;
				}
				$outStmt->close();
			}
		}

		$html .= '<div class="report-header-block">';
		$html .= '<h3>' . rp_e($reportTitle) . '</h3>';
		$html .= '<p><strong>Product:</strong> ' . rp_e($prodNameFilterLabel) . ' &nbsp;|&nbsp; <strong>Date Range:</strong> ' . rp_e($periodLabel) . ' &nbsp;|&nbsp; <strong>Grouping:</strong> ' . rp_e($groupLabel) . '</p>';
		$html .= '</div>';

		// 1. Current Product Inventory Table
		$html .= '<h4 style="margin-top:15px;">Current Product Inventory</h4>';
		$html .= '<table class="table table-bordered table-striped report-table">';
		$html .= '<thead><tr><th>Product</th><th>Brand</th><th>Category</th><th class="text-right">Unit Price</th><th class="text-right">Current Stock</th><th class="text-right">Stock Value</th></tr></thead><tbody>';
		$sumQty = 0; $sumVal = 0.0;
		foreach ($productsList as $p) {
			$qty  = (int)$p['quantity'];
			$rate = (float)$p['rate'];
			$val  = $qty * $rate;
			$sumQty += $qty;
			$sumVal += $val;
			$html .= '<tr>';
			$html .= '<td>' . rp_e($p['product_name']) . '</td>';
			$html .= '<td>' . rp_e($p['brand_name'] ?? '-') . '</td>';
			$html .= '<td>' . rp_e($p['categories_name'] ?? '-') . '</td>';
			$html .= '<td class="text-right">' . rp_money($rate) . '</td>';
			$html .= '<td class="text-right">' . number_format($qty) . '</td>';
			$html .= '<td class="text-right">' . rp_money($val) . '</td>';
			$html .= '</tr>';
		}
		if (empty($productsList)) {
			$html .= '<tr><td colspan="6" class="text-center text-muted">No products found.</td></tr>';
		}
		$html .= '</tbody><tfoot><tr class="active"><th colspan="4" class="text-right">Total Inventory</th><th class="text-right">' . number_format($sumQty) . '</th><th class="text-right">' . rp_money($sumVal) . '</th></tr></tfoot></table>';

		// 2. Stock In & Stock Out History Table
		$html .= '<h4 style="margin-top:20px;">Stock In &amp; Stock Out History</h4>';
		if ($groupBy !== 'detailed') {
			$grouped = [];
			foreach ($logs as $l) {
				$bucket = rp_bucket_label((string)$l['created_at'], $groupBy);
				$pName  = $l['product_name'] ?? ('Product #' . $l['product_id']);
				$key    = $bucket . '||' . $pName;
				if (!isset($grouped[$key])) {
					$grouped[$key] = ['period' => $bucket, 'product' => $pName, 'in' => 0, 'out' => 0, 'txns' => 0];
				}
				if (($l['normalized_type'] ?? 'OUT') === 'IN') {
					$grouped[$key]['in'] += (int)$l['quantity'];
				} else {
					$grouped[$key]['out'] += (int)$l['quantity'];
				}
				$grouped[$key]['txns']++;
			}
			$html .= '<table class="table table-bordered table-striped report-table">';
			$html .= '<thead><tr><th>Period (' . rp_e($groupLabel) . ')</th><th>Product</th><th class="text-right">Transactions</th><th class="text-right">Stock In</th><th class="text-right">Stock Out</th><th class="text-right">Net Movement</th></tr></thead><tbody>';
			foreach ($grouped as $g) {
				$net = $g['in'] - $g['out'];
				$html .= '<tr><td>' . rp_e($g['period']) . '</td><td>' . rp_e($g['product']) . '</td><td class="text-right">' . $g['txns'] . '</td><td class="text-right text-success">+' . number_format($g['in']) . '</td><td class="text-right text-danger">-' . number_format($g['out']) . '</td><td class="text-right"><strong>' . ($net >= 0 ? '+' : '') . number_format($net) . '</strong></td></tr>';
			}
			if (empty($grouped)) {
				$html .= '<tr><td colspan="6" class="text-center text-muted">No stock movements recorded in this period.</td></tr>';
			}
			$html .= '</tbody><tfoot><tr class="active"><th colspan="3" class="text-right">Period Totals</th><th class="text-right">+' . number_format($totalIn) . '</th><th class="text-right">-' . number_format($totalOut) . '</th><th class="text-right">' . (($totalIn - $totalOut) >= 0 ? '+' : '') . number_format($totalIn - $totalOut) . '</th></tr></tfoot></table>';
		} else {
			$html .= '<table class="table table-bordered table-striped report-table">';
			$html .= '<thead><tr><th>Date &amp; Time</th><th>Product</th><th>Type</th><th class="text-right">Qty</th><th class="text-right">Prev Stock</th><th class="text-right">New Stock</th><th>Supplier</th><th>Reference</th><th>Remarks</th><th>User</th></tr></thead><tbody>';
			foreach ($logs as $l) {
				$isIn  = ($l['normalized_type'] ?? 'OUT') === 'IN';
				$badge = $isIn ? '<span class="label label-success">STOCK IN</span>' : '<span class="label label-danger">STOCK OUT</span>';
				$sign  = $isIn ? '+' : '-';
				$prev  = ($l['previous_stock'] !== null && $l['previous_stock'] !== '') ? number_format((int)$l['previous_stock']) : '-';
				$newS  = ($l['new_stock'] !== null && $l['new_stock'] !== '') ? number_format((int)$l['new_stock']) : '-';
				$html .= '<tr>';
				$html .= '<td>' . rp_e($l['created_at']) . '</td>';
				$html .= '<td>' . rp_e($l['product_name'] ?? ('#' . $l['product_id'])) . '</td>';
				$html .= '<td>' . $badge . '</td>';
				$html .= '<td class="text-right"><strong>' . $sign . number_format((int)$l['quantity']) . '</strong></td>';
				$html .= '<td class="text-right">' . $prev . '</td>';
				$html .= '<td class="text-right">' . $newS . '</td>';
				$html .= '<td>' . rp_e($l['supplier_name'] ?? '-') . '</td>';
				$html .= '<td>' . rp_e($l['reference_no'] ?? '-') . '</td>';
				$html .= '<td>' . rp_e($l['remarks'] ?? '-') . '</td>';
				$html .= '<td>' . rp_e($l['username'] ?? '-') . '</td>';
				$html .= '</tr>';
			}
			if (empty($logs)) {
				$html .= '<tr><td colspan="10" class="text-center text-muted">No stock movements recorded in this date range.</td></tr>';
			}
			$html .= '</tbody><tfoot><tr class="active"><th colspan="3" class="text-right">Summary</th><th colspan="7">Total Stock In: <strong>+' . number_format($totalIn) . '</strong> &nbsp;|&nbsp; Total Stock Out: <strong>-' . number_format($totalOut) . '</strong> &nbsp;|&nbsp; Net Change: <strong>' . (($totalIn - $totalOut) >= 0 ? '+' : '') . number_format($totalIn - $totalOut) . '</strong></th></tr></tfoot></table>';
		}

	} elseif ($reportType === 'revenue' || $reportType === 'payments') {
		$reportTitle = 'Total Revenue (Payments Collected)';
		$payTypes  = [1 => 'Cheque', 2 => 'Cash', 3 => 'Credit Card'];
		$payStatus = [1 => 'Full Payment', 2 => 'Advance Payment', 3 => 'No Payment'];

		$stmt = $connect->prepare("SELECT order_id, order_date, client_name, client_contact, client_address, install_date, grand_total, paid, due, payment_type, payment_status
			FROM orders
			WHERE order_status = 1 AND DATE(order_date) BETWEEN ? AND ?
			ORDER BY order_date DESC, order_id DESC");
		$stmt->bind_param('ss', $startDate, $endDate);
		$stmt->execute();
		$res = $stmt->get_result();

		$rows = [];
		$sumGrand = 0.0; $sumPaid = 0.0; $sumDue = 0.0;
		while ($r = $res->fetch_assoc()) {
			$rows[] = $r;
			$sumGrand += (float)$r['grand_total'];
			$sumPaid  += (float)$r['paid'];
			$sumDue   += (float)$r['due'];
		}
		$stmt->close();

		$html .= '<div class="report-header-block">';
		$html .= '<h3>' . rp_e($reportTitle) . '</h3>';
		$html .= '<p><strong>Date Range:</strong> ' . rp_e($periodLabel) . ' &nbsp;|&nbsp; <strong>Grouping:</strong> ' . rp_e($groupLabel) . ' &nbsp;|&nbsp; <strong>Orders:</strong> ' . count($rows) . '</p>';
		$html .= '</div>';

		if ($groupBy !== 'detailed') {
			$grouped = [];
			foreach ($rows as $r) {
				$bucket = rp_bucket_label((string)$r['order_date'], $groupBy);
				if (!isset($grouped[$bucket])) {
					$grouped[$bucket] = ['orders' => 0, 'grand' => 0.0, 'paid' => 0.0, 'due' => 0.0];
				}
				$grouped[$bucket]['orders']++;
				$grouped[$bucket]['grand'] += (float)$r['grand_total'];
				$grouped[$bucket]['paid']  += (float)$r['paid'];
				$grouped[$bucket]['due']   += (float)$r['due'];
			}
			$html .= '<table class="table table-bordered table-striped report-table">';
			$html .= '<thead><tr><th>Period (' . rp_e($groupLabel) . ')</th><th class="text-right">Orders</th><th class="text-right">Grand Total</th><th class="text-right">Payments Collected (Paid)</th><th class="text-right">Balance Due</th></tr></thead><tbody>';
			foreach ($grouped as $periodKey => $g) {
				$html .= '<tr><td>' . rp_e($periodKey) . '</td><td class="text-right">' . $g['orders'] . '</td><td class="text-right">' . rp_money($g['grand']) . '</td><td class="text-right text-success"><strong>' . rp_money($g['paid']) . '</strong></td><td class="text-right text-danger">' . rp_money($g['due']) . '</td></tr>';
			}
			if (empty($grouped)) {
				$html .= '<tr><td colspan="5" class="text-center text-muted">No payments collected in this period.</td></tr>';
			}
			$html .= '</tbody><tfoot><tr class="active"><th class="text-right">Total</th><th class="text-right">' . count($rows) . '</th><th class="text-right">' . rp_money($sumGrand) . '</th><th class="text-right">' . rp_money($sumPaid) . '</th><th class="text-right">' . rp_money($sumDue) . '</th></tr></tfoot></table>';
		} else {
			$html .= '<table class="table table-bordered table-striped report-table">';
			$html .= '<thead><tr><th>Order #</th><th>Order Date</th><th>Client Name</th><th>Contact</th><th>Payment Type</th><th>Status</th><th class="text-right">Grand Total</th><th class="text-right">Paid</th><th class="text-right">Due</th></tr></thead><tbody>';
			foreach ($rows as $r) {
				$pt = $payTypes[(int)$r['payment_type']] ?? 'Other';
				$ps = $payStatus[(int)$r['payment_status']] ?? 'Unknown';
				$html .= '<tr>';
				$html .= '<td>#' . (int)$r['order_id'] . '</td>';
				$html .= '<td>' . rp_e($r['order_date']) . '</td>';
				$html .= '<td>' . rp_e($r['client_name']) . '</td>';
				$html .= '<td>' . rp_e($r['client_contact']) . '</td>';
				$html .= '<td>' . rp_e($pt) . '</td>';
				$html .= '<td>' . rp_e($ps) . '</td>';
				$html .= '<td class="text-right">' . rp_money($r['grand_total']) . '</td>';
				$html .= '<td class="text-right text-success"><strong>' . rp_money($r['paid']) . '</strong></td>';
				$html .= '<td class="text-right text-danger">' . rp_money($r['due']) . '</td>';
				$html .= '</tr>';
			}
			if (empty($rows)) {
				$html .= '<tr><td colspan="9" class="text-center text-muted">No payments collected in this date range.</td></tr>';
			}
			$html .= '</tbody><tfoot><tr class="active"><th colspan="6" class="text-right">Totals</th><th class="text-right">' . rp_money($sumGrand) . '</th><th class="text-right">' . rp_money($sumPaid) . '</th><th class="text-right">' . rp_money($sumDue) . '</th></tr></tfoot></table>';
		}

	} elseif ($reportType === 'expenses') {
		$reportTitle = 'Expenses Report';
		$rows = [];
		$sumExp = 0.0;
		$byCat  = [];

		if (rp_table_exists($connect, 'expenses')) {
			$stmt = $connect->prepare("SELECT id, COALESCE(expense_date, exp_date) AS exp_dt, category, description, amount
				FROM expenses
				WHERE DATE(COALESCE(expense_date, exp_date)) BETWEEN ? AND ?
				ORDER BY COALESCE(expense_date, exp_date) DESC, id DESC");
			$stmt->bind_param('ss', $startDate, $endDate);
			$stmt->execute();
			$res = $stmt->get_result();

			while ($r = $res->fetch_assoc()) {
				$rows[] = $r;
				$amt = (float)$r['amount'];
				$sumExp += $amt;
				$cat = $r['category'] ?: 'Uncategorized';
				$byCat[$cat] = ($byCat[$cat] ?? 0.0) + $amt;
			}
			$stmt->close();
		}

		$html .= '<div class="report-header-block">';
		$html .= '<h3>' . rp_e($reportTitle) . '</h3>';
		$html .= '<p><strong>Date Range:</strong> ' . rp_e($periodLabel) . ' &nbsp;|&nbsp; <strong>Grouping:</strong> ' . rp_e($groupLabel) . ' &nbsp;|&nbsp; <strong>Records:</strong> ' . count($rows) . '</p>';
		$html .= '</div>';

		if ($groupBy !== 'detailed') {
			$grouped = [];
			foreach ($rows as $r) {
				$bucket = rp_bucket_label((string)$r['exp_dt'], $groupBy);
				if (!isset($grouped[$bucket])) {
					$grouped[$bucket] = ['count' => 0, 'amount' => 0.0];
				}
				$grouped[$bucket]['count']++;
				$grouped[$bucket]['amount'] += (float)$r['amount'];
			}
			$html .= '<table class="table table-bordered table-striped report-table">';
			$html .= '<thead><tr><th>Period (' . rp_e($groupLabel) . ')</th><th class="text-right">Expense Entries</th><th class="text-right">Total Expenses</th></tr></thead><tbody>';
			foreach ($grouped as $periodKey => $g) {
				$html .= '<tr><td>' . rp_e($periodKey) . '</td><td class="text-right">' . $g['count'] . '</td><td class="text-right text-danger"><strong>' . rp_money($g['amount']) . '</strong></td></tr>';
			}
			if (empty($grouped)) {
				$html .= '<tr><td colspan="3" class="text-center text-muted">No expenses logged in this period.</td></tr>';
			}
			$html .= '</tbody><tfoot><tr class="active"><th class="text-right">Total</th><th class="text-right">' . count($rows) . '</th><th class="text-right">' . rp_money($sumExp) . '</th></tr></tfoot></table>';
		} else {
			$html .= '<table class="table table-bordered table-striped report-table">';
			$html .= '<thead><tr><th>Date</th><th>Category</th><th>Description</th><th class="text-right">Amount</th></tr></thead><tbody>';
			foreach ($rows as $r) {
				$html .= '<tr>';
				$html .= '<td>' . rp_e($r['exp_dt']) . '</td>';
				$html .= '<td>' . rp_e($r['category']) . '</td>';
				$html .= '<td>' . rp_e($r['description'] ?? '') . '</td>';
				$html .= '<td class="text-right text-danger"><strong>' . rp_money($r['amount']) . '</strong></td>';
				$html .= '</tr>';
			}
			if (empty($rows)) {
				$html .= '<tr><td colspan="4" class="text-center text-muted">No expenses logged in this date range.</td></tr>';
			}
			$html .= '</tbody><tfoot><tr class="active"><th colspan="3" class="text-right">Total Expenses</th><th class="text-right">' . rp_money($sumExp) . '</th></tr></tfoot></table>';
		}

		if (!empty($byCat)) {
			arsort($byCat);
			$html .= '<h4 style="margin-top:18px;">Breakdown by Category</h4>';
			$html .= '<table class="table table-bordered table-condensed report-table" style="max-width:480px;">';
			$html .= '<thead><tr><th>Category</th><th class="text-right">Subtotal</th></tr></thead><tbody>';
			foreach ($byCat as $catName => $catSum) {
				$html .= '<tr><td>' . rp_e($catName) . '</td><td class="text-right">' . rp_money($catSum) . '</td></tr>';
			}
			$html .= '</tbody></table>';
		}

	} elseif ($reportType === 'clients') {
		$reportTitle = 'Clients Report';
		$statusLabels = ['inquiry' => 'New Inquiry', 'quoted' => 'Quoted', 'client' => 'Client'];
		$rows = [];
		$sumOrders = 0; $sumPaid = 0.0; $sumDue = 0.0;

		if (rp_table_exists($connect, 'clients')) {
			$stmt = $connect->prepare("SELECT c.id, c.name, c.contact, c.address, c.status, c.created_at,
					COUNT(o.order_id) AS order_count,
					COALESCE(SUM(CAST(NULLIF(TRIM(o.grand_total), '') AS DECIMAL(12,2))), 0) AS total_billed,
					COALESCE(SUM(CAST(NULLIF(TRIM(o.paid), '') AS DECIMAL(12,2))), 0) AS total_paid,
					COALESCE(SUM(CAST(NULLIF(TRIM(o.due), '') AS DECIMAL(12,2))), 0) AS total_due
				FROM clients c
				LEFT JOIN orders o ON LOWER(TRIM(o.client_name)) = LOWER(TRIM(c.name)) AND o.order_status = 1
				WHERE DATE(c.created_at) BETWEEN ? AND ?
				GROUP BY c.id
				ORDER BY c.created_at DESC, c.id DESC");
			$stmt->bind_param('ss', $startDate, $endDate);
			$stmt->execute();
			$res = $stmt->get_result();

			while ($r = $res->fetch_assoc()) {
				$rows[] = $r;
				$sumOrders += (int)$r['order_count'];
				$sumPaid   += (float)$r['total_paid'];
				$sumDue    += (float)$r['total_due'];
			}
			$stmt->close();
		}

		$html .= '<div class="report-header-block">';
		$html .= '<h3>' . rp_e($reportTitle) . '</h3>';
		$html .= '<p><strong>Date Range (Client Created):</strong> ' . rp_e($periodLabel) . ' &nbsp;|&nbsp; <strong>Grouping:</strong> ' . rp_e($groupLabel) . ' &nbsp;|&nbsp; <strong>Clients:</strong> ' . count($rows) . '</p>';
		$html .= '</div>';

		if ($groupBy !== 'detailed') {
			$grouped = [];
			foreach ($rows as $r) {
				$bucket = rp_bucket_label((string)$r['created_at'], $groupBy);
				if (!isset($grouped[$bucket])) {
					$grouped[$bucket] = ['clients' => 0, 'inquiry' => 0, 'quoted' => 0, 'client' => 0, 'paid' => 0.0];
				}
				$grouped[$bucket]['clients']++;
				$st = $r['status'] ?? 'inquiry';
				if (isset($grouped[$bucket][$st])) $grouped[$bucket][$st]++;
				$grouped[$bucket]['paid'] += (float)$r['total_paid'];
			}
			$html .= '<table class="table table-bordered table-striped report-table">';
			$html .= '<thead><tr><th>Period (' . rp_e($groupLabel) . ')</th><th class="text-right">Total Added</th><th class="text-right">Inquiries</th><th class="text-right">Quoted</th><th class="text-right">Active Clients</th><th class="text-right">Total Paid</th></tr></thead><tbody>';
			foreach ($grouped as $periodKey => $g) {
				$html .= '<tr><td>' . rp_e($periodKey) . '</td><td class="text-right"><strong>' . $g['clients'] . '</strong></td><td class="text-right">' . $g['inquiry'] . '</td><td class="text-right">' . $g['quoted'] . '</td><td class="text-right">' . $g['client'] . '</td><td class="text-right text-success">' . rp_money($g['paid']) . '</td></tr>';
			}
			if (empty($grouped)) {
				$html .= '<tr><td colspan="6" class="text-center text-muted">No clients registered in this period.</td></tr>';
			}
			$html .= '</tbody><tfoot><tr class="active"><th class="text-right">Total</th><th class="text-right">' . count($rows) . '</th><th colspan="3"></th><th class="text-right">' . rp_money($sumPaid) . '</th></tr></tfoot></table>';
		} else {
			$html .= '<table class="table table-bordered table-striped report-table">';
			$html .= '<thead><tr><th>Name</th><th>Contact</th><th>Address</th><th>Status</th><th>Created</th><th class="text-right">Orders</th><th class="text-right">Total Paid</th><th class="text-right">Balance Due</th></tr></thead><tbody>';
			foreach ($rows as $r) {
				$stLabel = $statusLabels[$r['status']] ?? ucfirst((string)$r['status']);
				$html .= '<tr>';
				$html .= '<td>' . rp_e($r['name']) . '</td>';
				$html .= '<td>' . rp_e($r['contact'] ?? '-') . '</td>';
				$html .= '<td>' . rp_e($r['address'] ?? '-') . '</td>';
				$html .= '<td>' . rp_e($stLabel) . '</td>';
				$html .= '<td>' . rp_e(substr((string)$r['created_at'], 0, 10)) . '</td>';
				$html .= '<td class="text-right">' . (int)$r['order_count'] . '</td>';
				$html .= '<td class="text-right text-success">' . rp_money($r['total_paid']) . '</td>';
				$html .= '<td class="text-right text-danger">' . rp_money($r['total_due']) . '</td>';
				$html .= '</tr>';
			}
			if (empty($rows)) {
				$html .= '<tr><td colspan="8" class="text-center text-muted">No clients found in this date range.</td></tr>';
			}
			$html .= '</tbody><tfoot><tr class="active"><th colspan="5" class="text-right">Totals</th><th class="text-right">' . $sumOrders . '</th><th class="text-right">' . rp_money($sumPaid) . '</th><th class="text-right">' . rp_money($sumDue) . '</th></tr></tfoot></table>';
		}

	} elseif ($reportType === 'pending_install') {
		$reportTitle = 'Pending for Installation Report';
		$rows = [];
		$sumGrand = 0.0; $sumPaid = 0.0; $sumDue = 0.0;

		if (rp_table_exists($connect, 'orders')) {
			$stmt = $connect->prepare("SELECT order_id, order_date, install_date, client_name, client_contact, client_address, grand_total, paid, due, payment_status
				FROM orders
				WHERE order_status = 1
				  AND (install_date IS NULL OR install_date = '0000-00-00' OR install_date >= CURDATE())
				  AND DATE(COALESCE(install_date, order_date)) BETWEEN ? AND ?
				ORDER BY COALESCE(install_date, order_date) ASC, order_id DESC");
			$stmt->bind_param('ss', $startDate, $endDate);
			$stmt->execute();
			$res = $stmt->get_result();

			while ($r = $res->fetch_assoc()) {
				$rows[] = $r;
				$sumGrand += (float)$r['grand_total'];
				$sumPaid  += (float)$r['paid'];
				$sumDue   += (float)$r['due'];
			}
			$stmt->close();
		}

		$html .= '<div class="report-header-block">';
		$html .= '<h3>' . rp_e($reportTitle) . '</h3>';
		$html .= '<p><strong>Date Range:</strong> ' . rp_e($periodLabel) . ' &nbsp;|&nbsp; <strong>Pending Orders:</strong> ' . count($rows) . '</p>';
		$html .= '</div>';

		$html .= '<table class="table table-bordered table-striped report-table">';
		$html .= '<thead><tr><th>Order #</th><th>Order Date</th><th>Install Date</th><th>Client Name</th><th>Address</th><th class="text-right">Grand Total</th><th class="text-right">Paid</th><th class="text-right">Due</th></tr></thead><tbody>';
		foreach ($rows as $r) {
			$html .= '<tr>';
			$html .= '<td>#' . (int)$r['order_id'] . '</td>';
			$html .= '<td>' . rp_e($r['order_date']) . '</td>';
			$html .= '<td>' . rp_e($r['install_date'] ?: '-') . '</td>';
			$html .= '<td>' . rp_e($r['client_name']) . '</td>';
			$html .= '<td>' . rp_e($r['client_address'] ?: '-') . '</td>';
			$html .= '<td class="text-right">' . rp_money($r['grand_total']) . '</td>';
			$html .= '<td class="text-right text-success">' . rp_money($r['paid']) . '</td>';
			$html .= '<td class="text-right text-danger">' . rp_money($r['due']) . '</td>';
			$html .= '</tr>';
		}
		if (empty($rows)) {
			$html .= '<tr><td colspan="8" class="text-center text-muted">No pending installations in this date range.</td></tr>';
		}
		$html .= '</tbody><tfoot><tr class="active"><th colspan="5" class="text-right">Totals</th><th class="text-right">' . rp_money($sumGrand) . '</th><th class="text-right">' . rp_money($sumPaid) . '</th><th class="text-right">' . rp_money($sumDue) . '</th></tr></tfoot></table>';
	} else {
		throw new Exception('Unsupported report type: ' . $reportType);
	}

	if (isset($connect) && $connect instanceof mysqli) {
		$connect->close();
	}

	echo json_encode([
		'success' => true,
		'status'  => 'success',
		'title'   => $reportTitle,
		'period'  => $periodLabel,
		'kpis'    => $kpis,
		'html'    => $html
	]);
} catch (Throwable $e) {
	http_response_code(500);
	echo json_encode([
		'success' => false,
		'status'  => 'error',
		'message' => $e->getMessage()
	]);
}