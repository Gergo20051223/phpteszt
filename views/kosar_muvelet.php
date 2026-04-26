<?php
// Hibakeresés bekapcsolása
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Ha nincs még kosár a memóriában, létrehozzuk
if (!isset($_SESSION['kosar'])) {
    $_SESSION['kosar'] = array();
}

$akcio = isset($_GET['akcio']) ? $_GET['akcio'] : '';

// --- KOSÁRBA RAKÁS ---
if ($akcio == 'hozzaadas' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $uj_tetel = array(
        'id'    => $_POST['termek_id'],
        'szin'  => $_POST['valasztott_szin'],
        'meret' => $_POST['valasztott_meret'],
        'db'    => 1
    );

    // Ellenőrizzük, hogy benne van-e már ugyanez (azonos ID, szín, méret)
    $benne_van = false;
    foreach ($_SESSION['kosar'] as $kulcs => $tetel) {
        if ($tetel['id'] == $uj_tetel['id'] && $tetel['szin'] == $uj_tetel['szin'] && $tetel['meret'] == $uj_tetel['meret']) {
            $_SESSION['kosar'][$kulcs]['db'] += 1;
            $benne_van = true;
            break;
        }
    }

    if (!$benne_van) {
        $_SESSION['kosar'][] = $uj_tetel;
    }

    // JAVÍTÁS: JavaScript átirányítás a PHP header() helyett!
    echo "<script>window.location.href='index.php?oldal=kosar';</script>";
    exit();
}

// --- TÖRLÉS A KOSÁRBÓL ---
if ($akcio == 'torles' && isset($_GET['kulcs'])) {
    unset($_SESSION['kosar'][$_GET['kulcs']]);
    
    // JAVÍTÁS: JavaScript átirányítás itt is!
    echo "<script>window.location.href='index.php?oldal=kosar';</script>";
    exit();
}
?>