<?php
// Adatbázis kapcsolat megkeresése
$db_kapcsolat = null;
foreach (get_defined_vars() as $nev => $ertek) {
    if ($ertek instanceof mysqli) { $db_kapcsolat = $ertek; break; }
}

$szurt_kategoria = isset($_GET['kategoria']) ? mysqli_real_escape_string($db_kapcsolat, $_GET['kategoria']) : '';
$uzenet = "";

// PONTOS MAGYAR IDŐ GENERÁLÁSA
$most = date('Y-m-d H:i:s');

// --- KOSÁRBA RAKÁS LOGIKÁJA ---
if (isset($_POST['kosarba'])) {
    $t_id = mysqli_real_escape_string($db_kapcsolat, $_POST['termek_id']);
    $valasztott_meret = mysqli_real_escape_string($db_kapcsolat, $_POST['meret']);
    $db = (int)$_POST['darabszam'];
    $valasztott_szin = isset($_POST['szin']) ? mysqli_real_escape_string($db_kapcsolat, $_POST['szin']) : '';

    $res = mysqli_query($db_kapcsolat, "SELECT * FROM termekek WHERE id = '$t_id'");
    if ($termek = mysqli_fetch_assoc($res)) {
        if ($valasztott_szin == '') {
            $szinek_tomb = explode(',', str_replace(';', ',', $termek['szin']));
            $valasztott_szin = trim($szinek_tomb[0]);
        }
        if (!isset($_SESSION['kosar'])) { $_SESSION['kosar'] = []; }
        $kosar_id = $t_id . '_' . preg_replace('/[^a-zA-Z0-9]/', '', $valasztott_meret . $valasztott_szin);
        if (isset($_SESSION['kosar'][$kosar_id])) {
            $_SESSION['kosar'][$kosar_id]['db'] += $db;
        } else {
            $_SESSION['kosar'][$kosar_id] = [
                'id' => $t_id, 'nev' => $termek['nev'], 'ar' => $termek['ar'],
                'kep' => $termek['kep'], 'meret' => $valasztott_meret, 'db' => $db, 'szin' => $valasztott_szin 
            ];
        }
        $_SESSION['siker_uzenet'] = "<div class='alert alert-success rounded-pill text-center mt-3 shadow-sm'><i class='bi bi-cart-check-fill me-2'></i> A termék bekerült a kosárba!</div>";
        echo "<script>window.location.href='index.php?oldal=termekek" . ($szurt_kategoria != '' ? "&kategoria=$szurt_kategoria" : "") . "';</script>";
        exit;
    }
}
if (isset($_SESSION['siker_uzenet'])) { $uzenet = $_SESSION['siker_uzenet']; unset($_SESSION['siker_uzenet']); }

// --- TERMÉKEK LEKÉRDEZÉSE ---
if ($szurt_kategoria == 'akcios') {
    // Csak azt mutatjuk, ami MÁR elkezdődött és még nem járt le
    $sql = "SELECT t.* FROM termekek t 
            INNER JOIN promotion_products pp ON t.id = pp.termek_id
            INNER JOIN promotions p ON pp.promotion_id = p.id
            WHERE p.is_active = 1 AND p.start_date <= '$most' AND p.end_date >= '$most'
            GROUP BY t.id ORDER BY t.id DESC";
} elseif ($szurt_kategoria != '') {
    $sql = "SELECT * FROM termekek WHERE kategoria = '$szurt_kategoria' ORDER BY id DESC";
} else {
    $sql = "SELECT * FROM termekek ORDER BY id DESC";
}
$termekek_lista = mysqli_query($db_kapcsolat, $sql);
?>

