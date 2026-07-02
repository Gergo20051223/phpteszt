<?php
require_once 'config/config.php';

date_default_timezone_set('Europe/Budapest');

$db = $mysql;
mysqli_set_charset($db, 'utf8mb4');

// ... innen folytatódik a megszokott kódod ...

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['penztar_kosar'])) {
    $_SESSION['penztar_kosar'] = [];
}

$akcio = $_POST['akcio'] ?? '';

// =========================================================
// 1. TERMÉK HOZZÁADÁSA (OKOS ÁRSZÁMOLÁSSAL)
// =========================================================
if ($akcio === 'hozzaad') {
    $barcode = trim($_POST['barcode'] ?? '');
    
    // --- MAGYAR BILLENTYŰZET JAVÍTÁS (VONALKÓD OLVASÓHOZ) ---
    $barcode = str_ireplace(['ö', 'Ö'], '0', $barcode);

    if ($barcode !== '') {
        $barcode = mysqli_real_escape_string($db, $barcode);

        // BEKERÜLT A t.id AS termek_id A LEKÉRDEZÉSBE!
        $sql = "SELECT tv.id AS var_id, t.id AS termek_id, t.nev AS termek_nev, tv.szin, tv.meret, t.ar, tv.barcode, tv.keszlet
                FROM termek_variaciok tv
                JOIN termekek t ON tv.termek_id = t.id
                WHERE tv.barcode = '$barcode' LIMIT 1";
                
        $q = mysqli_query($db, $sql);

        if ($q && mysqli_num_rows($q) > 0) {
            $termek = mysqli_fetch_assoc($q);
            $var_id = $termek['var_id'];
            $termek_id = $termek['termek_id'];
            
            // --- AKCIÓS ÁR SZÁMOLÁSA RÖPTÉBEN ---
            $eredeti_ar = $termek['ar'];
            $vegleges_ar = $eredeti_ar;
            $akcio_neve = "";

            $most = date('Y-m-d H:i:s');
            $prom_q = "SELECT p.discount_percent, p.name 
                       FROM promotion_products pp
                       JOIN promotions p ON pp.promotion_id = p.id
                       WHERE pp.termek_id = $termek_id
                         AND (pp.variacio_id IS NULL OR pp.variacio_id = $var_id)
                         AND p.is_active = 1
                         AND p.start_date <= '$most'
                         AND p.end_date >= '$most'
                       ORDER BY p.discount_percent DESC LIMIT 1"; 

            $prom_res = @mysqli_query($db, $prom_q);
            if ($prom_res && $prom = mysqli_fetch_assoc($prom_res)) {
                $kedvezmeny = $prom['discount_percent'];
                $vegleges_ar = round($eredeti_ar * (1 - ($kedvezmeny / 100)));
                $akcio_neve = $prom['name'] . " (-" . $kedvezmeny . "%)";
            }
            // ------------------------------------

            if (isset($_SESSION['penztar_kosar'][$var_id])) {
                $_SESSION['penztar_kosar'][$var_id]['darab']++;
            } else {
                $_SESSION['penztar_kosar'][$var_id] = [
                    'id' => $var_id,
                    'nev' => $termek['termek_nev'] . ' - ' . $termek['szin'] . ' (' . $termek['meret'] . ')',
                    'eredeti_ar' => $eredeti_ar, // Eltároljuk a régi árat is
                    'ar' => $vegleges_ar,        // Ez már az akciós ár (ha van)
                    'akcio_neve' => $akcio_neve, // Ha üres, nincs akció
                    'barcode' => $termek['barcode'],
                    'darab' => 1
                ];
            }
        }
    }
}
// =========================================================
// 2. TÖRLÉS A KOSÁRBÓL
// =========================================================
elseif ($akcio === 'torol') {
    $id = (int)($_POST['id'] ?? 0);
    unset($_SESSION['penztar_kosar'][$id]);
}
// =========================================================
// 3. FIZETÉS ÉS KÉSZLET LEVONÁS (ÉRINTETLEN!)
// =========================================================
elseif ($akcio === 'fizetes') {
    $erintett_termekek = [];
    
    // Feketedoboz indítása
    $log = "--- ÚJ FIZETÉS INDÍTVA: " . date('Y-m-d H:i:s') . " ---\n";

    foreach ($_SESSION['penztar_kosar'] as $var_id => $tetel) {
        $levonando_db = (int)$tetel['darab'];
        $var_id = (int)$var_id;
        $log .= "Próbálom levonni: $levonando_db db, Variáció ID: $var_id \n";
        
        $q_tid = mysqli_query($db, "SELECT termek_id FROM termek_variaciok WHERE id = $var_id");
        if ($q_tid && $row_tid = mysqli_fetch_assoc($q_tid)) {
            $erintett_termekek[] = $row_tid['termek_id'];
            $log .= "Megtalált főtermék ID: " . $row_tid['termek_id'] . "\n";
        } else {
            $log .= "HIBA! Nem találom a főterméket! SQL hiba: " . mysqli_error($db) . "\n";
        }

        // 1. Levonás a kassza rendszerből (ÚJ tábla)
        $update_var = mysqli_query($db, "UPDATE termek_variaciok SET keszlet = keszlet - $levonando_db WHERE id = $var_id");
        if ($update_var) {
            $log .= "Kassza táblából ($var_id) sikeresen levonva.\n";
        } else {
            $log .= "HIBA A KASSZA TÁBLA FRISSÍTÉSKOR: " . mysqli_error($db) . "\n";
        }
    }
    
    // 2. SZINKRONIZÁLÓ HÍD
    $erintett_termekek = array_unique($erintett_termekek);
    foreach ($erintett_termekek as $t_id) {
        $t_id = (int)$t_id;
        $log .= "HÍD INDÍTÁSA a $t_id ID-jű termékhez...\n";
        
        $q_vars = mysqli_query($db, "SELECT meret, SUM(keszlet) as ossz_keszlet FROM termek_variaciok WHERE termek_id = $t_id GROUP BY meret");
        
        $uj_meretek_tomb = [];
        while($v_row = mysqli_fetch_assoc($q_vars)) {
            if ($v_row['ossz_keszlet'] > 0) {
                $uj_meretek_tomb[] = $v_row['meret'] . ':' . $v_row['ossz_keszlet'];
            } else {
                $uj_meretek_tomb[] = $v_row['meret'] . ':0'; 
            }
        }
        
        $uj_meretek_string = implode(', ', $uj_meretek_tomb); 
        $log .= "Kiszámolt új szöveges érték: '$uj_meretek_string'\n";
        
        $update_webshop = mysqli_query($db, "UPDATE termekek SET meretek = '$uj_meretek_string' WHERE id = $t_id");
        if ($update_webshop) {
            $log .= "Webshop tábla (termekek) SIKERESEN frissítve!\n";
        } else {
            $log .= "HIBA A WEBSHOP TÁBLA FRISSÍTÉSEKOR: " . mysqli_error($db) . "\n";
        }
    }

    // Feketedoboz mentése fájlba
    file_put_contents('kassza_hiba_log.txt', $log, FILE_APPEND);

    $_SESSION['penztar_kosar'] = [];
}

// =========================================================
// 4. HTML TÁBLÁZAT ÉS VÉGÖSSZEG GENERÁLÁSA
// =========================================================
$vegosszeg = 0;
$html = '';

foreach ($_SESSION['penztar_kosar'] as $id => $t) {
    $osszeg = $t['ar'] * $t['darab'];
    $vegosszeg += $osszeg;
    $nev = htmlspecialchars($t['nev']);

    // ÚJ: Szép ármegjelenítés (Ha akciós, áthúzza a régit és kiírja az akció nevét)
    $ar_megjelenites = number_format($t['ar'], 0, ',', ' ') . " Ft";
    if (isset($t['akcio_neve']) && $t['akcio_neve'] != "") {
        $ar_megjelenites = "
            <del class='text-muted small'>".number_format($t['eredeti_ar'], 0, ',', ' ')." Ft</del><br>
            <span class='text-danger fw-bold'>{$ar_megjelenites}</span><br>
            <span class='badge bg-warning text-dark shadow-sm mt-1' style='font-size:0.75rem;'>{$t['akcio_neve']}</span>";
    }

    $html .= '
        <tr>
            <td class="fw-bold">' . $nev . '</td>
            <td>' . $ar_megjelenites . '</td>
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