<?php
// Beolvassuk az api/db.php-t a kapcsolathoz
require_once 'api/db.php';

if ($db) {
    echo "Sikeres kapcsolat!";
    $res = mysqli_query($db, "SELECT count(*) FROM termekek");
    $row = mysqli_fetch_array($res);
    echo " - Találtam " . $row[0] . " terméket az adatbázisban.";
} else {
    echo "Hiba: Nem tudok csatlakozni.";
}
?>