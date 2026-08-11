<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

// Beolvassuk a központi db.php-t, ami már kezeli a titkos adatokat és a védelmet is
require_once __DIR__ . '/db.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id > 0) {
    mysqli_query($db, "DELETE FROM termek_variaciok WHERE termek_id = $id");
    mysqli_query($db, "DELETE FROM termekek WHERE id = $id");
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => 'Hibás ID']);
}
?>