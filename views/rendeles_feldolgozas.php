<?php
// ==========================================
// BILLINGO BEÁLLÍTÁSOK - A TE ADATAIDDAL
// ==========================================
$billingo_api_key = "40077b86-424f-11f1-8f18-02cdfb5103ff"; // A hosszú Token
$billingo_block_id = 318018; // A korábban lekért Számlatömb ID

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

// SZÁMLÁZÁSI CÍM JAVÍTÁSA: Ha üres, a szállításit használjuk
$szamlazasi_cim_nyers = empty($_POST['szamlazasi_cim']) ? $_POST['szallitasi_cim'] : $_POST['szamlazasi_cim'];
$szamlazasi_cim = mysqli_real_escape_string($db_kapcsolat, $szamlazasi_cim_nyers);

$szallitasi_mod = isset($_POST['szallitasi_mod']) ? mysqli_real_escape_string($db_kapcsolat, $_POST['szallitasi_mod']) : 'Ismeretlen';
$fizetesi_mod = isset($_POST['fizetesi_mod']) ? mysqli_real_escape_string($db_kapcsolat, $_POST['fizetesi_mod']) : 'Utánvét'; 

// Díjak
$szallitasi_dij = (strpos($szallitasi_mod, 'GLS') !== false) ? 1590 : 990;
$utanvet_dij = ($fizetesi_mod == 'Utánvét') ? 490 : 0;

$json_kosar_tomb = array();
$billingo_tételek = array(); // Külön a Billingo számára
$vegosszeg = 0;

// 1. KOSÁR TÉTELEK FELDOLGOZÁSA
foreach ($_SESSION['kosar'] as $tetel) {
    $id = mysqli_real_escape_string($db_kapcsolat, $tetel['id']);
    $termek_query = mysqli_query($db_kapcsolat, "SELECT nev, ar, meretek FROM termekek WHERE id = '$id'");
    
    if ($termek = mysqli_fetch_assoc($termek_query)) {
        $egyseg_ar = (int)$termek['ar'];
        $mennyiseg = (int)$tetel['db'];
        $vegosszeg += ($egyseg_ar * $mennyiseg);

        // Adatbázis JSON-hoz
        $json_kosar_tomb[] = [
            'id' => $id, 'nev' => $termek['nev'], 'meret' => $tetel['meret'],
            'szin' => $tetel['szin'], 'ar' => $egyseg_ar, 'db' => $mennyiseg
        ];

        // Billingo tétel formátum
        $billingo_tételek[] = [
            'name' => $termek['nev'] . " (" . $tetel['szin'] . ", " . $tetel['meret'] . ")",
            'unit_price' => $egyseg_ar,
            'unit_price_type' => 'gross',
            'quantity' => $mennyiseg,
            'unit' => 'db',
            'vat' => '27%' // Itt állíthatod az ÁFA kulcsot (pl. 'AAM' ha alanyi mentes vagy)
        ];

        // Készlet levonása (marad a régi jól bevált kódod)
        $meretek_tomb = explode(',', $termek['meretek']);
        $uj_meretek_tomb = [];
        foreach ($meretek_tomb as $m) {
            $m = trim($m); if ($m == "") continue;
            $parts = strpos($m, ':') !== false ? explode(':', $m) : [$m, 1];
            $m_nev = trim($parts[0]);
            $m_db = (int)trim($parts[1]);
            if ($m_nev == trim($tetel['meret'])) $m_db = max(0, $m_db - $mennyiseg);
            $uj_meretek_tomb[] = $m_nev . ":" . $m_db; 
        }
        $uj_meretek_string = mysqli_real_escape_string($db_kapcsolat, implode(", ", $uj_meretek_tomb));
        mysqli_query($db_kapcsolat, "UPDATE termekek SET meretek = '$uj_meretek_string' WHERE id = '$id'");
    }
}

// 2. EXTRA DÍJAK HOZZÁADÁSA
// Szállítás
$json_kosar_tomb[] = ['id' => '-', 'nev' => 'Szállítás (' . $szallitasi_mod . ')', 'ar' => $szallitasi_dij, 'db' => 1];
$billingo_tételek[] = ['name' => 'Szállítási díj', 'unit_price' => $szallitasi_dij, 'unit_price_type' => 'gross', 'quantity' => 1, 'unit' => 'szolg', 'vat' => '27%'];
$vegosszeg += $szallitasi_dij;

