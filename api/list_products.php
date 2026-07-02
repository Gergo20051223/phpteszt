<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');

$db = mysqli_connect('localhost', 'root', '123456', 'webportal');
if (!$db) {
    echo json_encode(['success' => false, 'message' => 'Adatbázis hiba']);
    exit;
}
mysqli_set_charset($db, "utf8");

$sql = "SELECT * FROM termekek ORDER BY id DESC";
$eredmeny = mysqli_query($db, $sql);

$termekek = [];
while ($sor = mysqli_fetch_assoc($eredmeny)) {
    $termekek[] = $sor;
}

echo json_encode(['success' => true, 'data' => $termekek]);
?>
