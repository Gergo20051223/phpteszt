<?php
// Biztonsági ellenőrzés
if ($_SERVER['REQUEST_METHOD'] != 'POST' || empty($_SESSION['kosar'])) {
    echo "<script>window.location.href='index.php?oldal=kosar';</script>";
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
$szallitasi_cim = mysqli_real_escape_string($db_kapcsolat, $_POST['szallitasi_cim']);
$szamlazasi_cim = empty($_POST['szamlazasi_cim']) ? $szallitasi_cim : mysqli_real_escape_string($db_kapcsolat, $_POST['szamlazasi_cim']);

// Új mezők átvétele a pénztárból
$szallitasi_mod = isset($_POST['szallitasi_mod']) ? mysqli_real_escape_string($db_kapcsolat, $_POST['szallitasi_mod']) : 'Ismeretlen';
$fizetesi_mod = isset($_POST['fizetesi_mod']) ? mysqli_real_escape_string($db_kapcsolat, $_POST['fizetesi_mod']) : 'Utánvét'; 

// Díjak kiszámítása
$szallitasi_dij = (strpos($szallitasi_mod, 'GLS') !== false) ? 1590 : 990;
$utanvet_dij = ($fizetesi_mod == 'Utánvét') ? 490 : 0;

$rendelt_termekek_tomb = array();
$json_kosar_tomb = array();
$vegosszeg = 0;

// 1. KOSÁR TÉTELEK FELDOLGOZÁSA
foreach ($_SESSION['kosar'] as $tetel) {
    $id = mysqli_real_escape_string($db_kapcsolat, $tetel['id']);
    
    $termek_query = mysqli_query($db_kapcsolat, "SELECT nev, ar, meretek FROM termekek WHERE id = '$id'");
    if ($termek = mysqli_fetch_assoc($termek_query)) {
        
        $tetel_szoveg = $tetel['db'] . " db [#" . $id . "] " . $termek['nev'] . " (szín: " . $tetel['szin'] . ", méret: " . $tetel['meret'] . ")";
        $rendelt_termekek_tomb[] = $tetel_szoveg;
        $vegosszeg += ($termek['ar'] * $tetel['db']);

        $json_kosar_tomb[] = [
            'id' => $id,
            'nev' => $termek['nev'],
            'meret' => $tetel['meret'],
            'szin' => $tetel['szin'],
            'ar' => $termek['ar'],
            'db' => $tetel['db']
        ];

        // Készlet levonása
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

// 2. EXTRA DÍJAK HOZZÁADÁSA (Szállítás és Utánvét)
$json_kosar_tomb[] = [
    'id' => '-',
    'nev' => 'Szállítási díj (' . $szallitasi_mod . ')',
    'meret' => '-',
    'szin' => '-',
    'ar' => $szallitasi_dij,
    'db' => 1
];
$rendelt_termekek_tomb[] = "1 db Szállítási díj ($szallitasi_mod) - $szallitasi_dij Ft";
$vegosszeg += $szallitasi_dij;

if ($utanvet_dij > 0) {
    $json_kosar_tomb[] = [
        'id' => '-',
        'nev' => 'Utánvéti kezelési költség',
        'meret' => '-',
        'szin' => '-',
        'ar' => $utanvet_dij,
        'db' => 1
    ];
    $rendelt_termekek_tomb[] = "1 db Utánvéti kezelési költség - $utanvet_dij Ft";
    $vegosszeg += $utanvet_dij;
}

$rendelt_termekek_szoveg = implode(" | ", $rendelt_termekek_tomb);
$rendelt_termekek_json_adatbazisba = mysqli_real_escape_string($db_kapcsolat, json_encode($json_kosar_tomb, JSON_UNESCAPED_UNICODE));

// Az adminban így mindkét adat látszódni fog a fizetési mód oszlopban
$kombinalt_fizetesi_mod = $fizetesi_mod . " | " . $szallitasi_mod;

// 3. RENDELÉS MENTÉSE
$sql = "INSERT INTO rendelesek (nev, email, telefon, szallitasi_cim, szamlazasi_cim, fizetesi_mod, rendelt_termekek, vegosszeg, statusz) 
        VALUES ('$nev', '$email', '$telefon', '$szallitasi_cim', '$szamlazasi_cim', '$kombinalt_fizetesi_mod', '$rendelt_termekek_json_adatbazisba', '$vegosszeg', 'Új')";

if (mysqli_query($db_kapcsolat, $sql)) {
    $rendeles_id = mysqli_insert_id($db_kapcsolat); // Megjegyezzük az új rendelés ID-ját

    // E-MAIL KÜLDÉSE
    $targy = "Visszaigazolás: Rendelésedet rögzítettük - Babylon Ruházat";
    $uzenet_email = "Kedves $nev!\n\nKöszönjük a rendelésedet a Babylon Ruházat webshopban!\n\n";
    $uzenet_email .= "RENDELÉS ADATAI:\n------------------------------------------\n";
    $uzenet_email .= "Tételek:\n" . str_replace(" | ", "\n", $rendelt_termekek_szoveg) . "\n\n";
    $uzenet_email .= "Végösszeg: " . number_format($vegosszeg, 0, ',', ' ') . " Ft\n";
    $uzenet_email .= "Fizetési mód: $fizetesi_mod\nSzállítási mód: $szallitasi_mod\nSzállítási cím: " . stripslashes($szallitasi_cim) . "\n";
    $uzenet_email .= "------------------------------------------\n\nHamarosan jelentkezünk a szállítás részleteivel.\n\nÜdvözlettel:\nBabylon Gyermek és Tini ruházat\nMátészalka, Hősök tere 2.";

    $fejlecek = "From: info@babylonruhazat.hu\r\n";
    $fejlecek .= "Reply-To: info@babylonruhazat.hu\r\n";
    $fejlecek .= "Content-Type: text/plain; charset=utf-8\r\n";
    @mail($email, $targy, $uzenet_email, $fejlecek);

    // KOSÁR ÜRÍTÉSE
    unset($_SESSION['kosar']);

    // --- FIZETÉSI ÚTVÁLASZTÓ ---
    if ($fizetesi_mod == 'Bankkártya' || strpos($fizetesi_mod, 'Bankkártya') !== false) {
        // Stripe átirányítás
        echo "<div class='container mt-5 text-center mb-5'>
                <div class='card border-0 shadow-sm rounded-5 p-5 bg-white d-inline-block' style='max-width: 600px;'>
                    <div class='spinner-border mb-4' role='status' style='width: 3rem; height: 3rem; color: var(--babylon-lila) !important;'></div>
                    <h2 class='fw-bold' style='color: var(--babylon-lila);'>Átirányítás a biztonságos fizetéshez...</h2>
                    <p class='text-muted fs-5'>Kérjük, ne zárd be az ablakot!</p>
                </div>
              </div>";
        echo "<script>
                setTimeout(function() {
                    window.location.href = 'index.php?oldal=stripe_inditas&rendeles_id=$rendeles_id';
                }, 1500);
              </script>";
        exit();
    } else {
        // Sima siker oldal (Utánvét esetén)
?>
        <div class="container mt-5 text-center mb-5">
            <div class="card border-0 shadow-sm rounded-5 p-5 bg-white d-inline-block" style="max-width: 600px;">
                <i class="bi bi-check-circle-fill text-success" style="font-size: 5rem;"></i>
                <h1 class="fw-bold mt-4 mb-3">Sikeres rendelés!</h1>
                <p class="text-muted fs-5 mb-2">A rendelésedet rögzítettük, és küldtünk egy visszaigazoló e-mailt a(z) <strong><?= htmlspecialchars($email) ?></strong> címre.</p>
                
                <div class="alert alert-info rounded-4 mt-4 text-start border-0" style="background-color: #fdf2f8; color: #712275;">
                    <h5 class="fw-bold"><i class="bi bi-info-circle me-2"></i>Rendelés részletei:</h5>
                    <ul class="mb-0 mt-2">
                        <li><strong>Fizetendő:</strong> <?= number_format($vegosszeg, 0, ',', ' ') ?> Ft</li>
                        <li><strong>Szállítás:</strong> <?= htmlspecialchars($szallitasi_mod) ?></li>
                        <li><strong>Fizetés:</strong> <?= htmlspecialchars($fizetesi_mod) ?></li>
                    </ul>
                </div>

                <a href="index.php?oldal=termekek" class="btn btn-primary btn-lg rounded-pill px-5 py-3 fw-bold mt-3 shadow-sm" style="background-color: var(--babylon-lila); border-color: var(--babylon-lila);">Vissza a boltba</a>
            </div>
        </div>
<?php
    }
} else {
    echo "<div class='alert alert-danger m-5 rounded-4 shadow-sm'>Hiba a mentésnél: " . mysqli_error($db_kapcsolat) . "</div>";
}
?>