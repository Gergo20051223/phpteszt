<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

$db = mysqli_connect('localhost', 'root', '123456', 'webportal');
if (!$db) {
    echo json_encode(['success' => false, 'message' => 'Adatbázis hiba']);
    exit;
}
mysqli_set_charset($db, "utf8");

$adatok = json_decode(file_get_contents('php://input'), true);

if (!$adatok) {
    echo json_encode(['success' => false, 'message' => 'Nincs adat']);
    exit;
}

$nev = mysqli_real_escape_string($db, trim($adatok['nev']));
$ar = (int)$adatok['ar'];
$variaciok = $adatok['variaciok'];

$feltoltott_kepek = [];
if (!empty($adatok['kepek']) && is_array($adatok['kepek'])) {
    foreach ($adatok['kepek'] as $k) {
        if (!empty($k['adat']) && !empty($k['nev'])) {
            $kiterjesztes = pathinfo($k['nev'], PATHINFO_EXTENSION) ?: 'jpg';
            $uj_nev = time() . "_" . mt_rand(100,999) . "." . $kiterjesztes;
            $mentes_helye = '/var/www/portal/img/' . $uj_nev;
            if (@file_put_contents($mentes_helye, base64_decode($k['adat']))) {
                $feltoltott_kepek[] = $uj_nev;
            }
        }
    }
}
$kep_string = mysqli_real_escape_string($db, implode(",", $feltoltott_kepek));

$szinek_tomb = [];
$meretek_tomb = [];

foreach ($variaciok as $v) {
    $sz = trim($v['szin']);
    $m = trim($v['meret']);
    $db_szam = (int)$v['keszlet'];

    if ($sz != '-' && $sz != '' && !in_array($sz, $szinek_tomb)) {
        $szinek_tomb[] = $sz;
    }

    if ($m != '-' && $m != '') {
        if (!isset($meretek_tomb[$m])) {
            $meretek_tomb[$m] = 0;
        }
        $meretek_tomb[$m] += $db_szam;
    }
}

$szin_mentes_str = mysqli_real_escape_string($db, implode(', ', $szinek_tomb));

$meret_db_mentes = [];
foreach ($meretek_tomb as $m => $db_szam) {
    $meret_db_mentes[] = $m . ':' . $db_szam;
}
$meretek_mentes_str = mysqli_real_escape_string($db, implode(', ', $meret_db_mentes));

$kategoria = "Általános";
$leiras = "";

$sql_fom = "INSERT INTO termekek (nev, ar, kategoria, leiras, meretek, szin, kep) VALUES ('$nev', '$ar', '$kategoria', '$leiras', '$meretek_mentes_str', '$szin_mentes_str', '$kep_string')";

if (mysqli_query($db, $sql_fom)) {
    $uj_termek_id = mysqli_insert_id($db);

    foreach ($variaciok as $v) {
        $sz = mysqli_real_escape_string($db, trim($v['szin']));
        $m = mysqli_real_escape_string($db, trim($v['meret']));
        $keszlet = (int)$v['keszlet'];
        $barcode = mysqli_real_escape_string($db, trim($v['barcode']));

        $sql_var = "INSERT INTO termek_variaciok (termek_id, szin, meret, keszlet, barcode) VALUES ($uj_termek_id, '$sz', '$m', $keszlet, '$barcode')";
        mysqli_query($db, $sql_var);
    }

    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => mysqli_error($db)]);
}
?>
