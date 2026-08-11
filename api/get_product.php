<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

$host = 'localhost';
$db   = 'webportal'; // A te adatbázisod neve
$user = 'root';
$pass = '123456'; 

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
} catch (PDOException $e) {
    die(json_encode(['success' => false, 'message' => 'Hiba: ' . $e->getMessage()]));
}

$barcode = $_GET['barcode'] ?? '';

// JAVÍTVA: Bekerült a t.ar a SELECT lekérdezésbe!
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