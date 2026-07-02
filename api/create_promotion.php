<?php
// api/create_promotion.php
header('Content-Type: application/json; charset=utf-8');

// Mivel a db.php az api mappában van, nem kell ../
// Az __DIR__ biztosítja, hogy az api mappában keresse
require_once __DIR__ . '/db.php'; 

// Adatok fogadása
$input = file_get_contents("php://input");
$adatok = json_decode($input, true);

if (!$adatok) {
    echo json_encode(['success' => false, 'message' => 'Nem érkeztek érvényes JSON adatok.']);
    exit;
}

try {
    // 1. Alapadatok kinyerése és tisztítása
    $nev = mysqli_real_escape_string($db, $adatok['name']);
    $szazalek = (int)$adatok['discount_percent'];
    $kezdete = mysqli_real_escape_string($db, $adatok['start_date']);
    $vege = mysqli_real_escape_string($db, $adatok['end_date']);
    $aktiv = (isset($adatok['is_active']) && $adatok['is_active']) ? 1 : 0;
    $kiemelt = (isset($adatok['is_featured']) && $adatok['is_featured']) ? 1 : 0;
    $badge = isset($adatok['badge_text']) ? mysqli_real_escape_string($db, $adatok['badge_text']) : '';

    // Tranzakció indítása
    mysqli_begin_transaction($db);

    // 2. Fő akció rekord létrehozása
    $sql_promo = "INSERT INTO promotions (name, discount_percent, start_date, end_date, is_active, is_featured, badge_text)
                  VALUES ('$nev', $szazalek, '$kezdete', '$vege', $aktiv, $kiemelt, '$badge')";
                  
    if (!mysqli_query($db, $sql_promo)) {
        throw new Exception("SQL hiba az akció létrehozásakor: " . mysqli_error($db));
    }
    
    $promo_id = mysqli_insert_id($db);

    // 3. Termékek mentése
    if (!empty($adatok['products']) && is_array($adatok['products'])) {
        foreach ($adatok['products'] as $termek) {
            $t_id = (int)$termek['termek_id'];
            $sql_termek = "INSERT INTO promotion_products (promotion_id, termek_id) VALUES ($promo_id, $t_id)";
            if (!mysqli_query($db, $sql_termek)) {
                throw new Exception("Hiba a termékek mentésekor: " . mysqli_error($db));
            }
        }
    }

    mysqli_commit($db);
    echo json_encode(['success' => true, 'message' => 'Sikeresen mentve!']);

} catch (Exception $e) {
    if (isset($db)) mysqli_rollback($db);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>