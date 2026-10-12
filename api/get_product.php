<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/../db_titkos.php';

try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8mb4", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die(json_encode(['success' => false, 'message' => 'Hiba: ' . $e->getMessage()]));
}

$barcode = $_GET['barcode'] ?? '';

$stmt = $pdo->prepare("
    SELECT t.nev, t.ar, v.szin, v.meret, v.keszlet, v.barcode 
    FROM termek_variaciok v
    JOIN termekek t ON v.termek_id = t.id
    WHERE v.barcode = :barcode
");
$stmt->execute(['barcode' => $barcode]);
$data = $stmt->fetch(PDO::FETCH_ASSOC);

if ($data) {
    echo json_encode(['success' => true, 'data' => $data]);
} else {
    echo json_encode(['success' => false, 'message' => 'Termék nem található']);
}
?>