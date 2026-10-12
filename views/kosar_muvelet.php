<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['kosar'])) {
    $_SESSION['kosar'] = array();
}

$akcio = isset($_GET['akcio']) ? $_GET['akcio'] : '';
$kulcs = isset($_GET['kulcs']) ? $_GET['kulcs'] : null;

if ($akcio == 'hozzaadas' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $uj_tetel = array(
        'id'    => $_POST['termek_id'],
        'szin'  => $_POST['valasztott_szin'],
        'meret' => $_POST['valasztott_meret'],
        'db'    => 1
    );

    $benne_van = false;
    foreach ($_SESSION['kosar'] as $k => $tetel) {
        if ($tetel['id'] == $uj_tetel['id'] && $tetel['szin'] == $uj_tetel['id'] && $tetel['meret'] == $uj_tetel['meret']) {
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

if ($akcio == 'torles' && $kulcs !== null) {
    unset($_SESSION['kosar'][$kulcs]);
    echo "<script>window.location.href='index.php?oldal=kosar';</script>";
    exit();
}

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

echo "<script>window.location.href='index.php?oldal=kosar';</script>";
exit();
?>