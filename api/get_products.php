<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once 'db.php';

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
    die(json_encode(["error" => "SQL Hiba: " . $conn->error]));
}

echo json_encode([
    "status" => "success",
    "count" => count($termekek),
    "data" => $termekek
]);

$conn->close();
?>