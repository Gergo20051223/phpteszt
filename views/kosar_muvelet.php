<?php
// Hibakeresés bekapcsolása
ini_set('display_errors', 1);
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Ha nincs még kosár a memóriában, létrehozzuk
if (!isset($_SESSION['kosar'])) {
    $_SESSION['kosar'] = array();
}

$akcio = isset($_GET['akcio']) ? $_GET['akcio'] : '';
$kulcs = isset($_GET['kulcs']) ? $_GET['kulcs'] : null;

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
    foreach ($_SESSION['kosar'] as $k => $tetel) {
        if ($tetel['id'] == $uj_tetel['id'] && $tetel['szin'] == $uj_tetel['szin'] && $tetel['meret'] == $uj_tetel['meret']) {
            $_SESSION['kosar'][$k]['db'] += 1;
            $benne_van = true;
            break;
        }
    }

    if (!$benne_van) {
        $_SESSION['kosar'][] = $uj_tetel;
    }

    echo "<script>window.location.href='index.php?oldal=kosar';</script>";
    exit();
}

// --- TÖRLÉS A KOSÁRBÓL ---
if ($akcio == 'torles' && $kulcs !== null) {
    unset($_SESSION['kosar'][$kulcs]);
    echo "<script>window.location.href='index.php?oldal=kosar';</script>";
    exit();
}

// --- MENNYISÉG MÓDOSÍTÁSA (ÚJ!) ---
if ($akcio == 'modositas' && $kulcs !== null && isset($_GET['irany'])) {
    $irany = $_GET['irany'];
    if ($irany == 'plusz') {
        $_SESSION['kosar'][$kulcs]['db'] += 1;
    } else if ($irany == 'minusz' && $_SESSION['kosar'][$kulcs]['db'] > 1) {
        $_SESSION['kosar'][$kulcs]['db'] -= 1;
    }
    echo "<script>window.location.href='index.php?oldal=kosar';</script>";
    exit();
}

// Ha nincs egyező akció, visszadobjuk a kosárba
echo "<script>window.location.href='index.php?oldal=kosar';</script>";
exit();
?>