<?php
header('Content-Type: application/json');

$inputJSON = file_get_contents('php://input');
$input = json_decode($inputJSON, TRUE);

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

require_once __DIR__ . '/../db_titkos.php';

try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $stmtCheck = $pdo->prepare("SELECT id FROM termek_variaciok WHERE barcode = :barcode");
    $stmtCheck->execute(['barcode' => $barcode]);
    if ($stmtCheck->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Ez a vonalkód már létezik a rendszerben!']);
        exit;
    }

    $stmtFotermek = $pdo->prepare("SELECT id FROM termekek WHERE nev = :nev LIMIT 1");
    $stmtFotermek->execute(['nev' => $nev]);
    $fotermek = $stmtFotermek$fotermek = $stmtFotermek->fetch(PDO::FETCH_ASSOC);

    if ($fotermek) {
        $termek_id = $fotermek['id'];
    } else {
        $stmtInsertFo = $pdo->prepare("INSERT INTO termekek (nev, ar, kategoria) VALUES (:nev, :ar, 'Általános')");
        $stmtInsertFo->execute(['nev' => $nev, 'ar' => $ar]);
        $termek_id = $pdo->lastInsertId();
    }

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