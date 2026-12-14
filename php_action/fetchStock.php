<?php

require_once 'core.php';

header('Content-Type: application/json');

$sql = "SELECT 
            p.product_id,
            p.product_name,
            p.product_image,
            p.rate,
            p.quantity,
            b.brand_name
        FROM product p
        INNER JOIN brands b ON p.brand_id = b.brand_id
        WHERE p.status = 1
        ORDER BY p.product_name ASC";

$result = $connect->query($sql);
$output = array('data' => array());

if ($result && $result->num_rows > 0) {
	while ($row = $result->fetch_assoc()) {
		$productId   = (int)$row['product_id'];
		$productName = htmlspecialchars($row['product_name'], ENT_QUOTES, 'UTF-8');
		$jsName      = htmlspecialchars(json_encode($row['product_name']), ENT_QUOTES, 'UTF-8');
		$price       = number_format((float)$row['rate'], 2);
		$quantity    = (int)$row['quantity'];
		$brandName   = htmlspecialchars($row['brand_name'], ENT_QUOTES, 'UTF-8');

		$imgPath = $row['product_image'];
		if (strpos($imgPath, '../') === 0) {
			$imgPath = substr($imgPath, 3);
		}
		if (empty($imgPath)) {
			$imgPath = 'assests/images/stock/logo.png';
		}

		$photoHtml = "<img class='img-round' src='" . htmlspecialchars($imgPath, ENT_QUOTES, 'UTF-8') . "' alt='" . $productName . "' style='height:35px; width:50px; object-fit:cover;' />";
		$qtyHtml   = "<span class='label label-info' style='font-size:12px;'>" . $quantity . "</span>";

		$optionsHtml = "
		<div class='btn-group' role='group'>
			<button type='button' class='btn btn-success btn-xs' data-toggle='modal' data-target='#stockMovementModal' onclick='openStockModal(" . $productId . ", \"IN\", " . $jsName . ", " . $quantity . ")'>
				<i class='glyphicon glyphicon-plus'></i> Stock In
			</button>
			<button type='button' class='btn btn-warning btn-xs' data-toggle='modal' data-target='#stockMovementModal' onclick='openStockModal(" . $productId . ", \"OUT\", " . $jsName . ", " . $quantity . ")'>
				<i class='glyphicon glyphicon-minus'></i> Stock Out
			</button>
		</div>";

		$output['data'][] = array(
			$photoHtml,
			$productName,
			$price,
			$qtyHtml,
			$brandName,
			$optionsHtml
		);
	}
}

$connect->close();
echo json_encode($output);