<?php
// db.php
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");

$db_host = 'localhost';
$db_user = 'root';
$db_pass = '123456';
$db_name = 'webportal';

// Itt változtattam $conn-ról $db-ra
$db = new mysqli($db_host, $db_user, $db_pass, $db_name);

if ($db->connect_error) {
    die(json_encode(["error" => "Adatbázis csatlakozási hiba: " . $db->connect_error]));
}

$db->set_charset("utf8mb4");
?>