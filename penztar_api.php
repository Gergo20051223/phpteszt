<?php
// EZZEL BEKAPCSOLJUK A REJTETT HIBÁK MEGJELENÍTÉSÉT!
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json; charset=utf-8');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$db = mysqli_connect('localhost', 'root', '123456', 'webportal');

if (!$db) {
    echo json_encode(['success' => false, 'hiba' => 'Adatbázis hiba: ' . mysqli_connect_error()]);
    exit;
}
mysqli_set_charset($db, 'utf8mb4');

if (!isset($_SESSION['penztar_kosar'])) {
    $_SESSION['penztar_kosar'] = [];
}

$akcio = $_POST['akcio'] ?? '';

if ($akcio === 'hozzaad') {
    $barcode = trim($_POST['barcode'] ?? '');

    if ($barcode !== '') {
        $barcode = mysqli_real_escape_string($db, $barcode);

        $sql = "SELECT tv.id AS var_id, t.nev AS termek_nev, tv.szin, tv.meret, t.ar, tv.barcode, tv.keszlet
                FROM termek_variaciok tv
                JOIN termekek t ON tv.termek_id = t.id
                WHERE tv.barcode = '$barcode' LIMIT 1";
                
        $q = mysqli_query($db, $sql);

        if ($q && mysqli_num_rows($q) > 0) {
            $termek = mysqli_fetch_assoc($q);
            $var_id = $termek['var_id'];

            if (isset($_SESSION['penztar_kosar'][$var_id])) {
                $_SESSION['penztar_kosar'][$var_id]['darab']++;
            } else {
                $_SESSION['penztar_kosar'][$var_id] = [
                    'id' => $var_id,
                    'nev' => $termek['termek_nev'] . ' - ' . $termek['szin'] . ' (' . $termek['meret'] . ')',
                    'ar' => $termek['ar'],
                    'barcode' => $termek['barcode'],
                    'darab' => 1
                ];
            }
        }
    }
}
elseif ($akcio === 'torol') {
    $id = (int)($_POST['id'] ?? 0);
    unset($_SESSION['penztar_kosar'][$id]);
}
elseif ($akcio === 'fizetes') {
    foreach ($_SESSION['penztar_kosar'] as $var_id => $tetel) {
        $levonando_db = (int)$tetel['darab'];
        mysqli_query($db, "UPDATE termek_variaciok SET keszlet = keszlet - $levonando_db WHERE id = $var_id");
    }
    $_SESSION['penztar_kosar'] = [];
}

$vegosszeg = 0;
$html = '';

foreach ($_SESSION['penztar_kosar'] as $id => $t) {
    $osszeg = $t['ar'] * $t['darab'];
    $vegosszeg += $osszeg;
    $nev = htmlspecialchars($t['nev']);

    $html .= '
        <tr>
            <td class="fw-bold">' . $nev . '</td>
            <td>' . number_format($t['ar'], 0, ',', ' ') . ' Ft</td>
            <td class="text-center"><span class="badge bg-primary fs-6">' . $t['darab'] . ' db</span></td>
            <td class="text-primary fw-bold">' . number_format($osszeg, 0, ',', ' ') . ' Ft</td>
            <td class="text-end">
                <button type="button" onclick="torolTetel(' . $id . ')" class="btn btn-danger btn-sm rounded-circle shadow-sm">X</button>
            </td>
        </tr>
    ';
}

echo json_encode([
    'success' => true,
    'html' => $html,
    'vegosszeg' => number_format($vegosszeg, 0, ',', ' ') . ' Ft'
]);
exit;