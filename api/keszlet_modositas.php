<?php
header('Content-Type: application/json');

$vonalkod = isset($_GET['barcode']) ? $_GET['barcode'] : '';
$valtozas = isset($_GET['valtozas']) ? (int)$_GET['valtozas'] : 0; 

if (empty($vonalkod) || $valtozas === 0) {
    echo json_encode(['success' => false, 'message' => 'Hiányzó adatok.']);
    exit;
}

require_once __DIR__ . '/../db_titkos.php';

try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $stmt = $pdo->prepare("UPDATE termek_variaciok SET keszlet = keszlet + :valtozas WHERE barcode = :vonalkod");
    $stmt->execute(['valtozas' => $valtozas, 'vonalkod' => $vonalkod]);

    if ($stmt->rowCount() > 0) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Nem található ilyen variáció.']);
    }
} catch (\PDOException $e) {
     echo json_encode(['success' => false, 'message' => 'Adatbázis hiba: ' . $e->getMessage()]);
}
?>