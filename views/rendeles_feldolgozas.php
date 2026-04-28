<?php
// PHPMailer behívása a fájl legelején
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Útvonalak a PHPMailer fájlokhoz
require 'phpmailer/Exception.php';
require 'phpmailer/PHPMailer.php';
require 'phpmailer/SMTP.php';

// ==========================================
// BEÁLLÍTÁSOK
// ==========================================
$billingo_api_key = "9dfd9456-4253-11f1-8f11-06e1fe7801c9"; 
$billingo_block_id = 318018; 
$webshop_url = "http://teszt.local"; 

// Biztonsági ellenőrzés
if ($_SERVER['REQUEST_METHOD'] != 'POST' || empty($_SESSION['kosar'])) {
    echo "<script>window.location.href='index.php?oldal=kosar';</script>";
    exit();
}

$db_kapcsolat = null;
foreach (get_defined_vars() as $nev => $ertek) {
    if ($ertek instanceof mysqli) { $db_kapcsolat = $ertek; break; }
}

// 1. ADATOK ÁTVÉTELE
$nev = mysqli_real_escape_string($db_kapcsolat, $_POST['nev']);
$email = mysqli_real_escape_string($db_kapcsolat, $_POST['email']);
$telefon = mysqli_real_escape_string($db_kapcsolat, $_POST['telefon']);
$szallitasi_cim = mysqli_real_escape_string($db_kapcsolat, $_POST['szallitasi_cim']);

$szamlazasi_cim_nyers = empty($_POST['szamlazasi_cim']) ? $_POST['szallitasi_cim'] : $_POST['szamlazasi_cim'];
$szamlazasi_cim = mysqli_real_escape_string($db_kapcsolat, $szamlazasi_cim_nyers);

$szallitasi_mod = isset($_POST['szallitasi_mod']) ? mysqli_real_escape_string($db_kapcsolat, $_POST['szallitasi_mod']) : 'Ismeretlen';
$fizetesi_mod = isset($_POST['fizetesi_mod']) ? mysqli_real_escape_string($db_kapcsolat, $_POST['fizetesi_mod']) : 'Utánvét'; 

$szallitasi_dij = (strpos($szallitasi_mod, 'GLS') !== false) ? 1590 : 990;
$utanvet_dij = ($fizetesi_mod == 'Utánvét') ? 490 : 0;

$json_kosar_tomb = array();
$billingo_tételek = array(); 
$vegosszeg = 0;

// E-mailhez készítünk egy szép HTML táblázatot a termékekből
$email_tetelek_html = "
<table style='width: 100%; border-collapse: collapse; margin-top: 15px; font-size: 14px;'>
    <tr style='background-color: #f8f9fa; border-bottom: 2px solid #e63380;'>
        <th style='padding: 10px; text-align: left; color: #333;'>Termék</th>
        <th style='padding: 10px; text-align: center; color: #333;'>Részletek</th>
        <th style='padding: 10px; text-align: right; color: #333;'>Ár</th>
    </tr>";

