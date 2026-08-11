<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');

// Beolvassuk a központi adatbázis kapcsolatot (ez már kezeli a titkos adatokat is)
require_once __DIR__ . '/db.php';

$sql = "SELECT * FROM termekek ORDER BY id DESC";
$eredmeny = mysqli_query($db, $sql);

$termekek = [];
while ($sor = mysqli_fetch_assoc($eredmeny)) {
    $termekek[] = $sor;
}

echo json_encode(['success' => true, 'data' => $termekek]);
?>