<style>
    .btn-babylon-lila { background-color: #712275 !important; border-color: #712275 !important; color: white !important; }
    .btn-outline-babylon { color: #712275 !important; border-color: #712275 !important; background-color: white !important; }
    .btn-outline-babylon:hover { background-color: #712275 !important; color: white !important; }
    .kategoria-badge { background-color: #712275 !important; color: white !important; border: none !important; z-index: 10; }
    .product-card { transition: transform 0.3s ease, box-shadow 0.3s ease; }
    .product-card:hover { transform: translateY(-5px); box-shadow: 0 10px 25px rgba(113, 34, 117, 0.15) !important; }
    .img-container { overflow: hidden; position: relative; }
    .product-img { transition: transform 0.5s ease; }
    .product-card:hover .product-img { transform: scale(1.1); }
    .card-link { color: inherit; text-decoration: none; display: block; }
    .card-link:hover { color: inherit; }
</style>

<div class="container mt-4 mb-5">
    <h2 class="fw-bold mb-4 text-center"><i class="bi bi-stars text-primary me-2"></i>Kínálatunk</h2>
    <?= $uzenet ?>

    <div class="d-flex flex-wrap justify-content-center gap-2 mb-5">
        <a href="index.php?oldal=termekek" class="btn <?= $szurt_kategoria == '' ? 'btn-babylon-lila' : 'btn-outline-babylon' ?> rounded-pill px-4 fw-bold shadow-sm">Összes</a>
        <?php 
        $van_e_akcio = mysqli_fetch_assoc(mysqli_query($db_kapcsolat, "SELECT COUNT(*) as db FROM promotions WHERE is_active = 1 AND start_date <= '$most' AND end_date >= '$most'"))['db'] > 0;
        $kategoriak = ['Bébi', 'Lány', 'Fiú', 'Tini', 'Kiegészítő'];
        foreach($kategoriak as $kat): ?>
            <a href="index.php?oldal=termekek&kategoria=<?= $kat ?>" class="btn <?= $szurt_kategoria == $kat ? 'btn-babylon-lila' : 'btn-outline-babylon' ?> rounded-pill px-4 fw-bold shadow-sm"><?= $kat ?></a>
        <?php endforeach; ?>
        <?php if ($van_e_akcio): ?>
            <a href="index.php?oldal=termekek&kategoria=akcios" class="btn <?= $szurt_kategoria == 'akcios' ? 'btn-danger' : 'btn-outline-danger' ?> rounded-pill px-4 fw-bold shadow-sm">
                <i class="bi bi-fire me-1"></i> Akciós
            </a>
        <?php endif; ?>
    </div>

    <div class="row g-4">
        <?php if ($termekek_lista && mysqli_num_rows($termekek_lista) > 0): ?>
            <?php while ($termek = mysqli_fetch_assoc($termekek_lista)): 
                $t_id = $termek['id'];
                
                // OKOS AKCIÓ LEKÉRDEZÉS (Jövőbeli akciókat is látja)
                $akcio_query = mysqli_query($db_kapcsolat, "SELECT p.discount_percent, p.badge_text, p.start_date FROM promotions p INNER JOIN promotion_products pp ON p.id = pp.promotion_id WHERE pp.termek_id = $t_id AND p.is_active = 1 AND p.end_date >= '$most' LIMIT 1");
                $akcio = ($akcio_query && mysqli_num_rows($akcio_query) > 0) ? mysqli_fetch_assoc($akcio_query) : null;
                
                $van_akcio = ($akcio && $akcio['start_date'] <= $most);
                $hamarosan = ($akcio && $akcio['start_date'] > $most);
                
                $var_res = mysqli_query($db_kapcsolat, "SELECT szin, meret, keszlet FROM termek_variaciok WHERE termek_id = $t_id");
                $matrix = []; $van_variacio = false;
                if ($var_res && mysqli_num_rows($var_res) > 0) {
                    $van_variacio = true;
                    while ($v = mysqli_fetch_assoc($var_res)) {
                        $szin = trim($v['szin']); $meret = trim($v['meret']); $keszlet = (int)$v['keszlet'];
                        if ($szin !== '' && $meret !== '') $matrix[$szin][$meret] = $keszlet;
                    }
                }
                $matrix_json = htmlspecialchars(json_encode($matrix));
            ?>
                <div class="col-12 col-sm-6 col-lg-4 col-xl-3">
                    <div class="card h-100 border-0 shadow-sm rounded-4 overflow-hidden bg-white product-card">
                        <a href="index.php?oldal=termek_adatlap&id=<?= $termek['id'] ?>" class="card-link">
                            <div class="p-3 bg-white img-container" style="height: 250px; display: flex; align-items: center; justify-content: center; position: relative;">
                                <?php $kepek = explode(',', $termek['kep']); $elso_kep = trim($kepek[0]); ?>
                                <img src="img/<?= htmlspecialchars($elso_kep) ?>" alt="<?= htmlspecialchars($termek['nev']) ?>" class="product-img" style="max-width: 100%; max-height: 100%; object-fit: contain;">
                                <span class="badge position-absolute top-0 start-0 m-3 rounded-pill px-3 py-2 shadow-sm kategoria-badge"><?= htmlspecialchars($termek['kategoria']) ?></span>
                                
                                <?php if ($van_akcio): ?>
                                    <span class="badge position-absolute top-0 end-0 m-3 rounded-pill px-3 py-2 shadow-sm" style="background-color: #e74c3c; color: white; z-index: 10; font-size: 0.9rem;"><?= htmlspecialchars($akcio['badge_text']) ?> -<?= $akcio['discount_percent'] ?>%</span>
                                <?php elseif ($hamarosan): ?>
                                    <span class="badge position-absolute top-0 end-0 m-3 rounded-pill px-3 py-2 shadow-sm bg-warning text-dark" style="z-index: 10; font-size: 0.9rem;"><i class="bi bi-clock me-1"></i> Hamarosan: -<?= $akcio['discount_percent'] ?>%</span>
                                <?php endif; ?>
                            </div>
                            <div class="px-4 pt-3">
                                <h5 class="card-title fw-bold mb-2 text-truncate"><?= htmlspecialchars($termek['nev']) ?></h5>
                            </div>
                        </a>
                        <div class="card-body d-flex flex-column px-4 pb-4 pt-2">
                            
                            <div class="d-flex justify-content-between align-items-end mb-3">
                                <div>
                                    <?php if ($van_akcio): ?>
                                        <s class="text-muted small fw-bold d-block mb-1"><?= number_format($termek['ar'], 0, ',', ' ') ?> Ft</s>
                                        <h4 class="fw-bold m-0" style="color: var(--babylon-rozsaszin);"><?= number_format($termek['ar'] * (1 - $akcio['discount_percent'] / 100), 0, ',', ' ') ?> Ft</h4>
                                    <?php else: ?>
                                        <h4 class="fw-bold m-0" style="color: var(--babylon-lila);"><?= number_format($termek['ar'], 0, ',', ' ') ?> Ft</h4>
                                    <?php endif; ?>
                                </div>
                                <a href="index.php?oldal=termek_adatlap&id=<?= $termek['id'] ?>" class="btn btn-outline-babylon btn-sm rounded-pill fw-bold px-3">Részletek</a>
                            </div>

                            <form method="POST" action="index.php?oldal=termekek<?= $szurt_kategoria != '' ? '&kategoria='.$szurt_kategoria : '' ?>" class="mt-auto termek-okos-form">
                                <input type="hidden" name="kosarba" value="1">
                                <input type="hidden" name="termek_id" value="<?= $termek['id'] ?>">
                                <input type="hidden" name="darabszam" value="1"> <input type="hidden" class="matrix-data" value="<?= $matrix_json ?>">
                                
                                <?php if ($van_variacio && !empty($matrix)): ?>
                                    <select name="szin" class="form-select form-select-sm rounded-pill bg-light border-0 mb-2 szin-select" required>
                                        <?php foreach (array_keys($matrix) as $szin_nev): ?><option value="<?= htmlspecialchars($szin_nev) ?>"><?= htmlspecialchars($szin_nev) ?></option><?php endforeach; ?>
                                    </select>
                                    <select name="meret" class="form-select form-select-sm rounded-pill bg-light border-0 mb-2 meret-select" required><option value="" disabled selected>Válassz méretet...</option></select>
                                <?php else: ?>
                                    <select name="meret" class="form-select form-select-sm rounded-pill bg-light border-0 mb-2 meret-select" required><option value="" disabled selected>Válassz méretet...</option></select>
                                <?php endif; ?>
                                
                                <button type="submit" class="btn btn-babylon-lila btn-sm w-100 rounded-pill fw-bold shadow-sm kosar-gomb">
                                    <i class="bi bi-cart-plus me-1"></i> Kosárba
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="col-12 text-center py-5"><h3 class="text-muted">A kiválasztott kategóriában jelenleg nincs termék.</h3></div>
        <?php endif; ?>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.termek-okos-form').forEach(form => {
        const matrixInput = form.querySelector('.matrix-data'), 
              szinSelect = form.querySelector('.szin-select'), 
              meretSelect = form.querySelector('.meret-select'), 
              gomb = form.querySelector('.kosar-gomb');
              
        if (matrixInput && szinSelect && meretSelect) {
            const matrix = JSON.parse(matrixInput.value);
            function frissitMeret() {
                const elerhetoMeretek = matrix[szinSelect.value];
                meretSelect.innerHTML = '<option value="" disabled selected>Válassz méretet...</option>';
                let vanElerheto = false;
                if (elerhetoMeretek) {
                    for (const [m, k] of Object.entries(elerhetoMeretek)) {
                        if (k > 0) { meretSelect.innerHTML += `<option value="${m}">${m}-es méret</option>`; vanElerheto = true; }
                        else { meretSelect.innerHTML += `<option value="${m}" disabled class="text-muted" style="background-color: #e9ecef;">${m} (Elfogyott)</option>`; }
                    }
                }
                gomb.disabled = !vanElerheto; 
                gomb.innerHTML = vanElerheto ? '<i class="bi bi-cart-plus me-1"></i> Kosárba' : 'Kifogyott';
            }
            szinSelect.addEventListener('change', frissitMeret);
            frissitMeret();
        }
    });
});
</script>