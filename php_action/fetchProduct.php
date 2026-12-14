<?php 	

require_once 'core.php';

function renderProductImage($imageUrl, $quantity, $altText = 'Product') {
	$imgTag = "<img class='img-round' src='" . $imageUrl . "' alt='" . htmlspecialchars($altText, ENT_QUOTES, 'UTF-8') . "' style='height:30px; width:50px; display:block;' />";
	$dot = '';

	if ((int)$quantity <= 3) {
		$dot = '<span title="Out of Stock" style="position:absolute; top:-5px; right:-5px; width:20px; height:20px; background-color:#d9534f; border:2px solid #ffffff; border-radius:50%; display:inline-block; box-shadow:0 1px 2px rgba(0,0,0,0.25);"></span>';
	}

	return '<div style="position:relative; display:inline-block; width:50px; height:30px;">' . $imgTag . $dot . '</div>';
}

$sql = "SELECT product.product_id, product.product_name, product.product_image, product.brand_id,
 		product.categories_id, product.quantity, product.rate, product.active, product.status, 
 		brands.brand_name, categories.categories_name FROM product 
		INNER JOIN brands ON product.brand_id = brands.brand_id 
		INNER JOIN categories ON product.categories_id = categories.categories_id  
		WHERE product.status = 1";

$result = $connect->query($sql);

$output = array('data' => array());

if($result->num_rows > 0) { 

 $active = ""; 

 while($row = $result->fetch_array()) {
 	$productId = $row[0];
 	$quantity  = (int)$row[5]; // product.quantity

 	// active 
 	if($row[7] == 1) {
 		$active = "<label class='label label-success'>Available</label>";
 	} else {
 		$active = "<label class='label label-danger'>Not Available</label>";
 	}

 	// Keep quantity clean
 	$qtyDisplay = '<span>' . $quantity . '</span>';

 	$button = '<!-- Single button -->
	<div class="btn-group">
	  <button type="button" class="btn btn-default dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
	    Action <span class="caret"></span>
	  </button>
	  <ul class="dropdown-menu">
	    <li><a type="button" data-toggle="modal" id="editProductModalBtn" data-target="#editProductModal" onclick="editProduct('.$productId.')"> <i class="glyphicon glyphicon-edit"></i> Edit</a></li>
	    <li><a type="button" data-toggle="modal" data-target="#removeProductModal" id="removeProductModalBtn" onclick="removeProduct('.$productId.')"> <i class="glyphicon glyphicon-trash"></i> Remove</a></li>       
	  </ul>
	</div>';

	$brand = $row[9];
	$category = $row[10];

	$imageUrl = substr($row[2], 3);
	$productImage = renderProductImage($imageUrl, $quantity, $row[1]);

 	$output['data'][] = array( 		
 		// image
 		$productImage,
 		// product name
 		$row[1], 
 		// rate
 		$row[6],
 		// quantity 
 		$qtyDisplay, 		 	
 		// brand
 		$brand,
 		// category 		
 		$category,
 		// active
 		$active,
 		// button
 		$button 		
 		); 	
 } // /while 

}// if num_rows

$connect->close();

echo json_encode($output);