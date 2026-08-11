<?php
// db.php
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");

// Beolvassuk a titkos adatokat egy könyvtárral feljebbről
require_once __DIR__ . '/../db_titkos.php';

// BEOLVASSUK A JELSZAVAS VÉDELMET IS!
require_once __DIR__ . '/../vedelem.php';

// Itt változtattam $conn-ról $db-ra
$db = new mysqli($db_host, $db_user, $db_pass, $db_name);

if ($db->connect_error) {
    die(json_encode(["error" => "Adatbázis csatlakozási hiba: " . $db->connect_error]));
}

$db->set_charset("utf8mb4");
?>
