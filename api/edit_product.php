<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');

$db = mysqli_connect('localhost', 'root', '123456', 'webportal');
if (!$db) {
    echo json_encode(['success' => false, 'message' => 'Adatbázis hiba']);
    exit;
}
mysqli_set_charset($db, "utf8");

$adatok = json_decode(file_get_contents('php://input'), true);

if ($adatok && isset($adatok['id'])) {
    $id = (int)$adatok['id'];
    $nev = mysqli_real_escape_string($db, trim($adatok['nev']));
    $ar = (int)$adatok['ar'];

    $sql = "UPDATE termekek SET nev = '$nev', ar = '$ar' WHERE id = $id";
    if (mysqli_query($db, $sql)) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => mysqli_error($db)]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Nincs adat']);
}
?>
