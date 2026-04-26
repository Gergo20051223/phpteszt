<?php
// Biztonsági ellenőrzés
if ($_SERVER['REQUEST_METHOD'] != 'POST' || empty($_SESSION['kosar'])) {
    echo "<script>window.location.href='index.php?oldal=termekek';</script>";
    exit();
}

$db_kapcsolat = null;
foreach (get_defined_vars() as $nev => $ertek) {
    if ($ertek instanceof mysqli) { $db_kapcsolat = $ertek; break; }
}

// Adatok átvétele
$nev = mysqli_real_escape_string($db_kapcsolat, $_POST['nev']);
$email = mysqli_real_escape_string($db_kapcsolat, $_POST['email']);
$telefon = mysqli_real_escape_string($db_kapcsolat, $_POST['telefon']);
$fizetesi_mod = mysqli_real_escape_string($db_kapcsolat, $_POST['fizetesi_mod']); 

// --- CÍM OKOS BEOLVASÁSA ---
$sz_cim_nyers = isset($_POST['szallitasi_cim']) ? $_POST['szallitasi_cim'] : (isset($_POST['cim']) ? $_POST['cim'] : '');
if (empty($sz_cim_nyers)) {
    $irsz = isset($_POST['iranyitoszam']) ? $_POST['iranyitoszam'] : (isset($_POST['irsz']) ? $_POST['irsz'] : '');
    $varos = isset($_POST['varos']) ? $_POST['varos'] : (isset($_POST['telepules']) ? $_POST['telepules'] : '');
    $utca = isset($_POST['utca']) ? $_POST['utca'] : '';
    if (!empty($irsz) || !empty($varos) || !empty($utca)) {
        $sz_cim_nyers = trim("$irsz $varos, $utca");
    }
}
$szallitasi_cim = mysqli_real_escape_string($db_kapcsolat, !empty($sz_cim_nyers) ? $sz_cim_nyers : 'Cím nem érkezett');
$szamlazasi_cim = empty($_POST['szamlazasi_cim']) ? $szallitasi_cim : mysqli_real_escape_string($db_kapcsolat, $_POST['szamlazasi_cim']);


$rendelt_termekek_tomb = array();
$json_kosar_tomb = array();
$vegosszeg = 0;

// KOSÁR FELDOLGOZÁSA
foreach ($_SESSION['kosar'] as $tetel) {
    $id = mysqli_real_escape_string($db_kapcsolat, $tetel['id']);
    
    $termek_query = mysqli_query($db_kapcsolat, "SELECT nev, ar, meretek FROM termekek WHERE id = '$id'");
    if ($termek = mysqli_fetch_assoc($termek_query)) {
        
        $tetel_szoveg = $tetel['db'] . " db [#" . $id . "] " . $termek['nev'] . " (szín: " . $tetel['szin'] . ", méret: " . $tetel['meret'] . ")";
        $rendelt_termekek_tomb[] = $tetel_szoveg;
        $vegosszeg += ($termek['ar'] * $tetel['db']);

        // ÚJ JSON MENTÉS AZ ADMINNAK (Tartalmazza már az ID-t is!)
        $json_kosar_tomb[] = [
            'id' => $id,
            'nev' => $termek['nev'],
            'meret' => $tetel['meret'],
            'szin' => $tetel['szin'],
            'ar' => $termek['ar'],
            'db' => $tetel['db']
        ];

        // KÉSZLET LEVONÁS
        $meretek_tomb = explode(',', $termek['meretek']);
        $uj_meretek_tomb = [];
        foreach ($meretek_tomb as $m) {
            $m = trim($m);
            if ($m == "") continue;
            $parts = strpos($m, ':') !== false ? explode(':', $m) : (strpos($m, ';') !== false ? explode(';', $m) : [$m, 1]);
            $meret_nev = trim($parts[0]);
            $raktaron_darab = (int)trim($parts[1]);

            if ($meret_nev == trim($tetel['meret'])) {
                $raktaron_darab = $raktaron_darab - $tetel['db'];
                if ($raktaron_darab < 0) $raktaron_darab = 0;
            }
            $uj_meretek_tomb[] = $meret_nev . ":" . $raktaron_darab; 
        }

        $uj_meretek_string = mysqli_real_escape_string($db_kapcsolat, implode(", ", $uj_meretek_tomb));
        mysqli_query($db_kapcsolat, "UPDATE termekek SET meretek = '$uj_meretek_string' WHERE id = '$id'");
    }
}