// 2. KOSÁR TÉTELEK FELDOLGOZÁSA
foreach ($_SESSION['kosar'] as $tetel) {
    $id = mysqli_real_escape_string($db_kapcsolat, $tetel['id']);
    $termek_query = mysqli_query($db_kapcsolat, "SELECT nev, ar, meretek, kep FROM termekek WHERE id = '$id'");
    
    if ($termek = mysqli_fetch_assoc($termek_query)) {
        $ar = (int)$termek['ar'];
        $db = (int)$tetel['db'];
        $vegosszeg += ($ar * $db);

        $json_kosar_tomb[] = ['id' => $id, 'nev' => $termek['nev'], 'meret' => $tetel['meret'], 'szin' => $tetel['szin'], 'ar' => $ar, 'db' => $db];

        $billingo_tételek[] = [
            'name' => $termek['nev'] . " (" . $tetel['szin'] . ", " . $tetel['meret'] . ")",
            'unit_price' => (float)$ar,
            'unit_price_type' => 'gross',
            'quantity' => (float)$db,
            'unit' => 'db',
            'vat' => 'AAM' 
        ];

        // E-mail táblázat sorának generálása
        $kepek_tomb = explode(',', $termek['kep']);
        $elso_kep = trim($kepek_tomb[0]);
        $kep_url = $webshop_url . "/img/" . $elso_kep;
        $termek_link = $webshop_url . "/index.php?oldal=termek_adatlap&id=" . $id;

        $email_tetelek_html .= "
        <tr>
            <td style='padding: 10px; border-bottom: 1px solid #eee;'>
                <div style='display: flex; align-items: center;'>
                    <img src='$kep_url' style='width: 50px; height: 50px; object-fit: cover; border-radius: 5px; margin-right: 15px; border: 1px solid #ddd;'>
                    <a href='$termek_link' style='color: #8e44ad; text-decoration: none; font-weight: bold;'>" . htmlspecialchars($termek['nev']) . "</a>
                </div>
            </td>
            <td style='padding: 10px; text-align: center; border-bottom: 1px solid #eee;'>
                Szín: <b>" . htmlspecialchars($tetel['szin']) . "</b><br>
                Méret: <b>" . htmlspecialchars($tetel['meret']) . "</b><br>
                Mennyiség: <b>$db db</b>
            </td>
            <td style='padding: 10px; text-align: right; border-bottom: 1px solid #eee; font-weight: bold;'>
                " . number_format($ar * $db, 0, '', ' ') . " Ft
            </td>
        </tr>";

        // Készlet levonás
        $meretek_tomb = explode(',', $termek['meretek']);
        $uj_meretek_tomb = [];
        foreach ($meretek_tomb as $m) {
            $m = trim($m); if ($m == "") continue;
            $parts = explode(':', $m);
            $m_nev = trim($parts[0]);
            $m_db = isset($parts[1]) ? (int)trim($parts[1]) : 0;
            if ($m_nev == trim($tetel['meret'])) $m_db = max(0, $m_db - $db);
            $uj_meretek_tomb[] = $m_nev . ":" . $m_db; 
        }
        $uj_meretek_string = mysqli_real_escape_string($db_kapcsolat, implode(", ", $uj_meretek_tomb));
        mysqli_query($db_kapcsolat, "UPDATE termekek SET meretek = '$uj_meretek_string' WHERE id = '$id'");
    }
}

// Extra díjak az e-mail táblázatba
$email_tetelek_html .= "
<tr>
    <td colspan='2' style='padding: 10px; text-align: right; border-bottom: 1px solid #eee;'>Szállítási díj:</td>
    <td style='padding: 10px; text-align: right; border-bottom: 1px solid #eee;'>" . number_format($szallitasi_dij, 0, '', ' ') . " Ft</td>
</tr>";

if ($utanvet_dij > 0) {
    $email_tetelek_html .= "
    <tr>
        <td colspan='2' style='padding: 10px; text-align: right; border-bottom: 1px solid #eee;'>Utánvét kezelés:</td>
        <td style='padding: 10px; text-align: right; border-bottom: 1px solid #eee;'>" . number_format($utanvet_dij, 0, '', ' ') . " Ft</td>
    </tr>";
}

$email_tetelek_html .= "
<tr>
    <td colspan='2' style='padding: 15px 10px; text-align: right; font-size: 16px; font-weight: bold; color: #8e44ad;'>Összesen fizetendő:</td>
    <td style='padding: 15px 10px; text-align: right; font-size: 16px; font-weight: bold; color: #e63380;'>" . number_format($vegosszeg, 0, '', ' ') . " Ft</td>
</tr>
</table>";


