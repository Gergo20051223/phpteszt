<?php
// 1. Hibaüzenetek kényszerített bekapcsolása
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// 2. Adatbázis fájl behívása
require_once 'db.php';

// 3. Lekérdezés
$sql = "SELECT id, nev, ar, kategoria, kep, meretek, szin FROM termekek ORDER BY id DESC";
$result = $conn->query($sql);

$termekek = [];

if ($result) {
    if ($result->num_rows > 0) {
        while($row = $result->fetch_assoc()) {
            $kepek = explode(',', $row['kep']);
            $row['fokep'] = trim($kepek[0]);
            unset($row['kep']); 
            
            $termekek[] = $row;
        }
    }
} else {
    // Ha baj van a lekérdezéssel, ezt kiírja:
    die(json_encode(["error" => "SQL Hiba: " . $conn->error]));
}

// 4. Eredmény kiírása
echo json_encode([
    "status" => "success",
    "count" => count($termekek),
    "data" => $termekek
]);

$conn->close();
?>