$rendelt_termekek_szoveg = implode(" | ", $rendelt_termekek_tomb);
$rendelt_termekek_json_adatbazisba = mysqli_real_escape_string($db_kapcsolat, json_encode($json_kosar_tomb, JSON_UNESCAPED_UNICODE));

// RENDELÉS MENTÉSE
$sql = "INSERT INTO rendelesek (nev, email, telefon, szallitasi_cim, szamlazasi_cim, fizetesi_mod, rendelt_termekek, vegosszeg) 
        VALUES ('$nev', '$email', '$telefon', '$szallitasi_cim', '$szamlazasi_cim', '$fizetesi_mod', '$rendelt_termekek_json_adatbazisba', '$vegosszeg')";

if (mysqli_query($db_kapcsolat, $sql)) {

    // E-MAIL KÜLDÉSE
    $targy = "Visszaigazolás: Rendelésedet rögzítettük - Babylon Ruházat";
    $uzenet_email = "Kedves $nev!\n\nKöszönjük a rendelésedet a Babylon Ruházat webshopban!\n\n";
    $uzenet_email .= "RENDELÉS ADATAI:\n------------------------------------------\n";
    $uzenet_email .= "Tételek:\n" . str_replace(" | ", "\n", $rendelt_termekek_szoveg) . "\n\n";
    $uzenet_email .= "Végösszeg: " . number_format($vegosszeg, 0, ',', ' ') . " Ft\n";
    $uzenet_email .= "Fizetési mód: $fizetesi_mod\nSzállítási cím: " . stripslashes($szallitasi_cim) . "\n";
    $uzenet_email .= "------------------------------------------\n\nHamarosan jelentkezünk a szállítás részleteivel.\n\nÜdvözlettel:\nBabylon Gyermek és Tini ruházat\nMátészalka, Hősök tere 2.";

    $fejlecek = "From: info@babylonruhazat.hu\r\nReply-To: info@babylonruhazat.hu\r\nContent-Type: text/plain; charset=utf-8\r\n";
    @mail($email, $targy, $uzenet_email, $fejlecek);

    unset($_SESSION['kosar']);
?>
    <div class="container mt-5 text-center mb-5">
        <div class="card border-0 shadow-sm rounded-5 p-5 bg-white d-inline-block" style="max-width: 600px;">
            <i class="bi bi-check-circle-fill text-success" style="font-size: 5rem;"></i>
            <h1 class="fw-bold mt-4 mb-3">Sikeres rendelés!</h1>
            <p class="text-muted fs-5 mb-2">A rendelésedet rögzítettük, és küldtünk egy visszaigazoló e-mailt a(z) <strong><?= htmlspecialchars($email) ?></strong> címre.</p>
            
            <div class="alert <?= $fizetesi_mod == 'Bankkártya' ? 'alert-success' : 'alert-info' ?> rounded-4 mt-4">
                <i class="bi <?= $fizetesi_mod == 'Bankkártya' ? 'bi-credit-card-fill' : 'bi-box-seam' ?> me-2"></i>
                <?= $fizetesi_mod == 'Bankkártya' ? 'A fizetés sikeresen megtörtént.' : 'Fizetés átvételkor a futárnál.' ?>
            </div>

            <a href="index.php?oldal=termekek" class="btn btn-primary btn-lg rounded-pill px-5 py-3 fw-bold mt-3 shadow-sm">Vissza a boltba</a>
        </div>
    </div>
<?php
} else {
    echo "<div class='alert alert-danger m-5 rounded-4 shadow-sm'>Hiba a mentésnél: " . mysqli_error($db_kapcsolat) . "</div>";
}
?>