// Extra díjak Billingoba
$billingo_tételek[] = ['name' => 'Szállítási díj', 'unit_price' => (float)$szallitasi_dij, 'unit_price_type' => 'gross', 'quantity' => 1, 'unit' => 'szolg', 'vat' => 'AAM'];
$vegosszeg += $szallitasi_dij;

if ($utanvet_dij > 0) {
    $billingo_tételek[] = ['name' => 'Utánvét kezelés', 'unit_price' => (float)$utanvet_dij, 'unit_price_type' => 'gross', 'quantity' => 1, 'unit' => 'szolg', 'vat' => 'AAM'];
    $vegosszeg += $utanvet_dij;
}

$rendelt_termekek_json = mysqli_real_escape_string($db_kapcsolat, json_encode($json_kosar_tomb, JSON_UNESCAPED_UNICODE));

// 3. RENDELÉS MENTÉSE AZ ADATBÁZISBA
$sql = "INSERT INTO rendelesek (nev, email, telefon, szallitasi_cim, szamlazasi_cim, fizetesi_mod, rendelt_termekek, vegosszeg, statusz) 
        VALUES ('$nev', '$email', '$telefon', '$szallitasi_cim', '$szamlazasi_cim', '$fizetesi_mod', '$rendelt_termekek_json', '$vegosszeg', 'Új')";

