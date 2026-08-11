<?php
header('Content-Type: application/json');

// A Flutterből érkező JSON adatok fogadása
$inputJSON = file_get_contents('php://input');
$input = json_decode($inputJSON, TRUE);

// Ellenőrizzük, hogy minden kötelező adat megérkezett-e
if (!$input || empty($input['nev']) || empty($input['ar']) || empty($input['barcode'])) {
    echo json_encode(['success' => false, 'message' => 'Hiányzó kötelező adatok!']);
    exit;
}

$nev = $input['nev'];
$ar = (int)$input['ar'];
$szin = isset($input['szin']) ? $input['szin'] : '';
$meret = isset($input['meret']) ? $input['meret'] : '';
$keszlet = isset($input['keszlet']) ? (int)$input['keszlet'] : 0;
$barcode = $input['barcode'];

// Beolvassuk a titkos adatokat egy könyvtárral feljebbről
require_once __DIR__ . '/../db_titkos.php';

try {
    // Itt a $db_host, $db_user, $db_pass, $db_name változókat a db_titkos.php-ból veszi!
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 1. Biztonsági ellenőrzés: Létezik már ez a vonalkód?
    $stmtCheck = $pdo->prepare("SELECT id FROM termek_variaciok WHERE barcode = :barcode");
    $stmtCheck->execute(['barcode' => $barcode]);
    if ($stmtCheck->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Ez a vonalkód már létezik a rendszerben!']);
        exit;
    }

    // 2. Megnézzük, van-e már ilyen nevű főtermék
    $stmtFotermek = $pdo->prepare("SELECT id FROM termekek WHERE nev = :nev LIMIT 1");
    $stmtFotermek->execute(['nev' => $nev]);
    $fotermek = $stmtFotermek$fotermek = $stmtFotermek->fetch(PDO::FETCH_ASSOC);

    if ($fotermek) {
        // Ha már van ilyen ruha, felhasználjuk az ID-ját
        $termek_id = $fotermek['id'];
    } else {
        // Ha nincs, létrehozzuk a főterméket
        $stmtInsertFo = $pdo->prepare("INSERT INTO termekek (nev, ar, kategoria) VALUES (:nev, :ar, 'Általános')");
        $stmtInsertFo->execute(['nev' => $nev, 'ar' => $ar]);
        $termek_id = $pdo->lastInsertId(); // Lekérjük az új azonosítót
    }

    // 3. Létrehozzuk a variációt (szín, méret, készlet, vonalkód) a termékhez
    $stmtInsertVar = $pdo->prepare("INSERT INTO termek_variaciok (termek_id, szin, meret, keszlet, barcode) VALUES (:termek_id, :szin, :meret, :keszlet, :barcode)");
    $stmtInsertVar->execute([
        'termek_id' => $termek_id,
        'szin' => $szin,
        'meret' => $meret,
        'keszlet' => $keszlet,
        'barcode' => $barcode
    ]);

    echo json_encode(['success' => true, 'message' => 'Termék sikeresen rögzítve!']);

} catch (\PDOException $e) {
     echo json_encode(['success' => false, 'message' => 'Adatbázis hiba: ' . $e->getMessage()]);
}
?>