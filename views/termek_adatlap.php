<?php
// Adatbázis kapcsolat megkeresése
$db_kapcsolat = null;
foreach (get_defined_vars() as $nev => $ertek) {
    if ($ertek instanceof mysqli) { $db_kapcsolat = $ertek; break; }
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$most = date('Y-m-d H:i:s'); // Pontos magyar idő

$res = mysqli_query($db_kapcsolat, "SELECT * FROM termekek WHERE id = $id");
$termek = mysqli_fetch_assoc($res);

if (!$termek) {
    echo "<div class='container mt-5 alert alert-warning rounded-4 shadow-sm text-center'>A termék nem található.</div>";
    return;
}

$kepek = explode(',', $termek['kep']); 

// --- OKOS AKCIÓ LEKÉRDEZÉS ---
$akcio_query = mysqli_query($db_kapcsolat, "
    SELECT p.discount_percent, p.badge_text, p.start_date
    FROM promotions p
    INNER JOIN promotion_products pp ON p.id = pp.promotion_id
    WHERE pp.termek_id = $id 
      AND p.is_active = 1 
      AND p.end_date >= '$most'
    LIMIT 1
");

$akcio = ($akcio_query && mysqli_num_rows($akcio_query) > 0) ? mysqli_fetch_assoc($akcio_query) : null;

// Időkapcsoló
$van_akcio = ($akcio && $akcio['start_date'] <= $most);
$hamarosan = ($akcio && $akcio['start_date'] > $most);
// -----------------------------

// --- MÁTRIX ADATOK LEKÉRDEZÉSE EHHEZ A TERMÉKHEZ ---
$var_res = mysqli_query($db_kapcsolat, "SELECT szin, meret, keszlet FROM termek_variaciok WHERE termek_id = $id");
$matrix = [];
$van_variacio = false;

if ($var_res && mysqli_num_rows($var_res) > 0) {
    $van_variacio = true;
    while ($v = mysqli_fetch_assoc($var_res)) {
        $szin = trim($v['szin']);
        $meret = trim($v['meret']);
        $keszlet = (int)$v['keszlet'];
        if ($szin !== '' && $meret !== '') {
            $matrix[$szin][$meret] = $keszlet;
        }
    }
}
$matrix_json = htmlspecialchars(json_encode($matrix));
// --------------------------------------------------------
?>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fancyapps/ui@5.0/dist/fancybox/fancybox.css" />

<div class="container mt-4 mb-5">
    <a href="index.php?oldal=termekek" class="text-decoration-none text-muted mb-4 d-inline-block transition-up">
        <i class="bi bi-arrow-left me-2"></i>Vissza a kínálathoz
    </a>

    <div class="row g-5">
        <div class="col-md-6 col-lg-5">
            <div class="card border-0 shadow-sm rounded-5 overflow-hidden bg-white p-3 mb-3">
                <a href="img/<?= htmlspecialchars(trim($kepek[0])) ?>" data-fancybox="gallery" id="mainImageLink" data-caption="<?= htmlspecialchars($termek['nev']) ?>">
                    <div style="height: 400px; display: flex; align-items: center; justify-content: center; cursor: zoom-in;">
                        <img src="img/<?= htmlspecialchars(trim($kepek[0])) ?>" 
                             id="mainImage"
                             class="img-fluid rounded-4 main-product-img" 
                             style="max-height: 100%; object-fit: contain;" 
                             alt="<?= htmlspecialchars($termek['nev']) ?>">
                    </div>
                </a>
            </div>

            <?php if (count($kepek) > 1): ?>
            <div class="d-flex gap-2 overflow-auto pb-2">
                <?php foreach ($kepek as $index => $kep_nev): $tiszta_kep = trim($kep_nev); if($tiszta_kep == "") continue; ?>
                    <div class="card border-0 shadow-sm rounded-4 p-1 bg-white thumb-link" 
                         style="width: 80px; height: 80px; cursor: pointer; flex-shrink: 0;"
                         onclick="changeMainImage('img/<?= htmlspecialchars($tiszta_kep) ?>')">
                        <img src="img/<?= htmlspecialchars($tiszta_kep) ?>" class="rounded-3 w-100 h-100" style="object-fit: cover;">
                    </div>
                <?php endforeach; ?>
            </div>
            
            <div class="d-none">
                <?php foreach ($kepek as $index => $kep_nev): if($index == 0) continue; ?>
                    <a href="img/<?= htmlspecialchars(trim($kep_nev)) ?>" data-fancybox="gallery"></a>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <p class="text-muted small text-center mt-2"><i class="bi bi-search me-1"></i> Kattints a főképhez a nagyításhoz!</p>
        </div>

        <div class="col-md-6 col-lg-7">
            <div class="ps-lg-4">
                
                <span class="badge rounded-pill px-3 py-2 mb-3 shadow-sm opacity-75" style="background-color: var(--babylon-lila); color: white;">
                    <?= htmlspecialchars($termek['kategoria']) ?>
                </span>
                
                <?php if ($van_akcio): ?>
                    <span class="badge rounded-pill px-3 py-2 mb-3 ms-2 shadow-sm" style="background-color: #e74c3c; color: white; font-size: 0.9rem;">
                        <?= htmlspecialchars($akcio['badge_text']) ?> -<?= $akcio['discount_percent'] ?>%
                    </span>
                <?php elseif ($hamarosan): ?>
                    <span class="badge rounded-pill px-3 py-2 mb-3 ms-2 shadow-sm bg-warning text-dark" style="font-size: 0.9rem;">
                        <i class="bi bi-clock me-1"></i> Hamarosan: -<?= $akcio['discount_percent'] ?>%
                    </span>
                <?php endif; ?>
                
                <h1 class="display-6 fw-bold mb-2" style="color: var(--babylon-lila);"><?= htmlspecialchars($termek['nev']) ?></h1>
                
                <?php if ($van_akcio): ?>
                    <h3 class="fw-bold mb-4" style="color: var(--babylon-rozsaszin);">
                        <s class="text-muted fs-5 me-2"><?= number_format($termek['ar'], 0, ',', ' ') ?> Ft</s>
                        <?= number_format($termek['ar'] * (1 - $akcio['discount_percent'] / 100), 0, ',', ' ') ?> Ft
                    </h3>
                <?php else: ?>
                    <h3 class="fw-bold mb-4" style="color: var(--babylon-rozsaszin);"><?= number_format($termek['ar'], 0, ',', ' ') ?> Ft</h3>
                <?php endif; ?>

                <div class="p-3 bg-light rounded-4 mb-4 border-0" style="font-size: 0.95rem; line-height: 1.6; color: #555;">
                    <?= nl2br(htmlspecialchars($termek['leiras'])) ?>
                </div>

                <form method="POST" action="index.php?oldal=termekek" class="bg-white p-4 rounded-5 shadow-sm border border-light termek-okos-form">
                    <input type="hidden" name="kosarba" value="1">
                    <input type="hidden" name="termek_id" value="<?= $termek['id'] ?>">
                    <input type="hidden" class="matrix-data" value="<?= $matrix_json ?>">

                    <div class="row g-3 mb-4">
                        <div class="col-sm-6">
                            <label class="form-label small fw-bold text-muted ms-2"><i class="bi bi-palette me-1"></i>SZÍN</label>
                            
                            <?php if ($van_variacio && !empty($matrix)): ?>
                                <select name="szin" class="form-select rounded-pill border-light bg-light px-3 szin-select" required>
                                    <?php foreach (array_keys($matrix) as $index => $szin_nev): ?>
                                        <option value="<?= htmlspecialchars($szin_nev) ?>" <?= $index === 0 ? 'selected' : '' ?>><?= htmlspecialchars($szin_nev) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            <?php else: ?>
                                <select name="szin" class="form-select rounded-pill border-light bg-light px-3" required>
                                    <option value="" disabled selected>Válassz színt...</option>
                                    <?php 
                                    $szinek_szoveg = str_replace(';', ',', $termek['szin']);
                                    $szinek = explode(',', $szinek_szoveg);
                                    foreach($szinek as $szin): 
                                        $tiszta_szin = trim($szin);
                                        if ($tiszta_szin !== ""): 
                                    ?>
                                        <option value="<?= htmlspecialchars($tiszta_szin) ?>"><?= htmlspecialchars($tiszta_szin) ?></option>
                                    <?php endif; endforeach; ?>
                                </select>
                            <?php endif; ?>
                        </div>
                        
                        <div class="col-sm-6">
                            <label class="form-label small fw-bold text-muted ms-2"><i class="bi bi-rulers me-1"></i>MÉRET</label>
                            <select name="meret" class="form-select rounded-pill border-light bg-light px-3 meret-select" required>
                                <option value="" disabled selected>Válassz méretet...</option>
                                
                                <?php if (!$van_variacio || empty($matrix)): ?>
                                    <?php
                                    $meretek_tomb = explode(',', $termek['meretek']); 
                                    foreach ($meretek_tomb as $m) {
                                        $m = trim($m);
                                        if ($m === "") continue;
                                        
                                        $parts = strpos($m, ':') !== false ? explode(':', $m) : (strpos($m, ';') !== false ? explode(';', $m) : [$m, 1]);
                                        $meret_nev = trim($parts[0]);
                                        $raktaron = (int)trim($parts[1]);
                                        
                                        if ($raktaron > 0) echo "<option value='$meret_nev'>$meret_nev-es méret</option>";
                                        else echo "<option value='$meret_nev' disabled class='text-muted'>$meret_nev (Elfogyott)</option>";
                                    }
                                    ?>
                                <?php endif; ?>
                            </select>
                        </div>
                    </div>

                    <div class="d-flex gap-3">
                        <div style="width: 100px;">
                            <label class="form-label small fw-bold text-muted ms-2">DB</label>
                            <input type="number" name="darabszam" value="1" min="1" class="form-control rounded-pill border-light bg-light text-center px-0 darab-input" required>
                        </div>
                        <div class="flex-grow-1 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary w-100 rounded-pill py-3 fw-bold shadow-sm transition-up kosar-gomb" style="background-color: var(--babylon-lila); border-color: var(--babylon-lila);">
                                <i class="bi bi-cart-plus me-2"></i> Kosárba teszem
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/@fancyapps/ui@5.0/dist/fancybox/fancybox.umd.js"></script>
<script>
    function changeMainImage(newSrc) {
        document.getElementById('mainImage').src = newSrc;
        document.getElementById('mainImageLink').href = newSrc;
    }

    Fancybox.bind("[data-fancybox]", {});

    document.addEventListener('DOMContentLoaded', function() {
        const form = document.querySelector('.termek-okos-form');
        if (form) {
            const matrixInput = form.querySelector('.matrix-data');
            const szinSelect = form.querySelector('.szin-select');
            const meretSelect = form.querySelector('.meret-select');
            const gomb = form.querySelector('.kosar-gomb');
            const darabInput = form.querySelector('.darab-input');

            if (matrixInput && szinSelect && meretSelect) {
                const matrix = JSON.parse(matrixInput.value);

                function frissitMeret() {
                    const valasztottSzin = szinSelect.value;
                    const elerhetoMeretek = matrix[valasztottSzin];
                    meretSelect.innerHTML = '<option value="" disabled selected>Válassz méretet...</option>';
                    let vanLegalabbEgyElerheto = false;

                    if (elerhetoMeretek) {
                        for (const [meret, keszlet] of Object.entries(elerhetoMeretek)) {
                            if (keszlet > 0) {
                                meretSelect.innerHTML += `<option value="${meret}">${meret}-es méret</option>`;
                                vanLegalabbEgyElerheto = true;
                            } else {
                                meretSelect.innerHTML += `<option value="${meret}" disabled class="text-muted" style="background-color: #e9ecef;">${meret} (Elfogyott)</option>`;
                            }
                        }
                    }

                    if (vanLegalabbEgyElerheto) {
                        gomb.disabled = false;
                        darabInput.disabled = false;
                        gomb.innerHTML = '<i class="bi bi-cart-plus me-2"></i> Kosárba teszem';
                        gomb.style.opacity = '1';
                    } else {
                        gomb.disabled = true;
                        darabInput.disabled = true;
                        gomb.innerHTML = 'Kifogyott szín';
                        gomb.style.opacity = '0.5';
                    }
                }
                szinSelect.addEventListener('change', frissitMeret);
                frissitMeret();
            }
        }
    });
</script>

<style>
    .transition-up { transition: all 0.3s ease; }
    .transition-up:hover { transform: translateY(-3px); opacity: 0.8; }
    .thumb-link { transition: all 0.2s ease; border: 2px solid transparent !important; }
    .thumb-link:hover { opacity: 0.8; border-color: var(--babylon-rozsaszin) !important; transform: translateY(-2px); }
    .main-product-img { transition: transform 0.5s ease; }
    .main-product-img:hover { transform: scale(1.02); }
</style>