if (mysqli_query($db_kapcsolat, $sql)) {
    $rendeles_id = mysqli_insert_id($db_kapcsolat);

    // ==========================================
    // 4/A. LÉPÉS: PARTNER LÉTREHOZÁSA A BILLINGÓBAN
    // ==========================================
    $partner_data = [
        'name' => $nev,
        'emails' => [$email],
        'address' => [
            'country_code' => 'HU',
            'post_code' => '4700',
            'city' => 'Mátészalka',
            'address' => $szamlazasi_cim_nyers
        ]
    ];

    $ch_partner = curl_init('https://api.billingo.hu/v3/partners');
    curl_setopt($ch_partner, CURLOPT_HTTPHEADER, ["X-API-KEY: $billingo_api_key", "Content-Type: application/json", "Accept: application/json"]);
    curl_setopt($ch_partner, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch_partner, CURLOPT_POST, true);
    curl_setopt($ch_partner, CURLOPT_POSTFIELDS, json_encode($partner_data));
    $partner_res = curl_exec($ch_partner);
    $partner_status = curl_getinfo($ch_partner, CURLINFO_HTTP_CODE);
    curl_close($ch_partner);

    if ($partner_status == 201 || $partner_status == 200) {
        $partner_valasz_tomb = json_decode($partner_res, true);
        $letrehozott_partner_id = $partner_valasz_tomb['id'];

        // ==========================================
        // 4/B. LÉPÉS: SZÁMLA LÉTREHOZÁSA
        // ==========================================
        $bill_fiz_mod = ($fizetesi_mod == 'Utánvét') ? 'cash_on_delivery' : 'online_bankcard';
        
        $invoice_data = [
            'block_id' => (int)$billingo_block_id,
            'type' => 'invoice',
            'fulfillment_date' => date('Y-m-d'),
            'due_date' => date('Y-m-d', strtotime("+8 days")),
            'payment_method' => $bill_fiz_mod,
            'currency' => 'HUF',
            'conversion_rate' => 1,
            'language' => 'hu',
            'partner_id' => (int)$letrehozott_partner_id,
            'items' => $billingo_tételek,
            'settings' => [
                'complied_with_gst_or_vat' => true,
                'place_id' => 0,
                'round' => 'five'
            ]
        ];

        $ch = curl_init('https://api.billingo.hu/v3/documents');
        curl_setopt($ch, CURLOPT_HTTPHEADER, ["X-API-KEY: $billingo_api_key", "Content-Type: application/json", "Accept: application/json"]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($invoice_data));
        $bill_res = curl_exec($ch);
        $http_status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        // ==========================================
        // 4/C. LÉPÉS: SZÁMLA KIKÜLDÉSE E-MAILBEN
        // ==========================================
        if ($http_status == 201 || $http_status == 200) {
            $bill_valasz_tomb = json_decode($bill_res, true);
            $szamla_id = $bill_valasz_tomb['id'];

            $ch_send = curl_init("https://api.billingo.hu/v3/documents/$szamla_id/send");
            curl_setopt($ch_send, CURLOPT_HTTPHEADER, ["X-API-KEY: $billingo_api_key", "Content-Type: application/json", "Accept: application/json"]);
            curl_setopt($ch_send, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch_send, CURLOPT_POST, true);
            
            $send_data = ['emails' => [$email]];
            curl_setopt($ch_send, CURLOPT_POSTFIELDS, json_encode($send_data));
            curl_exec($ch_send);
            curl_close($ch_send);
        }
    }

    // ==========================================
    // 5. VÁSÁRLÓI E-MAIL KÜLDÉSE (PHPMailer)
    // ==========================================
    $mail_body = "
    <div style='font-family: Arial, sans-serif; color: #333; max-width: 650px; margin: auto; border: 1px solid #eaeaea; border-radius: 10px; padding: 20px; box-shadow: 0 4px 10px rgba(0,0,0,0.05);'>
        <h2 style='color: #8e44ad; border-bottom: 2px solid #f0f0f0; padding-bottom: 10px; text-align: center;'>Köszönjük a rendelést!</h2>
        <p>Szia <b>$nev</b>,</p>
        <p>A rendelésedet (<b>#$rendeles_id</b>) sikeresen rögzítettük rendszerünkben. Hamarosan megkezdjük a csomagod feldolgozását.</p>
        
        <h3 style='color: #8e44ad; margin-top: 30px;'>Rendelésed tartalma:</h3>
        $email_tetelek_html
        
        <br>
        <p>Amint a következő szakaszba lép a rendelés, ismét jelentkezünk!</p>
        <p style='font-size: 12px; color: #888; border-top: 1px solid #eee; padding-top: 10px; margin-top: 20px; text-align: center;'>Üdvözlettel,<br><b>A Babylon Shop Csapata</b></p>
    </div>";

    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'babylongyermekestini@gmail.com';
        $mail->Password   = 'xgbyweereknshbdy'; 
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;
        $mail->CharSet    = 'UTF-8';

        $mail->setFrom('babylongyermekestini@gmail.com', 'Babylon Shop');
        $mail->addAddress($email, $nev);

        $mail->isHTML(true);
        $mail->Subject = 'Sikeres rendelés (#' . $rendeles_id . ') - Babylon Shop';
        $mail->Body    = $mail_body;

        $mail->send();
    } catch (Exception $e) {
        error_log("E-mail hiba: {$mail->ErrorInfo}");
    }

    // 6. KOSÁR ÜRÍTÉSE ÉS ÁTIRÁNYÍTÁS
    unset($_SESSION['kosar']);

    if ($fizetesi_mod == 'Bankkártya') {
        echo "<script>window.location.href = 'index.php?oldal=stripe_inditas&rendeles_id=$rendeles_id';</script>";
    } else {
?>
        <div class="container mt-5 text-center mb-5">
            <div class="card border-0 shadow-sm rounded-5 p-5 bg-white d-inline-block" style="max-width: 600px;">
                <i class="bi bi-check-circle-fill text-success" style="font-size: 5rem;"></i>
                <h1 class="fw-bold mt-4">Sikeres rendelés!</h1>
                <p class="text-muted fs-5 mb-4">A rendelésedet rögzítettük, és egy visszaigazoló e-mailt is küldtünk a részletekkel!</p>
                <a href="index.php" class="btn btn-primary rounded-pill px-5 py-3 fw-bold shadow-sm">Vissza a kezdőlapra</a>
            </div>
        </div>
<?php
    }
}
?>