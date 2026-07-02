<?php
// api/get_variations.php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once 'db.php';

// Összekapcsoljuk a termekek és a termek_variaciok táblát, 
// hogy a telefon egyben lássa a nevet, árat és a vonalkódot!
$sql = "SELECT 
            v.id AS variacio_id,
            v.termek_id,
            t.nev,
            t.ar,
            v.szin,
            v.meret,
            v.keszlet,
            v.barcode
        FROM termek_variaciok v
        JOIN termekek t ON v.termek_id = t.id
        WHERE v.barcode IS NOT NULL AND v.barcode != ''
        ORDER BY t.nev ASC";

$result = $conn->query($sql);
$variaciok = [];

if ($result) {
    if ($result->num_rows > 0) {
        while($row = $result->fetch_assoc()) {
            $variaciok[] = $row;
        }
    }
} else {
    die(json_encode(["error" => "SQL Hiba: " . $conn->error]));
}

// JSON válasz a mobilappnak
echo json_encode([
    "status" => "success",
    "count" => count($variaciok),
    "data" => $variaciok
]);

$conn->close();
?>