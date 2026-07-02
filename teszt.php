<?php
$db = mysqli_connect('localhost', 'root', '123456', 'webportal');
if ($db) {
    echo "Sikeres kapcsolat!";
    $res = mysqli_query($db, "SELECT count(*) FROM termekek");
    $row = mysqli_fetch_array($res);
    echo " - Találtam " . $row[0] . " terméket az adatbázisban.";
} else {
    echo "Hiba: Nem tudok csatlakozni.";
}
?>
