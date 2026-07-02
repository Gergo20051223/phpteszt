<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

$db = mysqli_connect('localhost', 'root', '123456', 'webportal');
if (!$db) {
    echo json_encode(['success' => false, 'message' => 'Adatbázis hiba']);
    exit;
}
mysqli_set_charset($db, "utf8");

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id > 0) {
    mysqli_query($db, "DELETE FROM termek_variaciok WHERE termek_id = $id");
    mysqli_query($db, "DELETE FROM termekek WHERE id = $id");
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => 'Hibás ID']);
}
?>
