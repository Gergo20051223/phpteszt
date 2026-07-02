<?php
header('Content-Type: application/json');

// Két adatot várunk a telefontól: a vonalkódot és a változás mértékét (+1 vagy -1)
$vonalkod = isset($_GET['barcode']) ? $_GET['barcode'] : '';
$valtozas = isset($_GET['valtozas']) ? (int)$_GET['valtozas'] : 0; 

if (empty($vonalkod) || $valtozas === 0) {
    echo json_encode(['success' => false, 'message' => 'Hiányzó adatok.']);
    exit;
}

$host = 'localhost';
$db   = 'webportal';
$user = 'root';
$pass = '123456';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Készlet frissítése a termek_variaciok táblában
    $stmt = $pdo->prepare("UPDATE termek_variaciok SET keszlet = keszlet + :valtozas WHERE barcode = :vonalkod");
    $stmt->execute(['valtozas' => $valtozas, 'vonalkod' => $vonalkod]);

    // Ellenőrizzük, hogy sikeres volt-e a módosítás
    if ($stmt->rowCount() > 0) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Nem található ilyen variáció.']);
    }
} catch (\PDOException $e) {
     echo json_encode(['success' => false, 'message' => 'Adatbázis hiba: ' . $e->getMessage()]);
}
?>
