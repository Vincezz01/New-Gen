<?php 	

$localhost = "localhost";
$username = "root";
$password = "";
$dbname = "store";

// db connection
$connect = new mysqli($localhost, $username, $password, $dbname);
// check connection (edit the four values above for your hosting)
if($connect->connect_error) {
  die("Connection Failed : " . $connect->connect_error);
} else {
  $connect->set_charset("utf8mb4");
}

?>