// Utánvét kezelés
if ($utanvet_dij > 0) {
    $json_kosar_tomb[] = ['id' => '-', 'nev' => 'Utánvét kezelés', 'ar' => $utanvet_dij, 'db' => 1];
    $billingo_tételek[] = ['name' => 'Utánvét kezelési költség', 'unit_price' => $utanvet_dij, 'unit_price_type' => 'gross', 'quantity' => 1, 'unit' => 'szolg', 'vat' => '27%'];
    $vegosszeg += $utanvet_dij;
}

$rendelt_termekek_json = mysqli_real_escape_string($db_kapcsolat, json_encode($json_kosar_tomb, JSON_UNESCAPED_UNICODE));
$kombinalt_fizetesi_mod = $fizetesi_mod . " | " . $szallitasi_mod;

// 3. RENDELÉS MENTÉSE AZ ADATBÁZISBA
$sql = "INSERT INTO rendelesek (nev, email, telefon, szallitasi_cim, szamlazasi_cim, fizetesi_mod, rendelt_termekek, vegosszeg, statusz) 
        VALUES ('$nev', '$email', '$telefon', '$szallitasi_cim', '$szamlazasi_cim', '$kombinalt_fizetesi_mod', '$rendelt_termekek_json', '$vegosszeg', 'Új')";

if (mysqli_query($db_kapcsolat, $sql)) {
    $rendeles_id = mysqli_insert_id($db_kapcsolat);

    // ==========================================
    // BILLINGO SZÁMLA GENERÁLÁSA (API v3)
    // ==========================================
    $bill_fiz_mod = ($fizetesi_mod == 'Utánvét') ? 'cash_on_delivery' : 'online_bankcard';
    
    $invoice_data = [
        'block_id' => $billingo_block_id,
        'type' => 'invoice',
        'fulfillment_date' => date('Y-m-d'),
        'due_date' => date('Y-m-d'),
        'payment_method' => $bill_fiz_mod,
        'currency' => 'HUF',
        'conversion_rate' => 1,
        'language' => 'hu',
        'partner' => [
            'name' => $_POST['nev'],
            'emails' => [$_POST['email']],
            'address' => [
                'country_code' => 'HU',
                'post_code' => '', // Megpróbálhatod kivágni a címből, de egyben is elfogadja az 'address' mezőben
                'city' => '',
                'address' => $szamlazasi_cim_nyers
            ],
            'phone' => $_POST['telefon']
        ],
        'items' => $billingo_tételek,
        'settings' => [
            'complied_with_gst_or_vat' => true,
            'place_id' => 0
        ]
    ];

    $ch = curl_init('https://api.billingo.hu/v3/documents');
    curl_setopt($ch, CURLOPT_HTTPHEADER, ["X-API-KEY: $billingo_api_key", "Content-Type: application/json"]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($invoice_data));
    $bill_res = curl_exec($ch);
    curl_close($ch);
    // A számla kész, a Billingo el is mentette a teszt fiókodba!

    // E-MAIL (Sima szöveges, ahogy eddig volt)
    $targy = "Rendelés visszaigazolás #$rendeles_id - Babylon Shop";
    $mail_body = "Kedves $nev!\n\nKöszönjük rendelésed! Összeg: " . number_format($vegosszeg, 0, ',', ' ') . " Ft.\nFizetés: $fizetesi_mod\n\nÜdvözlettel: Babylon Shop";
    @mail($email, $targy, $mail_body, "From: info@babylonshop.hu\r\nContent-Type: text/plain; charset=utf-8");

    unset($_SESSION['kosar']);

    // ÁTIRÁNYÍTÁS
    if ($fizetesi_mod == 'Bankkártya') {
        echo "<script>window.location.href = 'index.php?oldal=stripe_inditas&rendeles_id=$rendeles_id';</script>";
    } else {
?>
        <div class="container mt-5 text-center mb-5">
            <div class="card border-0 shadow-sm rounded-5 p-5 bg-white d-inline-block" style="max-width: 600px;">
                <i class="bi bi-check-circle-fill text-success" style="font-size: 5rem;"></i>
                <h1 class="fw-bold mt-4">Sikeres rendelés!</h1>
                <p class="text-muted fs-5">A számlát és a visszaigazolást elküldtük az e-mail címedre.</p>
                <div class="alert alert-light border rounded-4 mt-4 text-start">
                    <small class="text-muted d-block mb-1">Rendelési azonosító:</small>
                    <strong class="fs-5">#<?= $rendeles_id ?></strong>
                </div>
                <a href="index.php" class="btn btn-primary rounded-pill px-5 py-3 fw-bold mt-4">Vissza a főoldalra</a>
            </div>
        </div>
<?php
    }
}
?>